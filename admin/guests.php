<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$q = trim($_GET['q'] ?? '');

$sql = "SELECT g.*, COUNT(bg.booking_id) AS total_bookings
        FROM guests g
        LEFT JOIN booking_guests bg ON bg.guest_id = g.guest_id";
$params = [];
if ($q) {
    $sql .= " WHERE g.first_name LIKE ? OR g.last_name LIKE ? OR g.phone LIKE ? OR g.email LIKE ?";
    $like = "%$q%";
    $params = [$like, $like, $like, $like];
}
$sql .= " GROUP BY g.guest_id ORDER BY g.guest_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$guests = $stmt->fetchAll();

$pageTitle = 'Guests — Casa Terra Admin';
$activeNav = 'guests';
require '../includes/admin_header.php';
?>
<div class="topbar"><h1>Guests</h1></div>
<div class="content">

    <div class="card" style="padding:16px 20px;">
        <form method="get" class="gap-8">
            <input type="text" name="q" placeholder="Search by name, phone or email" value="<?= h($q) ?>" style="max-width:320px;">
            <button class="btn btn-outline btn-sm">Search</button>
            <?php if ($q): ?><a href="guests.php" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
        </form>
    </div>

    <div class="card">
        <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Gender</th><th>ID Proof</th><th>Bookings</th></tr></thead>
            <tbody>
            <?php foreach ($guests as $g): ?>
                <tr>
                    <td><?= h($g['first_name'] . ' ' . $g['last_name']) ?></td>
                    <td><?= h($g['phone']) ?></td>
                    <td><?= h($g['email'] ?: '—') ?></td>
                    <td><?= h($g['gender']) ?></td>
                    <td><?= h($g['identity_proof_type']) ?> — <?= h($g['identity_proof_number']) ?></td>
                    <td><?= (int)$g['total_bookings'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$guests): ?><tr><td colspan="6" class="muted">No guests found.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require '../includes/admin_footer.php'; ?>
