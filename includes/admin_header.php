<?php
// Expects $pageTitle and $activeNav to be set, and requireAdmin() already called
$activeNav = $activeNav ?? '';
$navItems = [
    'dashboard'     => ['dashboard.php', 'Dashboard'],
    'bookings'      => ['bookings.php', 'Bookings'],
    'rooms'         => ['rooms.php', 'Rooms'],
    'guests'        => ['guests.php', 'Guests'],
    'services'      => ['services.php', 'Services'],
    'coupons'       => ['coupons.php', 'Coupons'],
    'invoices'      => ['invoices.php', 'Invoices'],
    'activity'      => ['activity_log.php', 'Activity Log'],
];
if (isSuperAdmin($pdo)) {
    $navItems['admins'] = ['admins.php', 'Admin Accounts'];
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle ?? 'Admin — Casa Terra') ?></title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-wrap">
    <aside class="sidebar">
        <div class="brand">Casa <span>Terra</span></div>
        <div class="admin-tag">Signed in as <?= h($_SESSION['admin_name'] ?? '') ?></div>
        <nav>
            <?php foreach ($navItems as $key => [$href, $label]): ?>
                <a href="<?= $href ?>" class="<?= $activeNav === $key ? 'active' : '' ?>"><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="logout"><a href="logout.php">Sign out</a></div>
    </aside>
    <div class="main">
