<?php
/**
 * Database connection.
 * Default values match a fresh XAMPP/WAMP install.
 * Change these if your local MySQL user/password differ.
 */
$DB_HOST = '127.0.0.1';
$DB_NAME = 'hotel_booking1';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    /*
     * Small automatic migration for per-room pricing.
     * This lets the updated project work with an already-imported database,
     * so you do not need to delete/re-import your current data.
     */
    $roomPriceColumn = $pdo->query("SHOW COLUMNS FROM rooms LIKE 'room_price'")->fetch();
    if (!$roomPriceColumn) {
        $pdo->exec("ALTER TABLE rooms ADD COLUMN room_price DECIMAL(10,2) NULL AFTER room_type_id");
        $pdo->exec(
            "UPDATE rooms r
             JOIN room_types rt ON rt.room_type_id = r.room_type_id
             SET r.room_price = rt.room_price
             WHERE r.room_price IS NULL"
        );
        $pdo->exec("ALTER TABLE rooms MODIFY room_price DECIMAL(10,2) NOT NULL");
    }

    $bookingPriceColumn = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'booked_room_price'")->fetch();
    if (!$bookingPriceColumn) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN booked_room_price DECIMAL(10,2) NULL AFTER room_id");
        $pdo->exec(
            "UPDATE bookings b
             JOIN rooms r ON r.room_id = b.room_id
             SET b.booked_room_price = r.room_price
             WHERE b.booked_room_price IS NULL"
        );
    }


    /*
     * Coupon support. These tables are created automatically so the updated
     * project also works with an existing hotel_booking1 database.
     */
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS coupons (
            coupon_id INT(11) NOT NULL AUTO_INCREMENT,
            coupon_code VARCHAR(30) NOT NULL,
            coupon_name VARCHAR(100) NOT NULL,
            discount_type VARCHAR(20) NOT NULL DEFAULT 'Percentage',
            discount_value DECIMAL(10,2) NOT NULL,
            min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            max_discount DECIMAL(10,2) DEFAULT NULL,
            valid_from DATE DEFAULT NULL,
            valid_until DATE DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (coupon_id),
            UNIQUE KEY coupon_code (coupon_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS booking_coupons (
            booking_coupon_id INT(11) NOT NULL AUTO_INCREMENT,
            booking_id INT(11) NOT NULL,
            coupon_id INT(11) NOT NULL,
            discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (booking_coupon_id),
            UNIQUE KEY booking_id (booking_id),
            KEY coupon_id (coupon_id),
            CONSTRAINT booking_coupons_ibfk_booking FOREIGN KEY (booking_id) REFERENCES bookings (booking_id) ON DELETE CASCADE,
            CONSTRAINT booking_coupons_ibfk_coupon FOREIGN KEY (coupon_id) REFERENCES coupons (coupon_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );

    $couponSeed = $pdo->prepare(
        "INSERT IGNORE INTO coupons
         (coupon_code, coupon_name, discount_type, discount_value, min_order_amount, max_discount, valid_from, valid_until, is_active)
         VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, 1)"
    );
    $couponSeed->execute(['WELCOME10', 'Welcome Offer', 'Percentage', 10, 2000, 1000]);
    $couponSeed->execute(['CASA500', 'Casa Terra ₹500 Off', 'Fixed', 500, 5000, null]);
    $couponSeed->execute(['STAY15', 'Long Stay Saver', 'Percentage', 15, 10000, 2000]);
} catch (PDOException $e) {
    die('<h2 style="font-family:sans-serif;color:#a33;padding:40px">Database connection/setup failed.<br>'
        . 'Make sure MySQL is running and the <code>hotel_booking1</code> database has been imported.<br><br>'
        . 'Error: ' . htmlspecialchars($e->getMessage()) . '</h2>');
}
