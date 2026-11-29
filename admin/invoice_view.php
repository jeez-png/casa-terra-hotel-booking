<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$invoiceId = (int)($_GET['id'] ?? 0);
$printRequested = isset($_GET['print']) && $_GET['print'] === '1';
$autoPrint = false;
$stmt = $pdo->prepare(
    "SELECT i.*, b.check_in_date, b.check_out_date, b.number_of_guests, b.booking_status,
            r.room_number, rt.room_type_name,
            g.first_name, g.last_name, g.email, g.phone
     FROM invoices i
     JOIN bookings b ON b.booking_id = i.booking_id
     JOIN rooms r ON r.room_id = b.room_id
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     JOIN booking_guests bg ON bg.booking_id = b.booking_id AND bg.guest_role = 'Main Guest'
     JOIN guests g ON g.guest_id = bg.guest_id
     WHERE i.invoice_id = ?"
);
$stmt->execute([$invoiceId]);
$invoice = $stmt->fetch();
if (!$invoice) redirect('invoices.php');

// Keep status and balance current before displaying it.
syncBookingInvoiceTotals($pdo, (int)$invoice['booking_id']);
$stmt->execute([$invoiceId]);
$invoice = $stmt->fetch();

$canPrint = $invoice && $invoice['payment_status'] === 'Paid' && (float)$invoice['balance_due'] <= 0.01;
$autoPrint = $printRequested && $canPrint;
$printBlocked = $printRequested && !$canPrint;

$itemStmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY invoice_item_id");
$itemStmt->execute([$invoiceId]);
$items = $itemStmt->fetchAll();

$payStmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? ORDER BY payment_date, payment_id");
$payStmt->execute([$invoice['booking_id']]);
$payments = $payStmt->fetchAll();
$paidTotal = getPaidTotal($pdo, (int)$invoice['booking_id']);

$appliedCoupon = getAppliedCoupon($pdo, (int)$invoice['booking_id']);

$pageTitle = 'Invoice #' . $invoiceId . ' — Casa Terra Admin';
$activeNav = 'invoices';
require '../includes/admin_header.php';
?>
<style>
.invoice-sheet{max-width:820px;margin:0 auto}.invoice-brand{font-family:'Playfair Display',serif;font-size:28px;font-weight:700}.invoice-brand span{color:var(--accent)}
.invoice-meta{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin:22px 0}.invoice-meta-box{border:1px solid var(--border);border-radius:9px;padding:16px;background:#fff}
.invoice-total-row td{font-size:15px;font-weight:700}.paid-banner{padding:12px 16px;border:1px solid #bfe0cb;background:#e9f3ec;color:#2c5c3d;border-radius:9px;font-weight:700;text-align:center;margin-bottom:18px}
@media print{.sidebar,.topbar,.no-print{display:none!important}.admin-wrap,.main{display:block!important}.content{padding:0!important}.invoice-sheet{max-width:none}.card{box-shadow:none!important;border:0!important;margin:0 0 14px!important}body{background:#fff!important}.paid-banner{break-inside:avoid}table{break-inside:auto}tr{break-inside:avoid;break-after:auto}@page{margin:12mm}}
<?php if (!$canPrint): ?><style media="print">.invoice-sheet{display:none!important}body::before{content:'Invoice printing is available only after full payment.';display:block;font:700 18px Arial,sans-serif;padding:30px;}</style><?php endif; ?>
@media(max-width:700px){.invoice-meta{grid-template-columns:1fr}}
</style>
<div class="topbar no-print">
    <h1>Customer Invoice #<?= (int)$invoice['invoice_id'] ?></h1>
    <div class="gap-8">
        <?php if ($canPrint): ?>
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Print / Save PDF</button>
        <?php endif; ?>
        <a href="invoices.php" class="btn btn-outline btn-sm">&larr; Back to Invoices</a>
    </div>
</div>
<div class="content">
    <?php if (!$canPrint): ?>
        <div class="alert alert-error no-print" style="max-width:820px;margin:0 auto 16px;">
            This invoice is not fully paid yet. Printing will be available after the balance reaches ₹0.00.
        </div>
    <?php elseif ($printBlocked): ?>
        <div class="alert alert-error no-print" style="max-width:820px;margin:0 auto 16px;">Printing is unavailable for this invoice.</div>
    <?php endif; ?>
    <div class="invoice-sheet">
        <?php if ($invoice['payment_status'] === 'Paid'): ?>
            <div class="paid-banner">✓ PAID IN FULL — Customer payment completed</div>
        <?php endif; ?>

        <div class="card">
            <div class="flex-between" style="align-items:flex-start;gap:20px;">
                <div>
                    <div class="invoice-brand">Casa <span>Terra</span></div>
                    <div class="muted" style="margin-top:5px;">Hotel Booking & Check-in System</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-family:'Playfair Display',serif;font-size:24px;font-weight:700;">INVOICE</div>
                    <div class="muted">#<?= (int)$invoice['invoice_id'] ?></div>
                    <div class="muted"><?= niceDateTime($invoice['invoice_date']) ?></div>
                </div>
            </div>

            <div class="invoice-meta">
                <div class="invoice-meta-box">
                    <div class="muted" style="font-size:11px;text-transform:uppercase;font-weight:700;letter-spacing:.7px;margin-bottom:8px;">Billed To</div>
                    <strong><?= h($invoice['first_name'] . ' ' . $invoice['last_name']) ?></strong><br>
                    <?php if ($invoice['email']): ?><span class="muted"><?= h($invoice['email']) ?></span><br><?php endif; ?>
                    <?php if ($invoice['phone']): ?><span class="muted"><?= h($invoice['phone']) ?></span><?php endif; ?>
                </div>
                <div class="invoice-meta-box">
                    <div class="muted" style="font-size:11px;text-transform:uppercase;font-weight:700;letter-spacing:.7px;margin-bottom:8px;">Booking Details</div>
                    Booking #<?= (int)$invoice['booking_id'] ?><br>
                    <?= h($invoice['room_type_name']) ?> — Room <?= h($invoice['room_number']) ?><br>
                    <span class="muted"><?= niceDate($invoice['check_in_date']) ?> → <?= niceDate($invoice['check_out_date']) ?> · <?= (int)$invoice['number_of_guests'] ?> guest(s)</span>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead><tr><th>Description</th><th>Type</th><th>Qty</th><th>Unit Price</th><th style="text-align:right;">Amount</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= h($item['description']) ?></td>
                            <td><?= h($item['item_type']) ?></td>
                            <td><?= (int)$item['quantity'] ?></td>
                            <td><?= money($item['unit_price']) ?></td>
                            <td style="text-align:right;"><?= money($item['amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$items): ?><tr><td colspan="5" class="muted">No invoice items found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div style="max-width:390px;margin:22px 0 0 auto;">
                <table>
                    <tr><td class="muted">Subtotal</td><td style="text-align:right;"><?= money($invoice['subtotal']) ?></td></tr>
                    <?php if ((float)$invoice['tax_amount'] > 0): ?><tr><td class="muted">Tax</td><td style="text-align:right;"><?= money($invoice['tax_amount']) ?></td></tr><?php endif; ?>
                    <?php if ((float)$invoice['discount_amount'] > 0): ?>
                        <tr><td class="muted">Coupon Discount<?= $appliedCoupon ? ' (' . h($appliedCoupon['coupon_code']) . ')' : '' ?></td><td style="text-align:right;color:#2c7a3f;">−<?= money($invoice['discount_amount']) ?></td></tr>
                    <?php endif; ?>
                    <tr class="invoice-total-row"><td>Grand Total</td><td style="text-align:right;"><?= money($invoice['grand_total']) ?></td></tr>
                    <tr><td class="muted">Total Paid</td><td style="text-align:right;"><?= money($paidTotal) ?></td></tr>
                    <tr class="invoice-total-row"><td>Balance Due</td><td style="text-align:right;"><?= money($invoice['balance_due']) ?></td></tr>
                    <tr><td class="muted">Payment Status</td><td style="text-align:right;"><span class="<?= statusClass($invoice['payment_status']) ?>"><?= h($invoice['payment_status']) ?></span></td></tr>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Payment History</h2>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Method</th><th>Type</th><th>Status</th><th style="text-align:right;">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?= niceDateTime($payment['payment_date']) ?></td>
                        <td><?= h($payment['payment_method']) ?></td>
                        <td><?= h($payment['payment_type']) ?></td>
                        <td><span class="<?= statusClass($payment['payment_status']) ?>"><?= h($payment['payment_status']) ?></span></td>
                        <td style="text-align:right;"><?= $payment['payment_type']==='Refund' ? '−' : '' ?><?= money($payment['amount']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$payments): ?><tr><td colspan="5" class="muted">No payments recorded.</td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <div class="no-print" style="text-align:center;margin:12px 0 0;">
            <span class="muted" style="font-size:12px;"><?= $canPrint ? 'Use <strong>Print / Save PDF</strong> to print the fully paid customer invoice or save a PDF copy.' : 'Printing is disabled until this invoice is paid in full.' ?></span>
        </div>
    </div>
</div>
<?php if ($autoPrint): ?>
<script>
window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 250);
});
</script>
<?php endif; ?>
<?php require '../includes/admin_footer.php'; ?>
