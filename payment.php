<?php
require 'config/db.php';
require 'includes/functions.php';

$bookingId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT b.*, COALESCE(b.booked_room_price, r.room_price, rt.room_price) AS room_price, rt.room_type_name, r.room_number, g.first_name, g.last_name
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

if ($booking['booking_status'] === 'Cancelled') {
    redirect('index.php');
}

$gross = getBookingChargeTotal($pdo, $booking);
$appliedCoupon = getAppliedCoupon($pdo, $bookingId);
$discount = $appliedCoupon ? (float)$appliedCoupon['discount_amount'] : 0.0;
$total = max(0, $gross - $discount);
$paid  = getPaidTotal($pdo, $bookingId);
$balance = max(0, $total - $paid);
$availableCoupons = getAvailableCoupons($pdo, $gross);

if ($balance <= 0) {
    redirect('payment_receipt.php?id=' . $bookingId);
}

$minAdvance = min($balance, round($total * 0.2, 2)); // 20% minimum, never more than remaining balance

$pageTitle = 'Payment — Casa Terra';
require 'includes/public_header.php';
?>
<section>
    <div class="container" style="max-width:640px;">
        <h2 style="margin-bottom:6px;">Complete Your Payment</h2>
        <p style="color:var(--muted); margin-bottom:24px;">Booking reference #<?= (int)$booking['booking_id'] ?> &mdash; <?= h($booking['room_type_name']) ?> (Room <?= h($booking['room_number']) ?>)</p>

        <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-error"><?= h($_GET['error']) ?></div>
        <?php endif; ?>
        <?php if (!empty($_GET['coupon_error'])): ?>
        <div class="alert alert-error"><?= h($_GET['coupon_error']) ?></div>
        <?php endif; ?>
        <?php if (!empty($_GET['coupon_msg'])): ?>
        <div class="alert alert-success"><?= h($_GET['coupon_msg']) ?></div>
        <?php endif; ?>

        <div class="card" style="margin-bottom:24px;">
            <table class="summary-table">
                <tr><td>Booking charges</td><td><?= money($gross) ?></td></tr>
                <?php if ($appliedCoupon): ?>
                <tr><td>Coupon (<?= h($appliedCoupon['coupon_code']) ?>)</td><td style="color:var(--green);">&minus;<?= money($discount) ?></td></tr>
                <tr><td>Total after discount</td><td><?= money($total) ?></td></tr>
                <?php endif; ?>
                <?php if ($paid > 0): ?>
                <tr><td>Already paid</td><td><?= money($paid) ?></td></tr>
                <?php endif; ?>
                <tr><td><strong>Balance due</strong></td><td><strong><?= money($balance) ?></strong></td></tr>
            </table>
        </div>

        <div class="card" style="margin-bottom:24px;">
            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:16px;">
                <div>
                    <h3 style="font-size:20px; margin-bottom:4px;">Have a coupon?</h3>
                    <div style="font-size:13px; color:var(--muted);">Apply one coupon to reduce your booking total.</div>
                </div>
                <?php if ($appliedCoupon): ?><span class="pill pill-green">Applied</span><?php endif; ?>
            </div>

            <?php if ($appliedCoupon): ?>
            <div style="border:1px dashed #9ac6aa; background:#f6fbf7; border-radius:10px; padding:14px 16px; display:flex; justify-content:space-between; gap:14px; align-items:center; margin-bottom:16px;">
                <div>
                    <strong><?= h($appliedCoupon['coupon_code']) ?></strong>
                    <div style="font-size:12px; color:var(--muted);"><?= h($appliedCoupon['coupon_name']) ?> &mdash; saved <?= money($discount) ?></div>
                </div>
                <form method="post" action="apply_coupon.php" style="margin:0;">
                    <input type="hidden" name="booking_id" value="<?= (int)$bookingId ?>">
                    <input type="hidden" name="action" value="remove">
                    <button class="btn btn-outline btn-sm" type="submit">Remove</button>
                </form>
            </div>
            <?php endif; ?>

            <form method="post" action="apply_coupon.php" style="display:flex; gap:10px; align-items:stretch; margin-bottom:18px;">
                <input type="hidden" name="booking_id" value="<?= (int)$bookingId ?>">
                <input type="hidden" name="action" value="apply">
                <input type="text" name="coupon_code" id="couponCodeInput" placeholder="Enter coupon code" style="text-transform:uppercase; flex:1;" required>
                <button class="btn btn-primary" type="submit" style="white-space:nowrap;">Apply Coupon</button>
            </form>

            <?php if ($availableCoupons): ?>
            <div style="font-size:12px; font-weight:700; margin-bottom:8px;">Available coupons</div>
            <div style="display:flex; flex-direction:column; gap:9px;">
                <?php foreach ($availableCoupons as $c):
                    $previewDiscount = calculateCouponDiscount($c, $gross);
                    $offerText = $c['discount_type'] === 'Fixed'
                        ? money($c['discount_value']) . ' off'
                        : rtrim(rtrim(number_format((float)$c['discount_value'], 2), '0'), '.') . '% off';
                    if ($c['discount_type'] !== 'Fixed' && $c['max_discount'] !== null) {
                        $offerText .= ' up to ' . money($c['max_discount']);
                    }
                ?>
                <button type="button" class="coupon-pick" data-code="<?= h($c['coupon_code']) ?>" style="width:100%; text-align:left; background:var(--surface-2); border:1px solid var(--border); border-radius:9px; padding:12px 14px; cursor:pointer; font-family:inherit; color:var(--text);">
                    <div style="display:flex; justify-content:space-between; gap:12px; align-items:center;">
                        <div>
                            <strong><?= h($c['coupon_code']) ?></strong> <span style="font-size:12px; color:var(--muted);">&mdash; <?= h($c['coupon_name']) ?></span>
                            <div style="font-size:12px; color:var(--muted); margin-top:2px;"><?= h($offerText) ?> &bull; Save <?= money($previewDiscount) ?> on this booking</div>
                        </div>
                        <span style="font-size:12px; color:var(--accent); font-weight:700;">USE</span>
                    </div>
                </button>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div style="font-size:13px; color:var(--muted);">No coupons are currently available for this booking total.</div>
            <?php endif; ?>
        </div>

        <form method="post" action="process_payment.php" class="card">
            <input type="hidden" name="booking_id" value="<?= (int)$bookingId ?>">

            <div class="form-group">
                <label>How much would you like to pay?</label>
                <div class="pay-choice">
                    <label class="radio-card">
                        <input type="radio" name="pay_option" value="full" checked>
                        <span>Pay full amount &mdash; <?= money($balance) ?></span>
                    </label>
                    <label class="radio-card">
                        <input type="radio" name="pay_option" value="advance">
                        <span>Pay advance now (minimum <?= money($minAdvance) ?>), settle the rest at check-in</span>
                    </label>
                    <label class="radio-card">
                        <input type="radio" name="pay_option" value="hotel">
                        <span>Pay at hotel &mdash; pay <?= money($balance) ?> at check-in, no online payment now</span>
                    </label>
                </div>
            </div>

            <div id="payAtHotelNotice" style="display:none; border:1px solid #e7d5c8; background:var(--surface-2); border-radius:10px; padding:14px 16px; margin-bottom:18px;">
                <strong>Pay at Hotel selected</strong>
                <div style="font-size:13px; color:var(--muted); margin-top:4px;">Your booking will be confirmed now. No online payment will be recorded, and the remaining <?= money($balance) ?> will be due at the hotel during check-in.</div>
            </div>

            <div class="form-group" id="advanceAmountGroup" style="display:none;">
                <label>Advance amount</label>
                <input type="number" step="0.01" min="<?= $minAdvance ?>" max="<?= $balance ?>" name="advance_amount" value="<?= $minAdvance ?>">
            </div>

            <div id="onlinePaymentFields">
                <div class="form-group">
                    <label>Payment method</label>
                    <select name="payment_method" required>
                        <option value="UPI">UPI</option>
                        <option value="Card">Credit / Debit Card</option>
                        <option value="Net Banking">Net Banking</option>
                    </select>
                </div>

                <div class="form-group" id="upiGroup">
                    <label>UPI ID</label>
                    <input type="text" name="upi_id" placeholder="yourname@bank">
                </div>

                <div class="form-group" id="cardGroup" style="display:none;">
                    <label>Card number</label>
                    <input type="text" name="card_number" placeholder="4111 1111 1111 1111" maxlength="19">
                    <div style="display:flex; gap:12px; margin-top:12px;">
                        <input type="text" name="card_expiry" placeholder="MM/YY" maxlength="5" style="flex:1;">
                        <input type="text" name="card_cvv" placeholder="CVV" maxlength="3" style="flex:1;">
                    </div>
                </div>
            </div>

            <p id="gatewayNote" style="color:var(--muted); font-size:0.85rem; margin:16px 0;">This is a simulated payment gateway for demonstration purposes. No real transaction will occur.</p>

            <button id="paymentSubmitButton" type="submit" class="btn btn-primary" style="width:100%;">Proceed to Pay</button>
        </form>
    </div>
</section>

<script>
const radios = document.querySelectorAll('input[name="pay_option"]');
const advGroup = document.getElementById('advanceAmountGroup');
const onlinePaymentFields = document.getElementById('onlinePaymentFields');
const payAtHotelNotice = document.getElementById('payAtHotelNotice');
const gatewayNote = document.getElementById('gatewayNote');
const paymentSubmitButton = document.getElementById('paymentSubmitButton');
const methodSelect = document.querySelector('select[name="payment_method"]');
const upiGroup = document.getElementById('upiGroup');
const cardGroup = document.getElementById('cardGroup');

function updatePaymentOptionUI() {
    const selected = document.querySelector('input[name="pay_option"]:checked').value;
    const isAdvance = selected === 'advance';
    const isHotel = selected === 'hotel';

    advGroup.style.display = isAdvance ? 'block' : 'none';
    onlinePaymentFields.style.display = isHotel ? 'none' : 'block';
    payAtHotelNotice.style.display = isHotel ? 'block' : 'none';
    gatewayNote.style.display = isHotel ? 'none' : 'block';
    paymentSubmitButton.textContent = isHotel ? 'Confirm Pay at Hotel' : 'Proceed to Pay';

    if (!isHotel) {
        updatePaymentMethodUI();
    }
}

function updatePaymentMethodUI() {
    const v = methodSelect.value;
    upiGroup.style.display = v === 'UPI' ? 'block' : 'none';
    cardGroup.style.display = v === 'Card' ? 'block' : 'none';
}

radios.forEach(r => r.addEventListener('change', updatePaymentOptionUI));
methodSelect.addEventListener('change', updatePaymentMethodUI);
updatePaymentOptionUI();

document.querySelectorAll('.coupon-pick').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById('couponCodeInput');
        input.value = button.dataset.code;
        input.focus();
    });
});
</script>

<?php require 'includes/public_footer.php'; ?>
