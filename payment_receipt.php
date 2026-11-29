<?php
require 'config/db.php';
require 'includes/functions.php';

$bookingId = (int)($_GET['id'] ?? 0);
$justPaid  = isset($_GET['just_paid']);
$payAtHotel = isset($_GET['pay_at_hotel']);

$stmt = $pdo->prepare(
    "SELECT b.*, COALESCE(b.booked_room_price, r.room_price, rt.room_price) AS room_price, rt.room_type_name, r.room_number, g.first_name, g.last_name, g.email, g.phone
     FROM bookings b
     JOIN rooms r ON r.room_id = b.room_id
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     JOIN booking_guests bg ON bg.booking_id = b.booking_id AND bg.guest_role = 'Main Guest'
     JOIN guests g ON g.guest_id = bg.guest_id
     WHERE b.booking_id = ?"
);
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();
if (!$booking) redirect('index.php');

$n = nights($booking['check_in_date'], $booking['check_out_date']);
$roomTotal = $n * $booking['room_price'];

$svcStmt = $pdo->prepare(
    "SELECT s.service_name, bs.quantity, bs.unit_price
     FROM booking_services bs JOIN services s ON s.service_id = bs.service_id
     WHERE bs.booking_id = ?"
);
$svcStmt->execute([$bookingId]);
$services = $svcStmt->fetchAll();
$svcTotal = 0;
foreach ($services as $s) $svcTotal += $s['quantity'] * $s['unit_price'];

$gross = $roomTotal + $svcTotal;
$appliedCoupon = getAppliedCoupon($pdo, $bookingId);
$discount = $appliedCoupon ? (float)$appliedCoupon['discount_amount'] : 0.0;
$total = max(0, $gross - $discount);

$payStmt = $pdo->prepare(
    "SELECT * FROM payments WHERE booking_id = ? AND payment_status = 'Successful' ORDER BY payment_date"
);
$payStmt->execute([$bookingId]);
$payments = $payStmt->fetchAll();
$paid = 0;
foreach ($payments as $p) $paid += $p['amount'];
$balance = max(0, $total - $paid);

$pageTitle = 'Receipt — Casa Terra';
require 'includes/public_header.php';
?>
<style>
@media print {
    .site-header, .site-footer, .no-print { display: none !important; }
    body { background: #fff; }
    .receipt-card { box-shadow: none !important; border: none !important; }
}
</style>
<section>
    <div class="container" style="max-width:640px;">
        <?php if ($payAtHotel): ?>
        <div class="confirm-box">
            <div class="confirm-icon">✓</div>
            <h2>Pay at Hotel Selected</h2>
            <p style="color:var(--muted);">Thank you, <?= h($booking['first_name']) ?>. Your booking is confirmed. No online payment was taken; please pay the remaining <?= money($balance) ?> at the hotel during check-in.</p>
        </div>
        <?php elseif ($justPaid): ?>
        <div class="confirm-box">
            <div class="confirm-icon">✓</div>
            <h2>Payment Successful</h2>
            <p style="color:var(--muted);">Thank you, <?= h($booking['first_name']) ?>. Your receipt is below.</p>
        </div>
        <?php else: ?>
        <h2 style="margin-bottom:24px;">Payment Receipt</h2>
        <?php endif; ?>

        <div class="card receipt-card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px;">
                <div>
                    <div class="brand" style="font-size:1.3rem;">Casa <span>Terra</span></div>
                    <p style="color:var(--muted); font-size:0.85rem; margin-top:4px;">Booking #<?= (int)$booking['booking_id'] ?></p>
                </div>
                <div style="text-align:right; font-size:0.85rem; color:var(--muted);">
                    <?= niceDateTime(date('Y-m-d H:i:s')) ?>
                </div>
            </div>

            <table class="summary-table" style="margin-bottom:16px;">
                <tr><td>Guest</td><td><?= h($booking['first_name'] . ' ' . $booking['last_name']) ?></td></tr>
                <?php if ($booking['phone']): ?><tr><td>Phone</td><td><?= h($booking['phone']) ?></td></tr><?php endif; ?>
                <?php if ($booking['email']): ?><tr><td>Email</td><td><?= h($booking['email']) ?></td></tr><?php endif; ?>
                <tr><td>Room</td><td><?= h($booking['room_type_name']) ?> (Room <?= h($booking['room_number']) ?>)</td></tr>
                <tr><td>Check-in</td><td><?= niceDate($booking['check_in_date']) ?></td></tr>
                <tr><td>Check-out</td><td><?= niceDate($booking['check_out_date']) ?></td></tr>
                <tr><td>Nights</td><td><?= $n ?></td></tr>
            </table>

            <table class="summary-table" style="margin-bottom:16px;">
                <tr><td>Room charges (<?= $n ?> night<?= $n > 1 ? 's' : '' ?>)</td><td><?= money($roomTotal) ?></td></tr>
                <?php foreach ($services as $s): ?>
                <tr><td><?= h($s['service_name']) ?> &times; <?= (int)$s['quantity'] ?></td><td><?= money($s['quantity'] * $s['unit_price']) ?></td></tr>
                <?php endforeach; ?>
                <tr><td>Booking charges</td><td><?= money($gross) ?></td></tr>
                <?php if ($appliedCoupon): ?>
                <tr><td>Coupon <?= h($appliedCoupon['coupon_code']) ?></td><td style="color:var(--green);">&minus;<?= money($discount) ?></td></tr>
                <?php endif; ?>
                <tr><td><strong>Total charges</strong></td><td><strong><?= money($total) ?></strong></td></tr>
            </table>

            <table class="summary-table" style="margin-bottom:8px;">
                <?php if ($payAtHotel && !$payments): ?>
                <tr>
                    <td>Payment option<br><span style="color:var(--muted); font-size:0.8rem;">Pay at hotel during check-in</span></td>
                    <td>Due at hotel</td>
                </tr>
                <?php endif; ?>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= h($p['payment_type']) ?> payment via <?= h($p['payment_method']) ?><br>
                        <span style="color:var(--muted); font-size:0.8rem;"><?= niceDateTime($p['payment_date']) ?></span>
                    </td>
                    <td><?= money($p['amount']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr><td><strong>Total paid</strong></td><td><strong><?= money($paid) ?></strong></td></tr>
                <tr><td><strong>Balance due</strong></td><td><strong><?= money($balance) ?></strong></td></tr>
            </table>
        </div>

        <div class="no-print" style="text-align:center; margin-top:28px; display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
            <button onclick="window.print()" class="btn btn-primary">Download / Print Receipt</button>
            <?php if ($balance > 0): ?>
            <a href="payment.php?id=<?= (int)$booking['booking_id'] ?>" class="btn btn-outline"><?= $payAtHotel ? 'Pay Online Instead' : 'Pay Remaining Balance' ?></a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-outline">Back to Home</a>
        </div>
    </div>
</section>

<?php require 'includes/public_footer.php'; ?>
