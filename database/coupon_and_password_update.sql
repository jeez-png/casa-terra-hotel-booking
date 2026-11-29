-- Casa Terra update: coupon support
-- Forgot-password itself uses a short-lived PHP session verification code,
-- so no password-reset database table is required.
--
-- You normally DO NOT need to run this manually because config/db.php now
-- creates these coupon tables automatically when the website loads.

CREATE TABLE IF NOT EXISTS `coupons` (
  `coupon_id` int(11) NOT NULL AUTO_INCREMENT,
  `coupon_code` varchar(30) NOT NULL,
  `coupon_name` varchar(100) NOT NULL,
  `discount_type` varchar(20) NOT NULL DEFAULT 'Percentage',
  `discount_value` decimal(10,2) NOT NULL,
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `valid_from` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`coupon_id`),
  UNIQUE KEY `coupon_code` (`coupon_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `booking_coupons` (
  `booking_coupon_id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `coupon_id` int(11) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `applied_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`booking_coupon_id`),
  UNIQUE KEY `booking_id` (`booking_id`),
  KEY `coupon_id` (`coupon_id`),
  CONSTRAINT `booking_coupons_ibfk_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `booking_coupons_ibfk_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`coupon_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `coupons`
(`coupon_code`, `coupon_name`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `valid_from`, `valid_until`, `is_active`) VALUES
('WELCOME10', 'Welcome Offer', 'Percentage', 10.00, 2000.00, 1000.00, NULL, NULL, 1),
('CASA500', 'Casa Terra ₹500 Off', 'Fixed', 500.00, 5000.00, NULL, NULL, NULL, 1),
('STAY15', 'Long Stay Saver', 'Percentage', 15.00, 10000.00, 2000.00, NULL, NULL, 1);
