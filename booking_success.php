<?php
require 'config/db.php';
require 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT b.*, r.room_number, rt.room_type_name, COALESCE(b.booked_room_price, r.room_price, rt.room_price) AS room_price, g.first_name, g.last_name, g.phone
     FROM bookings b
     JOIN rooms r ON r.room_id = b.room_id
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     JOIN booking_guests bg ON bg.booking_id = b.booking_id AND bg.guest_role = 'Main Guest'
     JOIN guests g ON g.guest_id = bg.guest_id
     WHERE b.booking_id = ?"
);
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    redirect('index.php');
}

$n = nights($booking['check_in_date'], $booking['check_out_date']);
$roomTotal = $n * $booking['room_price'];

$svcStmt = $pdo->prepare(
    "SELECT s.service_name, bs.quantity, bs.unit_price
     FROM booking_services bs JOIN services s ON s.service_id = bs.service_id
     WHERE bs.booking_id = ?"
);
$svcStmt->execute([$id]);
$services = $svcStmt->fetchAll();
$svcTotal = 0;
foreach ($services as $s) $svcTotal += $s['quantity'] * $s['unit_price'];

$pageTitle = 'Booking Confirmed — Casa Terra';
require 'includes/public_header.php';
?>

<section>
    <div class="container" style="max-width:640px;">
        <div class="confirm-box">
            <div class="confirm-icon">✓</div>
            <h2>Reservation Received</h2>
            <p style="color:var(--muted);">Thank you, <?= h($booking['first_name']) ?>. Your booking reference is <strong>#<?= (int)$booking['booking_id'] ?></strong>. Our team will confirm it shortly.</p>
        </div>

        <div class="card">
            <table class="summary-table">
                <tr><td>Booking ID</td><td>#<?= (int)$booking['booking_id'] ?></td></tr>
                <tr><td>Room</td><td><?= h($booking['room_type_name']) ?> (Room <?= h($booking['room_number']) ?>)</td></tr>
                <tr><td>Check-in</td><td><?= niceDate($booking['check_in_date']) ?></td></tr>
                <tr><td>Check-out</td><td><?= niceDate($booking['check_out_date']) ?></td></tr>
                <tr><td>Nights</td><td><?= $n ?></td></tr>
                <tr><td>Guests</td><td><?= (int)$booking['number_of_guests'] ?></td></tr>
                <tr><td>Status</td><td><?= h($booking['booking_status']) ?></td></tr>
                <?php foreach ($services as $s): ?>
                <tr><td><?= h($s['service_name']) ?></td><td><?= money($s['quantity'] * $s['unit_price']) ?></td></tr>
                <?php endforeach; ?>
                <tr><td>Estimated total</td><td><?= money($roomTotal + $svcTotal) ?></td></tr>
            </table>
        </div>

        <div style="text-align:center; margin-top:28px; display:flex; gap:12px; justify-content:center;">
            <a href="payment.php?id=<?= (int)$booking['booking_id'] ?>" class="btn btn-primary">Pay Now</a>
            <a href="index.php" class="btn btn-outline">Back to Home</a>
        </div>
    </div>
</section>

<?php require 'includes/public_footer.php'; ?>
