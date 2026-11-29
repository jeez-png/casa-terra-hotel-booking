<?php
require 'config/db.php';
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('rooms.php');
}

$roomTypeId  = (int)($_POST['room_type_id'] ?? 0);
$checkin     = $_POST['check_in_date'] ?? '';
$checkout    = $_POST['check_out_date'] ?? '';
$guests      = (int)($_POST['number_of_guests'] ?? 1);
$firstName   = trim($_POST['first_name'] ?? '');
$lastName    = trim($_POST['last_name'] ?? '');
$phone       = trim($_POST['phone'] ?? '');
$email       = trim($_POST['email'] ?? '');
$gender      = $_POST['gender'] ?? '';
$idType      = $_POST['identity_proof_type'] ?? '';
$idNumber    = trim($_POST['identity_proof_number'] ?? '');
$serviceIds  = $_POST['services'] ?? [];

$backUrl = 'book.php?room_type_id=' . $roomTypeId . '&checkin=' . urlencode($checkin) . '&checkout=' . urlencode($checkout);

// Basic validation
if (!$roomTypeId || !$checkin || !$checkout || !$firstName || !$lastName || !$phone || !$gender || !$idType || !$idNumber) {
    redirect($backUrl . '&error=' . urlencode('Please fill in all required fields.'));
}
if (strtotime($checkout) <= strtotime($checkin)) {
    redirect($backUrl . '&error=' . urlencode('Check-out date must be after check-in date.'));
}
if (strtotime($checkin) < strtotime(date('Y-m-d'))) {
    redirect($backUrl . '&error=' . urlencode('Check-in date cannot be in the past.'));
}

$roomId = findAvailableRoom($pdo, $roomTypeId, $checkin, $checkout);
if (!$roomId) {
    redirect($backUrl . '&error=' . urlencode('Sorry, no rooms of this type are available for the selected dates.'));
}

$priceStmt = $pdo->prepare("SELECT room_price FROM rooms WHERE room_id = ?");
$priceStmt->execute([$roomId]);
$selectedRoom = $priceStmt->fetch();
if (!$selectedRoom) {
    redirect($backUrl . '&error=' . urlencode('The selected room could not be loaded. Please try again.'));
}
$bookedRoomPrice = (float)$selectedRoom['room_price'];

try {
    $pdo->beginTransaction();

    // 1. Guest
    $stmt = $pdo->prepare(
        "INSERT INTO guests (first_name, last_name, phone, email, gender, identity_proof_type, identity_proof_number)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$firstName, $lastName, $phone, $email ?: null, $gender, $idType, $idNumber]);
    $guestId = $pdo->lastInsertId();

    // 2. Booking
    $guestAccountId = $_SESSION['guest_account_id'] ?? null;
    $stmt = $pdo->prepare(
        "INSERT INTO bookings (booking_date, check_in_date, check_out_date, room_id, booked_room_price, number_of_guests, booking_status, guest_account_id)
         VALUES (CURDATE(), ?, ?, ?, ?, ?, 'Pending', ?)"
    );
    $stmt->execute([$checkin, $checkout, $roomId, $bookedRoomPrice, $guests, $guestAccountId]);
    $bookingId = $pdo->lastInsertId();

    // 3. Link guest to booking
    $stmt = $pdo->prepare(
        "INSERT INTO booking_guests (booking_id, guest_id, guest_role) VALUES (?, ?, 'Main Guest')"
    );
    $stmt->execute([$bookingId, $guestId]);

    // 4. Services
    if ($serviceIds) {
        $svcStmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
        $insStmt = $pdo->prepare(
            "INSERT INTO booking_services (booking_id, service_id, quantity, unit_price, service_date)
             VALUES (?, ?, 1, ?, ?)"
        );
        foreach ($serviceIds as $sid) {
            $svcStmt->execute([(int)$sid]);
            $svc = $svcStmt->fetch();
            if ($svc) {
                $insStmt->execute([$bookingId, $svc['service_id'], $svc['service_price'], $checkin]);
            }
        }
    }

    $pdo->commit();
    redirect('booking_success.php?id=' . $bookingId);

} catch (Exception $e) {
    $pdo->rollBack();
    redirect($backUrl . '&error=' . urlencode('Something went wrong while creating your booking. Please try again.'));
}
