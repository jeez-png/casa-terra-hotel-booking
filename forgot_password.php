<?php
require 'config/db.php';
require 'includes/functions.php';

if (isGuestLoggedIn()) {
    redirect('guest_dashboard.php');
}

$error = '';
$success = '';
$stage = 'request';
$reset = $_SESSION['guest_password_reset'] ?? null;

if ($reset && (!isset($reset['expires_at']) || time() > $reset['expires_at'])) {
    unset($_SESSION['guest_password_reset']);
    $reset = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'request';

    if ($action === 'request') {
        $email = trim($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $pdo->prepare("SELECT guest_account_id, email, first_name FROM guest_accounts WHERE email = ?");
            $stmt->execute([$email]);
            $account = $stmt->fetch();

            if (!$account) {
                $error = 'No guest account was found with that email address.';
            } else {
                $code = (string)random_int(100000, 999999);
                $_SESSION['guest_password_reset'] = [
                    'guest_account_id' => (int)$account['guest_account_id'],
                    'email' => $account['email'],
                    'first_name' => $account['first_name'],
                    'code' => $code,
                    'expires_at' => time() + 900
                ];
                $reset = $_SESSION['guest_password_reset'];
                $stage = 'verify';
            }
        }
    } elseif ($action === 'reset') {
        $reset = $_SESSION['guest_password_reset'] ?? null;
        if (!$reset || time() > ($reset['expires_at'] ?? 0)) {
            unset($_SESSION['guest_password_reset']);
            $error = 'Your reset code has expired. Please request a new one.';
            $stage = 'request';
        } else {
            $code = trim($_POST['code'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (!hash_equals((string)$reset['code'], $code)) {
                $error = 'The verification code is incorrect.';
                $stage = 'verify';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters.';
                $stage = 'verify';
            } elseif ($password !== $confirm) {
                $error = 'The new passwords do not match.';
                $stage = 'verify';
            } else {
                $stmt = $pdo->prepare("UPDATE guest_accounts SET password_hash = ? WHERE guest_account_id = ?");
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $reset['guest_account_id']]);
                unset($_SESSION['guest_password_reset']);
                $reset = null;
                $stage = 'done';
                $success = 'Your password has been changed successfully. You can now sign in with the new password.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $reset) {
    $stage = 'verify';
}

$pageTitle = 'Forgot Password — Casa Terra';
require 'includes/public_header.php';
?>
<section>
    <div class="container" style="max-width:480px;">
        <div class="section-title" style="margin-bottom:20px;">
            <h2>Reset Password</h2>
            <p>Recover access to your Casa Terra guest account.</p>
        </div>

        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>

        <?php if ($stage === 'request'): ?>
        <form method="post" class="card">
            <input type="hidden" name="action" value="request">
            <div class="form-group">
                <label>Registered email</label>
                <input type="email" name="email" required autofocus value="<?= h($_POST['email'] ?? '') ?>" placeholder="you@example.com">
                <div class="hint">Enter the email address used when you created your guest account.</div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Send Reset Code</button>
        </form>
        <?php elseif ($stage === 'verify' && $reset): ?>
        <div class="card" style="margin-bottom:16px; background:var(--surface-2);">
            <div style="font-size:12px; color:var(--muted); margin-bottom:5px;">DEMO VERIFICATION CODE</div>
            <div style="font-size:28px; font-weight:700; letter-spacing:6px;"><?= h($reset['code']) ?></div>
            <p style="font-size:12px; color:var(--muted); margin:8px 0 0;">For this local college project, the code is shown here instead of being sent by email. It expires in 15 minutes.</p>
        </div>
        <form method="post" class="card">
            <input type="hidden" name="action" value="reset">
            <p style="margin-top:0; color:var(--muted); font-size:13px;">Resetting password for <strong><?= h($reset['email']) ?></strong></p>
            <div class="form-group">
                <label>Verification code</label>
                <input type="text" name="code" inputmode="numeric" maxlength="6" required placeholder="6-digit code">
            </div>
            <div class="form-group">
                <label>New password</label>
                <input type="password" name="password" minlength="6" required>
                <div class="hint">Minimum 6 characters.</div>
            </div>
            <div class="form-group">
                <label>Confirm new password</label>
                <input type="password" name="confirm_password" minlength="6" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Change Password</button>
        </form>
        <?php else: ?>
        <div style="text-align:center;">
            <a href="guest_login.php" class="btn btn-primary">Back to Sign In</a>
        </div>
        <?php endif; ?>

        <?php if ($stage !== 'done'): ?>
        <p style="text-align:center; margin-top:18px; font-size:14px; color:var(--muted);">
            Remembered your password? <a href="guest_login.php">Sign in</a>
        </p>
        <?php endif; ?>
    </div>
</section>
<?php require 'includes/public_footer.php'; ?>
