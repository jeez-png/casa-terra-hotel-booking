<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

// Backfill invoices for older customer payments made before automatic invoice
// creation was added. This is safe because ensureBookingInvoice() reuses an
// existing invoice when one is already present.
$missingInvoiceBookings = $pdo->query(
    "SELECT DISTINCT p.booking_id
     FROM payments p
     LEFT JOIN invoices i ON i.booking_id = p.booking_id
     WHERE p.payment_status = 'Successful' AND i.invoice_id IS NULL"
)->fetchAll(PDO::FETCH_COLUMN);
foreach ($missingInvoiceBookings as $bookingId) {
    try { ensureBookingInvoice($pdo, (int)$bookingId); } catch (Exception $e) { /* keep page usable */ }
}

$filter = $_GET['status'] ?? 'all';
$validFilters = ['all', 'Paid', 'Partial', 'Pending'];
if (!in_array($filter, $validFilters, true)) $filter = 'all';

$sql = "SELECT i.*, g.first_name, g.last_name, g.email,
               COALESCE((SELECT SUM(CASE WHEN p.payment_type='Refund' THEN -p.amount ELSE p.amount END)
                         FROM payments p WHERE p.booking_id=i.booking_id AND p.payment_status='Successful'),0) AS paid_total
        FROM invoices i
        JOIN bookings b ON b.booking_id = i.booking_id
        JOIN booking_guests bg ON bg.booking_id = b.booking_id AND bg.guest_role = 'Main Guest'
        JOIN guests g ON g.guest_id = bg.guest_id";
$params = [];
if ($filter !== 'all') {
    $sql .= " WHERE i.payment_status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY (i.payment_status = 'Paid') DESC, i.invoice_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

$summary = $pdo->query(
    "SELECT COUNT(*) total,
            SUM(payment_status='Paid') paid_count,
            COALESCE(SUM(CASE WHEN payment_status='Paid' THEN grand_total ELSE 0 END),0) paid_value
     FROM invoices"
)->fetch();

$pageTitle = 'Invoices — Casa Terra Admin';
$activeNav = 'invoices';
require '../includes/admin_header.php';
?>
<div class="topbar">
    <h1>Customer Invoices</h1>
    <div class="gap-8">
        <a href="invoices.php?status=Paid" class="btn <?= $filter === 'Paid' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Paid</a>
        <a href="invoices.php" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?> btn-sm">All</a>
    </div>
</div>
<div class="content">
    <div class="stat-grid" style="grid-template-columns:repeat(3,minmax(180px,1fr));">
        <div class="stat-card"><div class="label">All Invoices</div><div class="value"><?= (int)$summary['total'] ?></div></div>
        <div class="stat-card"><div class="label">Paid In Full</div><div class="value"><?= (int)$summary['paid_count'] ?></div></div>
        <div class="stat-card"><div class="label">Paid Invoice Value</div><div class="value" style="font-size:25px;"><?= money($summary['paid_value']) ?></div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2><?= $filter === 'all' ? 'All Invoices' : h($filter) . ' Invoices' ?></h2>
                <div class="muted" style="font-size:12px; margin-top:5px;">Open any invoice to review the payment breakdown. Printing is available only after the invoice is paid in full.</div>
            </div>
            <form method="get" style="min-width:170px;">
                <select name="status" onchange="this.form.submit()">
                    <option value="all" <?= $filter==='all'?'selected':'' ?>>All statuses</option>
                    <option value="Paid" <?= $filter==='Paid'?'selected':'' ?>>Paid in full</option>
                    <option value="Partial" <?= $filter==='Partial'?'selected':'' ?>>Partial</option>
                    <option value="Pending" <?= $filter==='Pending'?'selected':'' ?>>Pending</option>
                </select>
            </form>
        </div>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Invoice #</th><th>Booking</th><th>Guest</th><th>Date</th><th>Grand Total</th><th>Paid</th><th>Balance Due</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><strong>#<?= (int)$inv['invoice_id'] ?></strong></td>
                    <td>#<?= (int)$inv['booking_id'] ?></td>
                    <td><?= h($inv['first_name'] . ' ' . $inv['last_name']) ?><div class="muted" style="font-size:11px;"><?= h($inv['email'] ?: '') ?></div></td>
                    <td><?= niceDateTime($inv['invoice_date']) ?></td>
                    <td><?= money($inv['grand_total']) ?></td>
                    <td><?= money(max(0, (float)$inv['paid_total'])) ?></td>
                    <td><?= money($inv['balance_due']) ?></td>
                    <td><span class="<?= statusClass($inv['payment_status']) ?>"><?= h($inv['payment_status']) ?></span></td>
                    <td style="white-space:nowrap;">
                        <a href="invoice_view.php?id=<?= (int)$inv['invoice_id'] ?>" class="btn btn-primary btn-sm">View Invoice</a>
                        <?php if ($inv['payment_status'] === 'Paid' && (float)$inv['balance_due'] <= 0.01): ?>
                            <a href="invoice_view.php?id=<?= (int)$inv['invoice_id'] ?>&print=1" target="_blank" rel="noopener" class="btn btn-outline btn-sm" title="Print this fully paid customer invoice">Print Invoice</a>
                        <?php endif; ?>
                        <a href="booking_view.php?id=<?= (int)$inv['booking_id'] ?>" class="btn btn-outline btn-sm">Booking</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$invoices): ?><tr><td colspan="9" class="muted">No invoices found for this status.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require '../includes/admin_footer.php'; ?>
