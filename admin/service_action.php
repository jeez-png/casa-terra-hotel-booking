<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('services.php');

$action = $_POST['action'] ?? '';
$adminId = $_SESSION['admin_id'];

if ($action === 'add') {
    $name  = trim($_POST['service_name'] ?? '');
    $price = (float)($_POST['service_price'] ?? 0);
    $desc  = trim($_POST['service_description'] ?? '');

    if (!$name || $price <= 0) {
        redirect('services.php?err=' . urlencode('Please provide a valid name and price.'));
    }

    $pdo->prepare("INSERT INTO services (service_name, service_description, service_price) VALUES (?, ?, ?)")
        ->execute([$name, $desc ?: null, $price]);
    $newId = $pdo->lastInsertId();
    logActivity($pdo, $adminId, 'CREATE', 'services', $newId, "Service '$name' added");
    redirect('services.php?msg=' . urlencode('Service added.'));
}

if ($action === 'delete') {
    $id = (int)($_POST['service_id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM services WHERE service_id = ?")->execute([$id]);
        logActivity($pdo, $adminId, 'DELETE', 'services', $id, 'Service deleted');
        redirect('services.php?msg=' . urlencode('Service deleted.'));
    } catch (Exception $e) {
        redirect('services.php?err=' . urlencode('Cannot delete: this service is used in existing bookings.'));
    }
}

redirect('services.php');
