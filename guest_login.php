<?php
require 'config/db.php';
require 'includes/functions.php';

if (isGuestLoggedIn()) {
    redirect('guest_dashboard.php');
}

$next = $_GET['next'] ?? 'guest_dashboard.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $next     = $_POST['next'] ?? 'guest_dashboard.php';

    $stmt = $pdo->prepare("SELECT * FROM guest_accounts WHERE email = ?");
    $stmt->execute([$email]);
    $account = $stmt->fetch();

    if ($account && password_verify($password, $account['password_hash'])) {
        $_SESSION['guest_account_id'] = $account['guest_account_id'];
        $_SESSION['guest_account_name'] = $account['first_name'];
        redirect($next ?: 'guest_dashboard.php');
    } else {
        $error = 'Incorrect email or password.';
    }
}

$pageTitle = 'Sign In — Casa Terra';
require 'includes/public_header.php';
?>
<section>
    <div class="container" style="max-width:420px;">
        <div class="section-title" style="margin-bottom:20px;">
            <h2>Sign In</h2>
            <p>Access your bookings and pay from one place.</p>
        </div>

        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

        <form method="post" class="card">
            <input type="hidden" name="next" value="<?= h($next) ?>">
            <div class="form-group"><label>Email</label><input type="email" name="email" required autofocus></div>
            <div class="form-group">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
                    <label style="margin-bottom:7px;">Password</label>
                    <a href="forgot_password.php" style="font-size:12px; color:var(--accent); font-weight:600;">Forgot password?</a>
                </div>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
        </form>

        <p style="text-align:center; margin-top:18px; font-size:14px; color:var(--muted);">
            New here? <a href="guest_register.php?next=<?= urlencode($next) ?>">Create an account</a>
        </p>
        <p style="text-align:center; margin-top:8px; font-size:13px;">
            <a href="index.php" class="muted">Continue without signing in &rarr;</a>
        </p>
    </div>
</section>
<?php require 'includes/public_footer.php'; ?>
