<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$services = $pdo->query("SELECT * FROM services ORDER BY service_name")->fetchAll();
$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';

$pageTitle = 'Services — Casa Terra Admin';
$activeNav = 'services';
require '../includes/admin_header.php';
?>
<div class="topbar"><h1>Services</h1></div>
<div class="content">
    <?php if ($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

    <div class="card">
        <h2>Add New Service</h2>
        <form method="post" action="service_action.php">
            <input type="hidden" name="action" value="add">
            <div class="form-row">
                <div class="form-group"><label>Service name</label><input type="text" name="service_name" required></div>
                <div class="form-group"><label>Price</label><input type="number" step="0.01" min="0" name="service_price" required></div>
            </div>
            <div class="form-group"><label>Description</label><input type="text" name="service_description"></div>
            <button class="btn btn-primary btn-sm">Add Service</button>
        </form>
    </div>

    <div class="card">
        <h2>All Services</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Description</th><th>Price</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td><?= h($s['service_name']) ?></td>
                    <td class="muted"><?= h($s['service_description'] ?: '—') ?></td>
                    <td><?= money($s['service_price']) ?></td>
                    <td>
                        <form method="post" action="service_action.php" onsubmit="return confirm('Delete this service?')" style="display:inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="service_id" value="<?= (int)$s['service_id'] ?>">
                            <button class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$services): ?><tr><td colspan="4" class="muted">No services yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require '../includes/admin_footer.php'; ?>
