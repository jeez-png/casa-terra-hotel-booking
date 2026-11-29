<?php
require 'config/db.php';
require 'includes/functions.php';

if (isGuestLoggedIn()) {
    redirect('guest_dashboard.php');
}

$next = $_GET['next'] ?? 'guest_dashboard.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $next      = $_POST['next'] ?? 'guest_dashboard.php';

    if (!$firstName || !$lastName || !$email || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare("SELECT guest_account_id FROM guest_accounts WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with that email already exists. Try signing in instead.';
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO guest_accounts (first_name, last_name, email, phone, password_hash) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$firstName, $lastName, $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT)]);
            $_SESSION['guest_account_id'] = $pdo->lastInsertId();
            $_SESSION['guest_account_name'] = $firstName;
            redirect($next ?: 'guest_dashboard.php');
        }
    }
}

$pageTitle = 'Create Account — Casa Terra';
require 'includes/public_header.php';
?>
<section>
    <div class="container" style="max-width:480px;">
        <div class="section-title" style="margin-bottom:20px;">
            <h2>Create Your Account</h2>
            <p>Save your details and keep track of every stay in one place.</p>
        </div>

        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

        <form method="post" class="card">
            <input type="hidden" name="next" value="<?= h($next) ?>">
            <div class="form-row">
                <div class="form-group"><label>First name</label><input type="text" name="first_name" required value="<?= h($_POST['first_name'] ?? '') ?>"></div>
                <div class="form-group"><label>Last name</label><input type="text" name="last_name" required value="<?= h($_POST['last_name'] ?? '') ?>"></div>
            </div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>"></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= h($_POST['phone'] ?? '') ?>"></div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="6">
                <div class="hint">Minimum 6 characters.</div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
        </form>

        <p style="text-align:center; margin-top:18px; font-size:14px; color:var(--muted);">
            Already have an account? <a href="guest_login.php?next=<?= urlencode($next) ?>">Sign in</a>
        </p>
    </div>
</section>
<?php require 'includes/public_footer.php'; ?>
