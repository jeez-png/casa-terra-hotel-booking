<?php
require '../config/db.php';
require '../includes/functions.php';
requireSuperAdmin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admins.php');
}

$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$fullName || !$username || !$password) {
        redirect('admins.php?err=' . urlencode('All fields are required.'));
    }
    if (strlen($password) < 6) {
        redirect('admins.php?err=' . urlencode('Password must be at least 6 characters.'));
    }

    $stmt = $pdo->prepare("SELECT admin_id FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        redirect('admins.php?err=' . urlencode('That username is already taken.'));
    }

    $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, full_name) VALUES (?, ?, ?)");
    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName]);
    $newId = $pdo->lastInsertId();

    logActivity($pdo, $_SESSION['admin_id'], 'Create Admin', 'admins', $newId, "Created admin account for $fullName ($username)");
    redirect('admins.php?msg=' . urlencode('Admin account created.'));

} elseif ($action === 'delete') {
    $adminId = (int)($_POST['admin_id'] ?? 0);

    if ($adminId === (int)$_SESSION['admin_id']) {
        redirect('admins.php?err=' . urlencode('You cannot delete your own account while signed in.'));
    }

    $count = $pdo->query("SELECT COUNT(*) c FROM admins")->fetch()['c'];
    if ($count <= 1) {
        redirect('admins.php?err=' . urlencode('At least one admin account must remain.'));
    }

    $stmt = $pdo->prepare("SELECT full_name, username, is_super_admin FROM admins WHERE admin_id = ?");
    $stmt->execute([$adminId]);
    $target = $stmt->fetch();

    if ($target && $target['is_super_admin']) {
        redirect('admins.php?err=' . urlencode('The super admin account cannot be deleted.'));
    }

    if ($target) {
        try {
            $pdo->prepare("DELETE FROM admins WHERE admin_id = ?")->execute([$adminId]);
            logActivity($pdo, $_SESSION['admin_id'], 'Delete Admin', 'admins', $adminId, "Deleted admin account for {$target['full_name']} ({$target['username']})");
            redirect('admins.php?msg=' . urlencode('Admin account deleted.'));
        } catch (Exception $e) {
            redirect('admins.php?err=' . urlencode('This admin has activity history and cannot be deleted. You can leave the account in place, or remove their activity log entries first.'));
        }
    }

    redirect('admins.php?err=' . urlencode('Admin not found.'));

} else {
    redirect('admins.php');
}
