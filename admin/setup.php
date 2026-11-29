<?php
require '../config/db.php';
require '../includes/functions.php';

$count = $pdo->query("SELECT COUNT(*) c FROM admins")->fetch()['c'];
if ($count > 0) {
    redirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullName = trim($_POST['full_name'] ?? '');

    if (!$username || !$password || !$fullName) {
        $error = 'All fields are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, full_name, is_super_admin) VALUES (?, ?, ?, 1)");
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName]);
        redirect('login.php?created=1');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Admin — Casa Terra</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="login-page">
    <div class="login-box">
        <div class="brand">Casa <span>Terra</span></div>
        <p class="sub">Create your first admin account</p>
        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>Full name</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="6">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
        </form>
    </div>
</div>
</body>
</html>
