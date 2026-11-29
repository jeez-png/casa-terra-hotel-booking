<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$statusFilter = $_GET['status'] ?? '';
$statuses = ['Pending', 'Confirmed', 'Checked-In', 'Checked-Out', 'Cancelled'];

$sql = "SELECT b.booking_id, b.check_in_date, b.check_out_date, b.booking_status,
               r.room_number, rt.room_type_name, g.first_name, g.last_name, g.phone
        FROM bookings b
        JOIN rooms r ON r.room_id = b.room_id
        JOIN room_types rt ON rt.room_type_id = r.room_type_id
        JOIN booking_guests bg ON bg.booking_id = b.booking_id AND bg.guest_role = 'Main Guest'
        JOIN guests g ON g.guest_id = bg.guest_id";
$params = [];
if ($statusFilter) {
    $sql .= " WHERE b.booking_status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY b.booking_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'Bookings — Casa Terra Admin';
$activeNav = 'bookings';
require '../includes/admin_header.php';
?>
<div class="topbar"><h1>Bookings</h1></div>
<div class="content">

    <div class="card" style="padding:14px 20px;">
        <div class="gap-8">
            <a href="bookings.php" class="btn btn-sm <?= $statusFilter=='' ? 'btn-primary' : 'btn-outline' ?>">All</a>
            <?php foreach ($statuses as $s): ?>
                <a href="bookings.php?status=<?= urlencode($s) ?>" class="btn btn-sm <?= $statusFilter===$s ? 'btn-primary' : 'btn-outline' ?>"><?= h($s) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Guest</th><th>Phone</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td>#<?= (int)$b['booking_id'] ?></td>
                    <td><?= h($b['first_name'] . ' ' . $b['last_name']) ?></td>
                    <td><?= h($b['phone']) ?></td>
                    <td><?= h($b['room_type_name']) ?> (<?= h($b['room_number']) ?>)</td>
                    <td><?= niceDate($b['check_in_date']) ?></td>
                    <td><?= niceDate($b['check_out_date']) ?></td>
                    <td><span class="<?= statusClass($b['booking_status']) ?>"><?= h($b['booking_status']) ?></span></td>
                    <td><a href="booking_view.php?id=<?= (int)$b['booking_id'] ?>" class="btn btn-outline btn-sm">View</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?><tr><td colspan="8" class="muted">No bookings found.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require '../includes/admin_footer.php'; ?>
