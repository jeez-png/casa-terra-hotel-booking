<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$logs = $pdo->query(
    "SELECT al.*, a.full_name FROM admin_activity_log al
     JOIN admins a ON a.admin_id = al.admin_id
     ORDER BY al.log_id DESC LIMIT 200"
)->fetchAll();

$pageTitle = 'Activity Log — Casa Terra Admin';
$activeNav = 'activity';
require '../includes/admin_header.php';
?>
<div class="topbar"><h1>Activity Log</h1></div>
<div class="content">
    <div class="card">
        <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Admin</th><th>Action</th><th>Table</th><th>Record</th><th>Description</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?= niceDateTime($l['action_date']) ?></td>
                    <td><?= h($l['full_name']) ?></td>
                    <td><?= h($l['action_type']) ?></td>
                    <td><?= h($l['table_name'] ?: '—') ?></td>
                    <td><?= $l['record_id'] ? '#' . (int)$l['record_id'] : '—' ?></td>
                    <td><?= h($l['action_description'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$logs): ?><tr><td colspan="6" class="muted">No activity recorded yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require '../includes/admin_footer.php'; ?>
