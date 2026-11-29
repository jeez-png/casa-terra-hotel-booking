-- CASA TERRA | IMPORT THIS INTO YOUR CURRENT EXISTING DATABASE.
-- This is not the full phpMyAdmin dump. It replaces booking-related records.
-- A backup is required: old booking/invoice/payment records cannot be recovered
-- from this script after import. Do not import the full database dump afterward.
-- Based on the user's actual 27 Sep 2026 SQL export and its existing schema.
-- Admin accounts and guest login accounts are preserved.
-- Rooms, room rates, services and existing coupon rules are preserved;
-- only room occupancy is synchronized with the six demonstration bookings.

-- Casa Terra: REPLACE old booking records with realistic but fictional demo records.
-- All 6 bookings use only Demo Guest One, Demo Guest Two, Demo Guest Three, Demo Guest Four, Demo Guest Five and Demo Guest Six.
-- IMPORTANT: import once into the EXISTING hotel_booking1 database via phpMyAdmin.
-- This intentionally removes old bookings, invoices, payments and booking guest records.
-- Existing admin users, guest LOGIN accounts, rooms, services, coupons and their settings are preserved.
-- Previous booking-specific activity history is removed to avoid misleading links to reused IDs.
-- DEMO ONLY: emails, phone numbers and identity numbers below are fictitious.

START TRANSACTION;

DELETE FROM `booking_coupons`;
DELETE FROM `invoice_items`;
DELETE FROM `invoices`;
DELETE FROM `payments`;
DELETE FROM `booking_services`;
DELETE FROM `booking_guests`;
DELETE FROM `booking_cancellations`;
DELETE FROM `bookings`;
DELETE FROM `guests`;
DELETE FROM `admin_activity_log` WHERE `table_name` IN ('bookings', 'booking_guests', 'booking_services', 'booking_cancellations', 'payments', 'invoices', 'invoice_items', 'guests', 'booking_coupons');
UPDATE `rooms` SET `room_status` = 'Available' WHERE `room_status` = 'Occupied';

INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (1, 'Demo Guest One', '', '0000000001', 'guest1@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0001');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (2, 'Demo Guest Two', '', '0000000002', 'guest2@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0002');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (3, 'Demo Guest Three', '', '0000000003', 'guest3@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0003');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (4, 'Demo Guest Four', '', '0000000004', 'guest4@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0004');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (5, 'Demo Guest Five', '', '0000000005', 'guest5@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0005');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (6, 'Demo Guest Six', '', '0000000006', 'guest6@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0006');

INSERT IGNORE INTO `coupons` (`coupon_code`, `coupon_name`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `valid_from`, `valid_until`, `is_active`) VALUES
 ('WELCOME10', 'Welcome Offer', 'Percentage', 10.00, 2000.00, 1000.00, NULL, NULL, 1),
 ('CASA500', 'Casa Terra 500 Off', 'Fixed', 500.00, 5000.00, NULL, NULL, NULL, 1),
 ('STAY15', 'Long Stay Saver', 'Percentage', 15.00, 10000.00, 2000.00, NULL, NULL, 1);

INSERT INTO `bookings` (`booking_id`, `booking_date`, `check_in_date`, `check_out_date`, `room_id`, `booked_room_price`, `number_of_guests`, `guest_account_id`, `booking_status`, `created_at`, `actual_check_in`, `actual_check_out`) VALUES (1, '2026-09-17', '2026-09-19', '2026-09-21', 1, 2000.00, 2, NULL, 'Checked-Out', '2026-09-17 10:25:00', '2026-09-19 14:10:00', '2026-09-21 10:15:00');
INSERT INTO `booking_guests` (`booking_guest_id`, `booking_id`, `guest_id`, `guest_role`) VALUES (1, 1, 1, 'Main Guest');
INSERT INTO `booking_services` (`booking_services_id`, `booking_id`, `service_id`, `quantity`, `unit_price`, `service_date`) VALUES (1, 1, 1, 2, 150.00, '2026-09-19');
INSERT INTO `invoices` (`invoice_id`, `booking_id`, `invoice_date`, `subtotal`, `tax_amount`, `discount_amount`, `grand_total`, `advance_paid`, `balance_due`, `payment_status`) VALUES (1, 1, '2026-09-17 10:25:30', 4300.00, 0.00, 0.00, 4300.00, 4300.00, 0.00, 'Paid');
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (1, 1, 'Room', 'Standard Room (101)', 2, 2000.00, 4000.00);
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (2, 1, 'Service', 'Laundry', 2, 150.00, 300.00);
INSERT INTO `payments` (`payment_id`, `booking_id`, `payment_date`, `amount`, `payment_method`, `payment_type`, `payment_status`) VALUES (1, 1, '2026-09-17 10:25:50', 4300.00, 'Card', 'Full', 'Successful');

INSERT INTO `bookings` (`booking_id`, `booking_date`, `check_in_date`, `check_out_date`, `room_id`, `booked_room_price`, `number_of_guests`, `guest_account_id`, `booking_status`, `created_at`, `actual_check_in`, `actual_check_out`) VALUES (2, '2026-09-18', '2026-09-20', '2026-09-22', 4, 3000.00, 3, NULL, 'Checked-Out', '2026-09-18 13:40:00', '2026-09-20 14:10:00', '2026-09-22 10:15:00');
INSERT INTO `booking_guests` (`booking_guest_id`, `booking_id`, `guest_id`, `guest_role`) VALUES (2, 2, 2, 'Main Guest');
INSERT INTO `booking_services` (`booking_services_id`, `booking_id`, `service_id`, `quantity`, `unit_price`, `service_date`) VALUES (2, 2, 4, 1, 800.00, '2026-09-20');
INSERT INTO `booking_coupons` (`booking_coupon_id`, `booking_id`, `coupon_id`, `discount_amount`, `applied_at`) SELECT 1, 2, `coupon_id`, 500.00, '2026-09-18 13:40:00' FROM `coupons` WHERE `coupon_code` = 'CASA500' LIMIT 1;
INSERT INTO `invoices` (`invoice_id`, `booking_id`, `invoice_date`, `subtotal`, `tax_amount`, `discount_amount`, `grand_total`, `advance_paid`, `balance_due`, `payment_status`) VALUES (2, 2, '2026-09-18 13:40:30', 6800.00, 0.00, 500.00, 6300.00, 6300.00, 0.00, 'Paid');
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (3, 2, 'Room', 'Deluxe Room (201)', 2, 3000.00, 6000.00);
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (4, 2, 'Service', 'Airport Pickup', 1, 800.00, 800.00);
INSERT INTO `payments` (`payment_id`, `booking_id`, `payment_date`, `amount`, `payment_method`, `payment_type`, `payment_status`) VALUES (2, 2, '2026-09-18 13:40:50', 6300.00, 'Cash', 'Full', 'Successful');

INSERT INTO `bookings` (`booking_id`, `booking_date`, `check_in_date`, `check_out_date`, `room_id`, `booked_room_price`, `number_of_guests`, `guest_account_id`, `booking_status`, `created_at`, `actual_check_in`, `actual_check_out`) VALUES (3, '2026-09-21', '2026-09-23', '2026-09-25', 7, 5000.00, 2, NULL, 'Checked-Out', '2026-09-21 09:15:00', '2026-09-23 14:10:00', '2026-09-25 10:15:00');
INSERT INTO `booking_guests` (`booking_guest_id`, `booking_id`, `guest_id`, `guest_role`) VALUES (3, 3, 3, 'Main Guest');
INSERT INTO `booking_services` (`booking_services_id`, `booking_id`, `service_id`, `quantity`, `unit_price`, `service_date`) VALUES (3, 3, 5, 1, 1000.00, '2026-09-23');
INSERT INTO `booking_coupons` (`booking_coupon_id`, `booking_id`, `coupon_id`, `discount_amount`, `applied_at`) SELECT 2, 3, `coupon_id`, 1000.00, '2026-09-21 09:15:00' FROM `coupons` WHERE `coupon_code` = 'WELCOME10' LIMIT 1;
INSERT INTO `invoices` (`invoice_id`, `booking_id`, `invoice_date`, `subtotal`, `tax_amount`, `discount_amount`, `grand_total`, `advance_paid`, `balance_due`, `payment_status`) VALUES (3, 3, '2026-09-21 09:15:30', 11000.00, 0.00, 1000.00, 10000.00, 10000.00, 0.00, 'Paid');
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (5, 3, 'Room', 'Suite Room (301)', 2, 5000.00, 10000.00);
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (6, 3, 'Service', 'Spa Service', 1, 1000.00, 1000.00);
INSERT INTO `payments` (`payment_id`, `booking_id`, `payment_date`, `amount`, `payment_method`, `payment_type`, `payment_status`) VALUES (3, 3, '2026-09-21 09:15:50', 10000.00, 'UPI', 'Full', 'Successful');

INSERT INTO `bookings` (`booking_id`, `booking_date`, `check_in_date`, `check_out_date`, `room_id`, `booked_room_price`, `number_of_guests`, `guest_account_id`, `booking_status`, `created_at`, `actual_check_in`, `actual_check_out`) VALUES (4, '2026-09-24', '2026-09-26', '2026-09-29', 2, 2000.00, 2, NULL, 'Checked-In', '2026-09-24 17:00:00', '2026-09-26 14:10:00', NULL);
INSERT INTO `booking_guests` (`booking_guest_id`, `booking_id`, `guest_id`, `guest_role`) VALUES (4, 4, 4, 'Main Guest');
INSERT INTO `booking_services` (`booking_services_id`, `booking_id`, `service_id`, `quantity`, `unit_price`, `service_date`) VALUES (4, 4, 2, 2, 200.00, '2026-09-26');
INSERT INTO `invoices` (`invoice_id`, `booking_id`, `invoice_date`, `subtotal`, `tax_amount`, `discount_amount`, `grand_total`, `advance_paid`, `balance_due`, `payment_status`) VALUES (4, 4, '2026-09-24 17:00:30', 6400.00, 0.00, 0.00, 6400.00, 6400.00, 0.00, 'Paid');
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (7, 4, 'Room', 'Standard Room (102)', 3, 2000.00, 6000.00);
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (8, 4, 'Service', 'Room Service', 2, 200.00, 400.00);
INSERT INTO `payments` (`payment_id`, `booking_id`, `payment_date`, `amount`, `payment_method`, `payment_type`, `payment_status`) VALUES (4, 4, '2026-09-24 17:00:50', 6400.00, 'Card', 'Full', 'Successful');

INSERT INTO `bookings` (`booking_id`, `booking_date`, `check_in_date`, `check_out_date`, `room_id`, `booked_room_price`, `number_of_guests`, `guest_account_id`, `booking_status`, `created_at`, `actual_check_in`, `actual_check_out`) VALUES (5, '2026-09-25', '2026-09-27', '2026-09-30', 5, 3000.00, 3, NULL, 'Checked-In', '2026-09-25 12:30:00', '2026-09-27 14:10:00', NULL);
INSERT INTO `booking_guests` (`booking_guest_id`, `booking_id`, `guest_id`, `guest_role`) VALUES (5, 5, 5, 'Main Guest');
INSERT INTO `booking_services` (`booking_services_id`, `booking_id`, `service_id`, `quantity`, `unit_price`, `service_date`) VALUES (5, 5, 3, 1, 500.00, '2026-09-27');
INSERT INTO `invoices` (`invoice_id`, `booking_id`, `invoice_date`, `subtotal`, `tax_amount`, `discount_amount`, `grand_total`, `advance_paid`, `balance_due`, `payment_status`) VALUES (5, 5, '2026-09-25 12:30:30', 9500.00, 0.00, 0.00, 9500.00, 1900.00, 7600.00, 'Partial');
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (9, 5, 'Room', 'Deluxe Room (202)', 3, 3000.00, 9000.00);
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (10, 5, 'Service', 'Extra Bed', 1, 500.00, 500.00);
INSERT INTO `payments` (`payment_id`, `booking_id`, `payment_date`, `amount`, `payment_method`, `payment_type`, `payment_status`) VALUES (5, 5, '2026-09-25 12:30:50', 1900.00, 'Cash', 'Advance', 'Successful');

INSERT INTO `bookings` (`booking_id`, `booking_date`, `check_in_date`, `check_out_date`, `room_id`, `booked_room_price`, `number_of_guests`, `guest_account_id`, `booking_status`, `created_at`, `actual_check_in`, `actual_check_out`) VALUES (6, '2026-09-26', '2026-09-28', '2026-10-01', 8, 5000.00, 2, NULL, 'Checked-In', '2026-09-26 15:20:00', '2026-09-28 14:10:00', NULL);
INSERT INTO `booking_guests` (`booking_guest_id`, `booking_id`, `guest_id`, `guest_role`) VALUES (6, 6, 6, 'Main Guest');
INSERT INTO `booking_services` (`booking_services_id`, `booking_id`, `service_id`, `quantity`, `unit_price`, `service_date`) VALUES (6, 6, 4, 1, 800.00, '2026-09-28');
INSERT INTO `booking_coupons` (`booking_coupon_id`, `booking_id`, `coupon_id`, `discount_amount`, `applied_at`) SELECT 3, 6, `coupon_id`, 2000.00, '2026-09-26 15:20:00' FROM `coupons` WHERE `coupon_code` = 'STAY15' LIMIT 1;
INSERT INTO `invoices` (`invoice_id`, `booking_id`, `invoice_date`, `subtotal`, `tax_amount`, `discount_amount`, `grand_total`, `advance_paid`, `balance_due`, `payment_status`) VALUES (6, 6, '2026-09-26 15:20:30', 15800.00, 0.00, 2000.00, 13800.00, 13800.00, 0.00, 'Paid');
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (11, 6, 'Room', 'Suite Room (302)', 3, 5000.00, 15000.00);
INSERT INTO `invoice_items` (`invoice_item_id`, `invoice_id`, `item_type`, `description`, `quantity`, `unit_price`, `amount`) VALUES (12, 6, 'Service', 'Airport Pickup', 1, 800.00, 800.00);
INSERT INTO `payments` (`payment_id`, `booking_id`, `payment_date`, `amount`, `payment_method`, `payment_type`, `payment_status`) VALUES (6, 6, '2026-09-26 15:20:50', 13800.00, 'UPI', 'Full', 'Successful');

UPDATE `rooms` SET `room_status` = 'Occupied' WHERE `room_id` = 2 AND `room_status` <> 'Maintenance';
UPDATE `rooms` SET `room_status` = 'Occupied' WHERE `room_id` = 5 AND `room_status` <> 'Maintenance';
UPDATE `rooms` SET `room_status` = 'Occupied' WHERE `room_id` = 8 AND `room_status` <> 'Maintenance';
COMMIT;

-- Keep demo IDs and all future records in a clean sequence.
-- DELETE does not reset AUTO_INCREMENT in MySQL/MariaDB, so reset counters explicitly.
ALTER TABLE `bookings` AUTO_INCREMENT = 7;
ALTER TABLE `guests` AUTO_INCREMENT = 7;
ALTER TABLE `booking_guests` AUTO_INCREMENT = 7;
ALTER TABLE `booking_services` AUTO_INCREMENT = 7;
ALTER TABLE `booking_coupons` AUTO_INCREMENT = 4;
ALTER TABLE `invoices` AUTO_INCREMENT = 7;
ALTER TABLE `invoice_items` AUTO_INCREMENT = 13;
ALTER TABLE `payments` AUTO_INCREMENT = 7;
ALTER TABLE `booking_cancellations` AUTO_INCREMENT = 1;


-- Verification: this should return EXACTLY 6 rows, one per named customer.
SELECT b.booking_id, CONCAT(g.first_name, ' ', g.last_name) AS customer,
       b.booking_status, i.payment_status, i.grand_total, i.advance_paid, i.balance_due
FROM bookings b
JOIN booking_guests bg ON bg.booking_id=b.booking_id AND bg.guest_role='Main Guest'
JOIN guests g ON g.guest_id=bg.guest_id
LEFT JOIN invoices i ON i.booking_id=b.booking_id
ORDER BY b.booking_id;
SELECT COUNT(*) AS expected_six_bookings FROM bookings;


