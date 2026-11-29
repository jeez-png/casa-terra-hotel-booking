<?php
require 'config/db.php';
require 'includes/functions.php';
requireGuestLogin();

$account = currentGuestAccount($pdo);
if (!$account) redirect('guest_login.php');

$stmt = $pdo->prepare(
    "SELECT b.*, r.room_number, rt.room_type_name, COALESCE(b.booked_room_price, r.room_price, rt.room_price) AS room_price
     FROM bookings b
     JOIN rooms r ON r.room_id = b.room_id
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     WHERE b.guest_account_id = ?
     ORDER BY b.check_in_date DESC"
);
$stmt->execute([$account['guest_account_id']]);
$bookings = $stmt->fetchAll();

$pageTitle = 'My Bookings — Casa Terra';
require 'includes/public_header.php';
?>
<section>
    <div class="container">
        <div class="section-title" style="margin-bottom:8px; text-align:left;">
            <h2>My Bookings</h2>
            <p style="margin:4px 0 0;">Welcome back, <?= h($account['first_name']) ?>. <a href="guest_profile.php">Edit your details</a></p>
        </div>

        <?php if (!$bookings): ?>
        <div class="card" style="text-align:center; padding:48px 24px;">
            <p style="color:var(--muted); margin-bottom:20px;">You don't have any bookings linked to this account yet.</p>
            <a href="rooms.php" class="btn btn-primary">Browse Rooms</a>
        </div>
        <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:16px;">
            <?php foreach ($bookings as $b):
                $total = getBookingPayableTotal($pdo, $b);
                $paid = getPaidTotal($pdo, $b['booking_id']);
                $balance = max(0, $total - $paid);
            ?>
            <div class="card" style="display:flex; flex-wrap:wrap; gap:20px; align-items:center; justify-content:space-between;">
                <div>
                    <div style="font-weight:600; margin-bottom:4px;">
                        <?= h($b['room_type_name']) ?> &mdash; Room <?= h($b['room_number']) ?>
                        <span class="<?= statusClass($b['booking_status']) ?>" style="margin-left:8px;"><?= h($b['booking_status']) ?></span>
                    </div>
                    <div style="color:var(--muted); font-size:13px;">
                        <?= niceDate($b['check_in_date']) ?> &rarr; <?= niceDate($b['check_out_date']) ?>
                        &nbsp;|&nbsp; Booking #<?= (int)$b['booking_id'] ?>
                    </div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:13px; color:var(--muted); margin-bottom:8px;">
                        <?php if ($balance > 0): ?>
                            Balance due: <strong style="color:var(--text);"><?= money($balance) ?></strong>
                        <?php else: ?>
                            <span style="color:var(--green); font-weight:600;">Fully paid</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($b['booking_status'] !== 'Cancelled' && $balance > 0): ?>
                        <a href="payment.php?id=<?= (int)$b['booking_id'] ?>" class="btn btn-primary btn-sm">Pay Now</a>
                    <?php endif; ?>
                    <?php if ($paid > 0): ?>
                        <a href="payment_receipt.php?id=<?= (int)$b['booking_id'] ?>" class="btn btn-outline btn-sm">Receipt</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php require 'includes/public_footer.php'; ?>
