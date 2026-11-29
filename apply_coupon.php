<?php
require 'config/db.php';
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$bookingId = (int)($_POST['booking_id'] ?? 0);
$action = $_POST['action'] ?? 'apply';
$back = 'payment.php?id=' . $bookingId;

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

if ($action === 'remove') {
    $pdo->prepare("DELETE FROM booking_coupons WHERE booking_id = ?")->execute([$bookingId]);
    syncBookingInvoiceTotals($pdo, $bookingId);
    redirect($back . '&coupon_msg=' . urlencode('Coupon removed.'));
}

$code = strtoupper(trim($_POST['coupon_code'] ?? ''));
if (!$code) {
    redirect($back . '&coupon_error=' . urlencode('Please enter a coupon code.'));
}

$stmt = $pdo->prepare(
    "SELECT * FROM coupons
     WHERE UPPER(coupon_code) = ?
       AND is_active = 1
       AND (valid_from IS NULL OR valid_from <= CURDATE())
       AND (valid_until IS NULL OR valid_until >= CURDATE())
     LIMIT 1"
);
$stmt->execute([$code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    redirect($back . '&coupon_error=' . urlencode('That coupon code is invalid or expired.'));
}

$gross = getBookingChargeTotal($pdo, $booking);
if ($gross < (float)$coupon['min_order_amount']) {
    redirect($back . '&coupon_error=' . urlencode('This coupon requires a minimum booking total of ' . money($coupon['min_order_amount']) . '.'));
}

$paid = getPaidTotal($pdo, $bookingId);
$unpaidBeforeDiscount = max(0, $gross - $paid);
if ($unpaidBeforeDiscount <= 0) {
    redirect($back . '&coupon_error=' . urlencode('This booking is already fully paid.'));
}

$discount = calculateCouponDiscount($coupon, $gross);
// Never turn an already partially-paid booking into an overpayment.
$discount = min($discount, $unpaidBeforeDiscount);

if ($discount <= 0) {
    redirect($back . '&coupon_error=' . urlencode('This coupon does not provide a discount for this booking.'));
}

$existing = getAppliedCoupon($pdo, $bookingId);
if ($existing && (int)$existing['coupon_id'] === (int)$coupon['coupon_id']) {
    redirect($back . '&coupon_msg=' . urlencode('Coupon ' . $coupon['coupon_code'] . ' is already applied.'));
}

$pdo->beginTransaction();
try {
    $pdo->prepare("DELETE FROM booking_coupons WHERE booking_id = ?")->execute([$bookingId]);
    $pdo->prepare(
        "INSERT INTO booking_coupons (booking_id, coupon_id, discount_amount) VALUES (?, ?, ?)"
    )->execute([$bookingId, $coupon['coupon_id'], $discount]);
    syncBookingInvoiceTotals($pdo, $bookingId);
    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    redirect($back . '&coupon_error=' . urlencode('Could not apply the coupon. Please try again.'));
}

redirect($back . '&coupon_msg=' . urlencode('Coupon ' . $coupon['coupon_code'] . ' applied. You saved ' . money($discount) . '!'));
