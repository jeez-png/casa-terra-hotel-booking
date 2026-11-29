<?php
require 'config/db.php';
require 'includes/functions.php';
requireGuestLogin();

$account = currentGuestAccount($pdo);
if (!$account) redirect('guest_login.php');

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? '';

    if ($formAction === 'update_details') {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');

        if (!$firstName || !$lastName || !$email) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $pdo->prepare("SELECT guest_account_id FROM guest_accounts WHERE email = ? AND guest_account_id != ?");
            $stmt->execute([$email, $account['guest_account_id']]);
            if ($stmt->fetch()) {
                $error = 'That email is already used by another account.';
            } else {
                $pdo->prepare("UPDATE guest_accounts SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE guest_account_id = ?")
                    ->execute([$firstName, $lastName, $email, $phone ?: null, $account['guest_account_id']]);
                $_SESSION['guest_account_name'] = $firstName;
                $account = currentGuestAccount($pdo);
                $msg = 'Your details have been updated.';
            }
        }
    } elseif ($formAction === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';

        if (!password_verify($current, $account['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } else {
            $pdo->prepare("UPDATE guest_accounts SET password_hash = ? WHERE guest_account_id = ?")
                ->execute([password_hash($new, PASSWORD_DEFAULT), $account['guest_account_id']]);
            $msg = 'Password changed successfully.';
        }
    }
}

$pageTitle = 'My Account — Casa Terra';
require 'includes/public_header.php';
?>
<section>
    <div class="container" style="max-width:520px;">
        <div class="section-title" style="margin-bottom:20px; text-align:left;">
            <h2>My Account</h2>
            <p><a href="guest_dashboard.php">&larr; Back to My Bookings</a></p>
        </div>

        <?php if ($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

        <div class="card" style="margin-bottom:20px;">
            <h3 style="margin-bottom:16px;">Your Details</h3>
            <form method="post">
                <input type="hidden" name="form_action" value="update_details">
                <div class="form-row">
                    <div class="form-group"><label>First name</label><input type="text" name="first_name" required value="<?= h($account['first_name']) ?>"></div>
                    <div class="form-group"><label>Last name</label><input type="text" name="last_name" required value="<?= h($account['last_name']) ?>"></div>
                </div>
                <div class="form-group"><label>Email</label><input type="email" name="email" required value="<?= h($account['email']) ?>"></div>
                <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= h($account['phone']) ?>"></div>
                <button type="submit" class="btn btn-primary btn-sm">Save Details</button>
            </form>
        </div>

        <div class="card">
            <h3 style="margin-bottom:16px;">Change Password</h3>
            <form method="post">
                <input type="hidden" name="form_action" value="change_password">
                <div class="form-group"><label>Current password</label><input type="password" name="current_password" required></div>
                <div class="form-group"><label>New password</label><input type="password" name="new_password" required minlength="6"></div>
                <button type="submit" class="btn btn-primary btn-sm">Change Password</button>
            </form>
        </div>

        <p style="text-align:center; margin-top:24px;"><a href="guest_logout.php" class="btn btn-outline btn-sm">Sign Out</a></p>
    </div>
</section>
<?php require 'includes/public_footer.php'; ?>
