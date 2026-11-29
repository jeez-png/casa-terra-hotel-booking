<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$totalBookings   = $pdo->query("SELECT COUNT(*) c FROM bookings")->fetch()['c'];
$pendingCount    = $pdo->query("SELECT COUNT(*) c FROM bookings WHERE booking_status='Pending'")->fetch()['c'];
$checkedInCount  = $pdo->query("SELECT COUNT(*) c FROM bookings WHERE booking_status='Checked-In'")->fetch()['c'];
$revenue         = $pdo->query("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE payment_status='Successful'")->fetch()['s'];
$availableRooms  = $pdo->query("SELECT COUNT(*) c FROM rooms WHERE room_status='Available'")->fetch()['c'];
$totalRooms      = $pdo->query("SELECT COUNT(*) c FROM rooms")->fetch()['c'];

$recent = $pdo->query(
    "SELECT b.booking_id, b.check_in_date, b.check_out_date, b.booking_status,
            r.room_number, rt.room_type_name, g.first_name, g.last_name
     FROM bookings b
     JOIN rooms r ON r.room_id = b.room_id
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     JOIN booking_guests bg ON bg.booking_id = b.booking_id AND bg.guest_role = 'Main Guest'
     JOIN guests g ON g.guest_id = bg.guest_id
     ORDER BY b.booking_id DESC LIMIT 8"
)->fetchAll();

$pageTitle = 'Dashboard — Casa Terra Admin';
$activeNav = 'dashboard';
require '../includes/admin_header.php';
?>
<div class="topbar"><h1>Dashboard</h1></div>
<div class="content">
    <?php if (!empty($_GET['msg'])): ?><div class="alert alert-success"><?= h($_GET['msg']) ?></div><?php endif; ?>
    <?php if (!empty($_GET['err'])): ?><div class="alert alert-error"><?= h($_GET['err']) ?></div><?php endif; ?>

    <div class="stat-grid">
        <div class="stat-card"><div class="label">Total Bookings</div><div class="value"><?= (int)$totalBookings ?></div></div>
        <div class="stat-card"><div class="label">Pending</div><div class="value"><?= (int)$pendingCount ?></div></div>
        <div class="stat-card"><div class="label">Checked-In Now</div><div class="value"><?= (int)$checkedInCount ?></div></div>
        <div class="stat-card"><div class="label">Rooms Available</div><div class="value"><?= (int)$availableRooms ?>/<?= (int)$totalRooms ?></div></div>
        <div class="stat-card"><div class="label">Total Revenue</div><div class="value"><?= money($revenue) ?></div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Recent Bookings</h2><a href="bookings.php" class="btn btn-outline btn-sm">View all</a></div>
        <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $b): ?>
                <tr>
                    <td>#<?= (int)$b['booking_id'] ?></td>
                    <td><?= h($b['first_name'] . ' ' . $b['last_name']) ?></td>
                    <td><?= h($b['room_type_name']) ?> (<?= h($b['room_number']) ?>)</td>
                    <td><?= niceDate($b['check_in_date']) ?></td>
                    <td><?= niceDate($b['check_out_date']) ?></td>
                    <td><span class="<?= statusClass($b['booking_status']) ?>"><?= h($b['booking_status']) ?></span></td>
                    <td><a href="booking_view.php?id=<?= (int)$b['booking_id'] ?>" class="btn btn-outline btn-sm">View</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="7" class="muted">No bookings yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require '../includes/admin_footer.php'; ?>
