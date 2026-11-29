<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('bookings.php');

$bookingId = (int)($_POST['booking_id'] ?? 0);
$action    = $_POST['action'] ?? '';
$adminId   = $_SESSION['admin_id'];
$back      = 'booking_view.php?id=' . $bookingId;

$stmt = $pdo->prepare(
    "SELECT b.*, COALESCE(b.booked_room_price, r.room_price, rt.room_price) AS room_price FROM bookings b
     JOIN rooms r ON r.room_id = b.room_id
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     WHERE b.booking_id = ?"
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();
if (!$booking) redirect('bookings.php');

try {
    switch ($action) {

        case 'update_status':
            $newStatus = $_POST['new_status'] ?? '';
            $valid = ['Pending','Confirmed','Checked-In','Checked-Out','Cancelled'];
            if (!in_array($newStatus, $valid, true)) throw new Exception('Invalid status.');

            // Keep the status selector and the Check In / Check Out buttons
            // synchronized. The booking status is the single source of truth.
            $pdo->beginTransaction();

            if ($newStatus === 'Checked-In') {
                // A Checked-In booking must have an actual check-in time and
                // the room must be occupied. Preserve an existing timestamp
                // when an admin simply re-selects Checked-In.
                $pdo->prepare(
                    "UPDATE bookings
                     SET booking_status = 'Checked-In',
                         actual_check_in = COALESCE(actual_check_in, NOW()),
                         actual_check_out = NULL
                     WHERE booking_id = ?"
                )->execute([$bookingId]);
                $pdo->prepare("UPDATE rooms SET room_status = 'Occupied' WHERE room_id = ?")
                    ->execute([$booking['room_id']]);

            } elseif ($newStatus === 'Checked-Out') {
                // Checked-Out requires a check-in record. If the admin uses
                // the dropdown directly, create the check-in timestamp first.
                $pdo->prepare(
                    "UPDATE bookings
                     SET booking_status = 'Checked-Out',
                         actual_check_in = COALESCE(actual_check_in, NOW()),
                         actual_check_out = COALESCE(actual_check_out, NOW())
                     WHERE booking_id = ?"
                )->execute([$bookingId]);
                $pdo->prepare("UPDATE rooms SET room_status = 'Available' WHERE room_id = ?")
                    ->execute([$booking['room_id']]);

            } else {
                // Pending, Confirmed and Cancelled are NOT checked-in states.
                // Reverting to any of these statuses therefore clears the
                // actual check-in/out timestamps and releases the room.
                $pdo->prepare(
                    "UPDATE bookings
                     SET booking_status = ?, actual_check_in = NULL, actual_check_out = NULL
                     WHERE booking_id = ?"
                )->execute([$newStatus, $bookingId]);
                $pdo->prepare("UPDATE rooms SET room_status = 'Available' WHERE room_id = ?")
                    ->execute([$booking['room_id']]);
            }

            $pdo->commit();
            logActivity($pdo, $adminId, 'UPDATE', 'bookings', $bookingId, "Status changed to $newStatus");
            redirect($back . '&msg=' . urlencode('Booking status updated.'));

        case 'checkin':
            $pdo->prepare("UPDATE bookings SET actual_check_in = NOW(), booking_status = 'Checked-In' WHERE booking_id = ?")->execute([$bookingId]);
            $pdo->prepare("UPDATE rooms SET room_status = 'Occupied' WHERE room_id = ?")->execute([$booking['room_id']]);
            logActivity($pdo, $adminId, 'CHECK-IN', 'bookings', $bookingId, 'Guest checked in');
            redirect($back . '&msg=' . urlencode('Guest checked in.'));

        case 'checkout':
            $pdo->prepare("UPDATE bookings SET actual_check_out = NOW(), booking_status = 'Checked-Out' WHERE booking_id = ?")->execute([$bookingId]);
            $pdo->prepare("UPDATE rooms SET room_status = 'Available' WHERE room_id = ?")->execute([$booking['room_id']]);
            logActivity($pdo, $adminId, 'CHECK-OUT', 'bookings', $bookingId, 'Guest checked out');
            redirect($back . '&msg=' . urlencode('Guest checked out.'));

        case 'generate_invoice':
            $existing = $pdo->prepare("SELECT invoice_id FROM invoices WHERE booking_id = ?");
            $existing->execute([$bookingId]);
            if ($existing->fetch()) throw new Exception('Invoice already exists for this booking.');

            $invoiceId = ensureBookingInvoice($pdo, $bookingId);
            logActivity($pdo, $adminId, 'CREATE', 'invoices', $invoiceId, "Invoice generated for booking #$bookingId");
            redirect($back . '&msg=' . urlencode('Invoice generated.'));

        case 'add_payment':
            $amount = (float)($_POST['amount'] ?? 0);
            $method = $_POST['payment_method'] ?? 'Cash';
            $type   = $_POST['payment_type'] ?? 'Advance';
            if ($amount <= 0) throw new Exception('Enter a valid payment amount.');

            recordPayment($pdo, $bookingId, $amount, $method, $type, 'Successful');

            logActivity($pdo, $adminId, 'CREATE', 'payments', $bookingId, "Payment of $amount recorded ($type)");
            redirect($back . '&msg=' . urlencode('Payment recorded.'));

        case 'cancel':
            $reason = trim($_POST['reason'] ?? '');
            $refund = (float)($_POST['refund_amount'] ?? 0);
            if (!$reason) throw new Exception('A cancellation reason is required.');

            $pdo->beginTransaction();
            $pdo->prepare(
                "INSERT INTO booking_cancellations (booking_id, cancelled_by, cancellation_reason, refund_amount) VALUES (?, ?, ?, ?)"
            )->execute([$bookingId, $adminId, $reason, $refund]);
            $pdo->prepare("UPDATE bookings SET booking_status = 'Cancelled' WHERE booking_id = ?")->execute([$bookingId]);
            $pdo->prepare("UPDATE rooms SET room_status = 'Available' WHERE room_id = ?")->execute([$booking['room_id']]);
            $pdo->commit();
            logActivity($pdo, $adminId, 'CANCEL', 'bookings', $bookingId, "Booking cancelled: $reason");
            redirect($back . '&msg=' . urlencode('Booking cancelled.'));

        default:
            redirect($back);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    redirect($back . '&err=' . urlencode($e->getMessage()));
}
