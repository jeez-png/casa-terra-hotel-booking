<?php
require 'config/db.php';
require 'includes/functions.php';

$roomTypeId = (int)($_GET['room_type_id'] ?? 0);
$checkin  = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';

$stmt = $pdo->prepare(
    "SELECT rt.*,
            COALESCE((SELECT MIN(r.room_price) FROM rooms r WHERE r.room_type_id = rt.room_type_id AND r.room_status != 'Maintenance'), rt.room_price) AS display_price
     FROM room_types rt
     WHERE rt.room_type_id = ?"
);
$stmt->execute([$roomTypeId]);
$roomType = $stmt->fetch();

if (!$roomType) {
    redirect('rooms.php');
}

$services = $pdo->query("SELECT * FROM services ORDER BY service_name")->fetchAll();

$error = $_GET['error'] ?? '';
$guestAccount = currentGuestAccount($pdo);

$pageTitle = 'Book ' . $roomType['room_type_name'] . ' — Casa Terra';
require 'includes/public_header.php';
?>

<section style="padding-top:56px;">
    <div class="container" style="max-width:720px;">
        <div class="section-title" style="margin-bottom:28px;">
            <span class="eyebrow">Reserve</span>
            <h2><?= h($roomType['room_type_name']) ?> — from <?= money($roomType['display_price']) ?> / night</h2>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post" action="process_booking.php" class="card">
            <input type="hidden" name="room_type_id" value="<?= (int)$roomType['room_type_id'] ?>">

            <h3 style="font-size:16px; margin-bottom:16px;">Stay details</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Check-in</label>
                    <input type="date" name="check_in_date" value="<?= h($checkin) ?>" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Check-out</label>
                    <input type="date" name="check_out_date" value="<?= h($checkout) ?>" min="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label>Number of guests</label>
                <input type="number" name="number_of_guests" min="1" max="<?= (int)$roomType['max_occupancy'] ?>" value="1" required>
                <div class="hint">Max occupancy for this room: <?= (int)$roomType['max_occupancy'] ?></div>
            </div>

            <h3 style="font-size:16px; margin:26px 0 16px;">Guest details</h3>
            <?php if ($guestAccount): ?>
            <div class="alert alert-success" style="margin-bottom:16px;">
                Booking as <?= h($guestAccount['first_name'] . ' ' . $guestAccount['last_name']) ?> (<?= h($guestAccount['email']) ?>). This will be saved to <a href="guest_dashboard.php">My Bookings</a>.
            </div>
            <?php else: ?>
            <p style="font-size:13px; color:var(--muted); margin-bottom:16px;">
                <a href="guest_login.php?next=<?= urlencode($_SERVER['REQUEST_URI']) ?>">Sign in</a> to save this booking to your account, or continue below as a guest.
            </p>
            <?php endif; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>First name</label>
                    <input type="text" name="first_name" required value="<?= h($guestAccount['first_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Last name</label>
                    <input type="text" name="last_name" required value="<?= h($guestAccount['last_name'] ?? '') ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" required value="<?= h($guestAccount['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= h($guestAccount['email'] ?? '') ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>ID proof type</label>
                    <select name="identity_proof_type" required>
                        <option value="Aadhaar">Aadhaar</option>
                        <option value="Passport">Passport</option>
                        <option value="Driving License">Driving License</option>
                        <option value="Voter ID">Voter ID</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>ID proof number</label>
                <input type="text" name="identity_proof_number" required>
            </div>

            <?php if ($services): ?>
            <h3 style="font-size:16px; margin:26px 0 4px;">Add-on services (optional)</h3>
            <div style="margin-bottom:8px;">
                <?php foreach ($services as $s): ?>
                <div class="checkbox-row">
                    <input type="checkbox" name="services[]" value="<?= (int)$s['service_id'] ?>" id="svc<?= (int)$s['service_id'] ?>">
                    <label for="svc<?= (int)$s['service_id'] ?>"><?= h($s['service_name']) ?> <span class="svc-price"><?= h($s['service_description']) ?></span></label>
                    <span class="svc-price"><?= money($s['service_price']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top:24px;">Confirm Reservation</button>
        </form>
    </div>
</section>

<?php require 'includes/public_footer.php'; ?>
