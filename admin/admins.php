<?php
require '../config/db.php';
require '../includes/functions.php';
requireSuperAdmin($pdo);

$admins = $pdo->query("SELECT * FROM admins ORDER BY created_at")->fetchAll();
$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';

$pageTitle = 'Admin Accounts — Casa Terra Admin';
$activeNav = 'admins';
require '../includes/admin_header.php';
?>
<div class="topbar"><h1>Admin Accounts</h1></div>
<div class="content">
    <?php if ($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

    <div class="card">
        <h2>Create New Admin</h2>
        <form method="post" action="admin_action.php">
            <input type="hidden" name="action" value="create">
            <div class="form-row">
                <div class="form-group"><label>Full name</label><input type="text" name="full_name" required></div>
                <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="6">
                <div class="hint">Minimum 6 characters.</div>
            </div>
            <button class="btn btn-primary btn-sm">Create Account</button>
        </form>
    </div>

    <div class="card">
        <h2>All Admins</h2>
        <p class="muted" style="font-size:13px; margin:-10px 0 16px;">Only the super admin can create or delete admin accounts. Regular admins can't access this page.</p>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Created</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($admins as $a): ?>
                <tr>
                    <td><?= h($a['full_name']) ?><?= $a['admin_id'] == $_SESSION['admin_id'] ? ' <span class="muted">(you)</span>' : '' ?></td>
                    <td><?= h($a['username']) ?></td>
                    <td>
                        <?php if ($a['is_super_admin']): ?>
                            <span class="pill pill-amber">Super Admin</span>
                        <?php else: ?>
                            <span class="pill pill-gray">Admin</span>
                        <?php endif; ?>
                    </td>
                    <td class="muted"><?= niceDateTime($a['created_at']) ?></td>
                    <td>
                        <?php if (!$a['is_super_admin'] && $a['admin_id'] != $_SESSION['admin_id']): ?>
                        <form method="post" action="admin_action.php" onsubmit="return confirm('Delete this admin account?')" style="display:inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="admin_id" value="<?= (int)$a['admin_id'] ?>">
                            <button class="btn btn-danger btn-sm">Delete</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require '../includes/admin_footer.php'; ?>
