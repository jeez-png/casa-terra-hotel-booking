-- Run this once on your EXISTING hotel_booking1 database to add guest login
-- support, without needing to re-import the whole schema.
--
-- How to run it (XAMPP):
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Select the hotel_booking1 database
--   3. Go to the "SQL" tab
--   4. Paste everything below and click "Go"
--
-- What it does:
--   - Creates a new guest_accounts table (email + password login)
--   - Adds a nullable guest_account_id column to bookings, so a booking can
--     optionally be linked to a logged-in guest's account. Existing bookings
--     are left as NULL (i.e. they stay "guest checkout" bookings), so nothing
--     you already have is affected.

CREATE TABLE `guest_accounts` (
  `guest_account_id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`guest_account_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `bookings`
  ADD `guest_account_id` int(11) DEFAULT NULL AFTER `number_of_guests`;

ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_guest_account` FOREIGN KEY (`guest_account_id`) REFERENCES `guest_accounts` (`guest_account_id`);
