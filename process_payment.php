<?php
require 'config/db.php';
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$bookingId = (int)($_POST['booking_id'] ?? 0);
$payOption = $_POST['pay_option'] ?? 'full';
$method    = $_POST['payment_method'] ?? 'UPI';

$stmt = $pdo->prepare(
    "SELECT b.*, COALESCE(b.booked_room_price, r.room_price, rt.room_price) AS room_price
     FROM bookings b
     JOIN rooms r ON r.room_id = b.room_id
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     WHERE b.booking_id = ?"
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking || $booking['booking_status'] === 'Cancelled') {
    redirect('index.php');
}

$gross   = getBookingChargeTotal($pdo, $booking);
$discount = getBookingDiscount($pdo, $bookingId);
$total   = max(0, $gross - $discount);
$paid    = getPaidTotal($pdo, $bookingId);
$balance = max(0, $total - $paid);

if ($balance <= 0) {
    redirect('payment_receipt.php?id=' . $bookingId);
}

$minAdvance = min($balance, round($total * 0.2, 2));

// Pay at Hotel: confirm the reservation immediately without recording an online payment.
// The booking status becomes Confirmed, while the invoice remains Pending with the
// full balance due. This keeps the booking confirmed in Admin -> Bookings but prevents
// final invoice printing until the hotel receives the full payment.
if ($payOption === 'hotel') {
    // Confirm first so a temporary invoice-sync problem can never leave the booking
    // incorrectly displayed as Pending after the customer chose Pay at Hotel.
    if ($booking['booking_status'] === 'Pending') {
        $pdo->prepare("UPDATE bookings SET booking_status = 'Confirmed' WHERE booking_id = ?")->execute([$bookingId]);
    }

    // Keep an unpaid invoice visible to admin. No payment row is created here.
    try {
        ensureBookingInvoice($pdo, $bookingId);
        syncBookingInvoiceTotals($pdo, $bookingId);
    } catch (Throwable $e) {
        // The reservation is already confirmed. The receipt page can still show the
        // correct amount due from the booking data even if invoice synchronization fails.
    }

    redirect('payment_receipt.php?id=' . $bookingId . '&pay_at_hotel=1');
}

if ($payOption === 'advance') {
    $amount = (float)($_POST['advance_amount'] ?? $minAdvance);
    if ($amount < $minAdvance) $amount = $minAdvance;
    if ($amount > $balance) $amount = $balance;
    $type = 'Advance';
} else {
    $amount = $balance;
    $type = 'Full';
}

// Very light validation on the simulated card/UPI fields so the "gateway" feels real
if ($method === 'Card') {
    $cardNumber = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    if (strlen($cardNumber) < 12) {
        redirect('payment.php?id=' . $bookingId . '&error=' . urlencode('Please enter a valid card number.'));
    }
} elseif ($method === 'UPI') {
    $upi = trim($_POST['upi_id'] ?? '');
    if (!$upi || strpos($upi, '@') === false) {
        redirect('payment.php?id=' . $bookingId . '&error=' . urlencode('Please enter a valid UPI ID.'));
    }
}

// Simulate gateway processing (always succeeds in this demo build)
recordPayment($pdo, $bookingId, $amount, $method, $type, 'Successful');

// Any successful payment (advance or full) confirms a Pending reservation
if ($booking['booking_status'] === 'Pending') {
    $pdo->prepare("UPDATE bookings SET booking_status = 'Confirmed' WHERE booking_id = ?")->execute([$bookingId]);
}

redirect('payment_receipt.php?id=' . $bookingId . '&just_paid=1');
