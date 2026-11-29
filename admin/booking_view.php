<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT b.*, r.room_number, r.room_id AS room_pk, rt.room_type_name, COALESCE(b.booked_room_price, r.room_price, rt.room_price) AS room_price
     FROM bookings b
     JOIN rooms r ON r.room_id = b.room_id
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     WHERE b.booking_id = ?"
);
$stmt->execute([$id]);
$booking = $stmt->fetch();
if (!$booking) redirect('bookings.php');

$linkedAccount = null;
if (!empty($booking['guest_account_id'])) {
    $acctStmt = $pdo->prepare("SELECT * FROM guest_accounts WHERE guest_account_id = ?");
    $acctStmt->execute([$booking['guest_account_id']]);
    $linkedAccount = $acctStmt->fetch();
}

$guestStmt = $pdo->prepare(
    "SELECT g.*, bg.guest_role FROM booking_guests bg
     JOIN guests g ON g.guest_id = bg.guest_id WHERE bg.booking_id = ?"
);
$guestStmt->execute([$id]);
$guests = $guestStmt->fetchAll();
$mainGuest = $guests[0] ?? null;
foreach ($guests as $g) if ($g['guest_role'] === 'Main Guest') { $mainGuest = $g; break; }

$svcStmt = $pdo->prepare(
    "SELECT bs.*, s.service_name FROM booking_services bs
     JOIN services s ON s.service_id = bs.service_id WHERE bs.booking_id = ?"
);
$svcStmt->execute([$id]);
$services = $svcStmt->fetchAll();

$payStmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? ORDER BY payment_date DESC");
$payStmt->execute([$id]);
$payments = $payStmt->fetchAll();

$invStmt = $pdo->prepare("SELECT * FROM invoices WHERE booking_id = ?");
$invStmt->execute([$id]);
$invoice = $invStmt->fetch();

$cancelStmt = $pdo->prepare("SELECT * FROM booking_cancellations WHERE booking_id = ?");
$cancelStmt->execute([$id]);
$cancellation = $cancelStmt->fetch();

$n = nights($booking['check_in_date'], $booking['check_out_date']);
$roomTotal = $n * $booking['room_price'];
$svcTotal = 0;
foreach ($services as $s) $svcTotal += $s['quantity'] * $s['unit_price'];
$appliedCoupon = getAppliedCoupon($pdo, $id);
$discount = $appliedCoupon ? (float)$appliedCoupon['discount_amount'] : 0.0;
$payableTotal = max(0, $roomTotal + $svcTotal - $discount);
$totalPaid = 0;
foreach ($payments as $p) if ($p['payment_status'] === 'Successful') $totalPaid += $p['amount'];

$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';

$pageTitle = 'Booking #' . $id . ' — Casa Terra Admin';
$activeNav = 'bookings';
require '../includes/admin_header.php';
?>
<div class="topbar">
    <h1>Booking #<?= (int)$booking['booking_id'] ?></h1>
    <a href="bookings.php" class="btn btn-outline btn-sm">&larr; Back to Bookings</a>
</div>
<div class="content">

    <?php if ($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

    <div class="card flex-between">
        <div>
            <div class="muted" style="font-size:12px; text-transform:uppercase; letter-spacing:.5px;">Status</div>
            <div style="margin-top:6px;"><span class="<?= statusClass($booking['booking_status']) ?>" style="font-size:13px;"><?= h($booking['booking_status']) ?></span></div>
        </div>
        <form method="post" action="booking_action.php" class="gap-8">
            <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
            <input type="hidden" name="action" value="update_status">
            <select name="new_status">
                <?php foreach (['Pending','Confirmed','Checked-In','Checked-Out','Cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $booking['booking_status']===$s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline btn-sm">Update Status</button>
        </form>
        <div class="gap-8">
            <?php if (!$booking['actual_check_in']): ?>
            <form method="post" action="booking_action.php">
                <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
                <input type="hidden" name="action" value="checkin">
                <button class="btn btn-primary btn-sm">Check In</button>
            </form>
            <?php elseif (!$booking['actual_check_out']): ?>
            <form method="post" action="booking_action.php">
                <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
                <input type="hidden" name="action" value="checkout">
                <button class="btn btn-primary btn-sm">Check Out</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="stat-grid" style="grid-template-columns:repeat(4,1fr);">
        <div class="stat-card"><div class="label">Room</div><div class="value" style="font-size:18px;"><?= h($booking['room_type_name']) ?> (<?= h($booking['room_number']) ?>)</div></div>
        <div class="stat-card"><div class="label">Stay</div><div class="value" style="font-size:16px;"><?= niceDate($booking['check_in_date']) ?> &rarr; <?= niceDate($booking['check_out_date']) ?><div class="muted" style="font-size:12px; font-weight:400; margin-top:4px;"><?= $n ?> night(s), <?= (int)$booking['number_of_guests'] ?> guest(s)</div></div></div>
        <div class="stat-card"><div class="label">Actual Check-in</div><div class="value" style="font-size:16px;"><?= niceDateTime($booking['actual_check_in']) ?></div></div>
        <div class="stat-card"><div class="label">Actual Check-out</div><div class="value" style="font-size:16px;"><?= niceDateTime($booking['actual_check_out']) ?></div></div>
    </div>

    <div class="card">
        <h2>Guests</h2>
        <?php if ($linkedAccount): ?>
            <p class="muted" style="font-size:13px; margin:-6px 0 14px;">
                Booked via account: <strong><?= h($linkedAccount['first_name'] . ' ' . $linkedAccount['last_name']) ?></strong> (<?= h($linkedAccount['email']) ?>)
            </p>
        <?php else: ?>
            <p class="muted" style="font-size:13px; margin:-6px 0 14px;">Guest checkout — no account linked.</p>
        <?php endif; ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Email</th><th>Gender</th><th>ID Proof</th></tr></thead>
            <tbody>
            <?php foreach ($guests as $g): ?>
                <tr>
                    <td><?= h($g['first_name'] . ' ' . $g['last_name']) ?></td>
                    <td><?= h($g['guest_role']) ?></td>
                    <td><?= h($g['phone']) ?></td>
                    <td><?= h($g['email'] ?: '—') ?></td>
                    <td><?= h($g['gender']) ?></td>
                    <td><?= h($g['identity_proof_type']) ?> — <?= h($g['identity_proof_number']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card">
        <h2>Charges</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Amount</th></tr></thead>
            <tbody>
                <tr><td><?= h($booking['room_type_name']) ?> Room</td><td><?= $n ?> night(s)</td><td><?= money($booking['room_price']) ?></td><td><?= money($roomTotal) ?></td></tr>
                <?php foreach ($services as $s): ?>
                <tr><td><?= h($s['service_name']) ?></td><td><?= (int)$s['quantity'] ?></td><td><?= money($s['unit_price']) ?></td><td><?= money($s['quantity']*$s['unit_price']) ?></td></tr>
                <?php endforeach; ?>
                <tr><td colspan="3" style="text-align:right;">Booking Charges</td><td><?= money($roomTotal + $svcTotal) ?></td></tr>
                <?php if ($appliedCoupon): ?>
                <tr><td colspan="3" style="text-align:right; color:var(--green);">Coupon <?= h($appliedCoupon['coupon_code']) ?></td><td style="color:var(--green);">&minus;<?= money($discount) ?></td></tr>
                <?php endif; ?>
                <tr><td colspan="3" style="text-align:right; font-weight:700;">Estimated Total</td><td style="font-weight:700;"><?= money($payableTotal) ?></td></tr>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Invoice</h2>
            <?php if (!$invoice): ?>
            <form method="post" action="booking_action.php">
                <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
                <input type="hidden" name="action" value="generate_invoice">
                <button class="btn btn-primary btn-sm">Generate Invoice</button>
            </form>
            <?php else: ?>
                <a href="invoice_view.php?id=<?= (int)$invoice['invoice_id'] ?>" class="btn btn-primary btn-sm">View Customer Invoice</a>
            <?php endif; ?>
        </div>
        <?php if ($invoice): ?>
        <table class="summary-table" style="width:100%; border-collapse:collapse;">
            <tr><td class="muted">Invoice #</td><td><?= (int)$invoice['invoice_id'] ?></td></tr>
            <tr><td class="muted">Date</td><td><?= niceDateTime($invoice['invoice_date']) ?></td></tr>
            <tr><td class="muted">Subtotal</td><td><?= money($invoice['subtotal']) ?></td></tr>
            <tr><td class="muted">Tax</td><td><?= money($invoice['tax_amount']) ?></td></tr>
            <tr><td class="muted">Discount</td><td><?= money($invoice['discount_amount']) ?></td></tr>
            <tr><td class="muted">Grand Total</td><td><strong><?= money($invoice['grand_total']) ?></strong></td></tr>
            <tr><td class="muted">Advance Paid</td><td><?= money($invoice['advance_paid']) ?></td></tr>
            <tr><td class="muted">Balance Due</td><td><?= money($invoice['balance_due']) ?></td></tr>
            <tr><td class="muted">Payment Status</td><td><span class="<?= statusClass($invoice['payment_status']) ?>"><?= h($invoice['payment_status']) ?></span></td></tr>
        </table>
        <?php else: ?>
            <p class="muted">No invoice has been generated for this booking yet.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Payments</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Type</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= niceDateTime($p['payment_date']) ?></td>
                    <td><?= money($p['amount']) ?></td>
                    <td><?= h($p['payment_method']) ?></td>
                    <td><?= h($p['payment_type']) ?></td>
                    <td><span class="<?= statusClass($p['payment_status']) ?>"><?= h($p['payment_status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?><tr><td colspan="5" class="muted">No payments recorded.</td></tr><?php endif; ?>
            <tr><td colspan="1" style="font-weight:700;">Total Paid</td><td style="font-weight:700;" colspan="4"><?= money($totalPaid) ?></td></tr>
            </tbody>
        </table>
        </div>

        <form method="post" action="booking_action.php" style="margin-top:18px; max-width:480px;">
            <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
            <input type="hidden" name="action" value="add_payment">
            <div class="form-row">
                <div class="form-group"><label>Amount</label><input type="number" step="0.01" min="0.01" name="amount" required></div>
                <div class="form-group"><label>Method</label>
                    <select name="payment_method">
                        <option>UPI</option><option>Card</option><option>Cash</option><option>Net Banking</option>
                    </select>
                </div>
            </div>
            <div class="form-group"><label>Type</label>
                <select name="payment_type"><option>Advance</option><option>Final</option><option>Refund</option></select>
            </div>
            <button class="btn btn-primary btn-sm">Record Payment</button>
        </form>
    </div>

    <?php if ($booking['booking_status'] !== 'Cancelled' && !$cancellation): ?>
    <div class="card">
        <h2>Cancel Booking</h2>
        <form method="post" action="booking_action.php" style="max-width:480px;">
            <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
            <input type="hidden" name="action" value="cancel">
            <div class="form-group"><label>Reason</label><textarea name="reason" rows="2" required></textarea></div>
            <div class="form-group"><label>Refund amount</label><input type="number" step="0.01" min="0" name="refund_amount" value="0"></div>
            <button class="btn btn-danger btn-sm" onclick="return confirm('Cancel this booking?')">Cancel Booking</button>
        </form>
    </div>
    <?php elseif ($cancellation): ?>
    <div class="card">
        <h2>Cancellation</h2>
        <p><strong>Reason:</strong> <?= h($cancellation['cancellation_reason']) ?></p>
        <p><strong>Refund:</strong> <?= money($cancellation['refund_amount']) ?></p>
        <p class="muted">Cancelled on <?= niceDateTime($cancellation['cancellation_date']) ?></p>
    </div>
    <?php endif; ?>

</div>
<?php require '../includes/admin_footer.php'; ?>
