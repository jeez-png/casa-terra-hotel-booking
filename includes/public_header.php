<?php
// Expects $pageTitle to optionally be set before include
$pageTitle = $pageTitle ?? 'Casa Terra';
$guestAccount = isset($pdo) ? currentGuestAccount($pdo) : null;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a href="index.php" class="brand">Casa <span>Terra</span></a>
        <nav class="nav-links">
            <a href="index.php">Home</a>
            <a href="rooms.php">Rooms</a>
            <a href="book.php">Book Now</a>
            <?php if ($guestAccount): ?>
                <a href="guest_dashboard.php">My Bookings</a>
                <a href="guest_logout.php">Sign Out</a>
            <?php else: ?>
                <a href="guest_login.php">Sign In</a>
            <?php endif; ?>
            <a href="admin/login.php" class="btn-mini">Admin</a>
        </nav>
    </div>
</header>
