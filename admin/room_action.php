<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('rooms.php');

$action = $_POST['action'] ?? 'update';
$returnTo = $_POST['return_to'] ?? 'rooms.php';
$allowedReturnPages = ['rooms.php'];
if (!in_array($returnTo, $allowedReturnPages, true)) {
    $returnTo = 'rooms.php';
}

$validStatuses = ['Available', 'Occupied', 'Maintenance'];

if ($action === 'add') {
    $roomNumber = trim($_POST['room_number'] ?? '');
    $roomTypeId = (int)($_POST['room_type_id'] ?? 0);
    $roomPrice = (float)($_POST['room_price'] ?? 0);
    $status = $_POST['room_status'] ?? 'Available';

    if ($roomNumber === '' || strlen($roomNumber) > 10) {
        redirect($returnTo . '?err=' . urlencode('Enter a valid room number (maximum 10 characters).'));
    }

    if (!preg_match('/^[A-Za-z0-9-]+$/', $roomNumber)) {
        redirect($returnTo . '?err=' . urlencode('Room number can contain only letters, numbers, and hyphens.'));
    }

    if ($roomPrice <= 0 || $roomPrice > 99999999.99) {
        redirect($returnTo . '?err=' . urlencode('Enter a valid room price greater than 0.'));
    }

    if (!in_array($status, $validStatuses, true)) {
        redirect($returnTo . '?err=' . urlencode('Select a valid room status.'));
    }

    $typeStmt = $pdo->prepare("SELECT room_type_name FROM room_types WHERE room_type_id = ?");
    $typeStmt->execute([$roomTypeId]);
    $roomType = $typeStmt->fetch();
    if (!$roomType) {
        redirect($returnTo . '?err=' . urlencode('Select a valid room type.'));
    }

    $duplicateStmt = $pdo->prepare("SELECT room_id FROM rooms WHERE room_number = ? LIMIT 1");
    $duplicateStmt->execute([$roomNumber]);
    if ($duplicateStmt->fetch()) {
        redirect($returnTo . '?err=' . urlencode('Room ' . $roomNumber . ' already exists.'));
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type_id, room_price, room_status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$roomNumber, $roomTypeId, $roomPrice, $status]);
        $newRoomId = (int)$pdo->lastInsertId();

        logActivity(
            $pdo,
            $_SESSION['admin_id'],
            'INSERT',
            'rooms',
            $newRoomId,
            "Added room {$roomNumber} ({$roomType['room_type_name']}) at ₹" . number_format($roomPrice, 2) . " / night with status {$status}"
        );

        redirect($returnTo . '?msg=' . urlencode('Room ' . $roomNumber . ' added successfully.'));
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            redirect($returnTo . '?err=' . urlencode('That room number already exists.'));
        }
        redirect($returnTo . '?err=' . urlencode('Could not add the room. Please try again.'));
    }
}

if ($action === 'update') {
    $roomId = (int)($_POST['room_id'] ?? 0);
    $roomPrice = (float)($_POST['room_price'] ?? 0);
    $status = $_POST['room_status'] ?? '';

    if (!$roomId) {
        redirect($returnTo . '?err=' . urlencode('Invalid room.'));
    }
    if ($roomPrice <= 0 || $roomPrice > 99999999.99) {
        redirect($returnTo . '?err=' . urlencode('Enter a valid room price greater than 0.'));
    }
    if (!in_array($status, $validStatuses, true)) {
        redirect($returnTo . '?err=' . urlencode('Select a valid room status.'));
    }

    $currentStmt = $pdo->prepare("SELECT room_number, room_price, room_status FROM rooms WHERE room_id = ?");
    $currentStmt->execute([$roomId]);
    $current = $currentStmt->fetch();
    if (!$current) {
        redirect($returnTo . '?err=' . urlencode('Room not found.'));
    }

    $stmt = $pdo->prepare("UPDATE rooms SET room_price = ?, room_status = ? WHERE room_id = ?");
    $stmt->execute([$roomPrice, $status, $roomId]);

    $description = "Room {$current['room_number']} updated: price ₹" . number_format((float)$current['room_price'], 2)
        . " → ₹" . number_format($roomPrice, 2)
        . ", status {$current['room_status']} → {$status}";
    logActivity($pdo, $_SESSION['admin_id'], 'UPDATE', 'rooms', $roomId, $description);

    redirect($returnTo . '?msg=' . urlencode('Room ' . $current['room_number'] . ' updated successfully.'));
}

// Backward compatibility for any old status-only form/bookmark.
if ($action === 'status') {
    $roomId = (int)($_POST['room_id'] ?? 0);
    $status = $_POST['room_status'] ?? '';

    if ($roomId && in_array($status, $validStatuses, true)) {
        $stmt = $pdo->prepare("UPDATE rooms SET room_status = ? WHERE room_id = ?");
        $stmt->execute([$status, $roomId]);
        logActivity($pdo, $_SESSION['admin_id'], 'UPDATE', 'rooms', $roomId, "Room status set to $status");
        redirect('rooms.php?msg=' . urlencode('Room status updated.'));
    }
}

redirect($returnTo . '?err=' . urlencode('Invalid room action.'));
