-- CASA TERRA | FRESH INSTALL ONLY (empty database).
-- Made from the actual user-supplied phpMyAdmin export dated 27 Sep 2026.
-- WARNING: do not import this full dump into your existing populated database.
-- If the website is already installed, use 01_IMPORT_INTO_EXISTING_hotel_booking1.sql.
-- Six fictional bookings; existing admin/guest account rows, room prices, services,
-- coupon rules and non-booking activity are preserved from the supplied export.

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 27, 2026 at 07:47 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hotel_booking1`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `is_super_admin` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity_log`
--

CREATE TABLE `admin_activity_log` (
  `log_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `table_name` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `action_description` varchar(255) DEFAULT NULL,
  `action_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_activity_log`
--


-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `check_in_date` date NOT NULL,
  `check_out_date` date NOT NULL,
  `room_id` int(11) NOT NULL,
  `booked_room_price` decimal(10,2) DEFAULT NULL,
  `number_of_guests` int(11) NOT NULL,
  `guest_account_id` int(11) DEFAULT NULL,
  `booking_status` varchar(20) DEFAULT 'Pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `actual_check_in` datetime DEFAULT NULL,
  `actual_check_out` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--


-- --------------------------------------------------------

--
-- Table structure for table `booking_cancellations`
--

CREATE TABLE `booking_cancellations` (
  `cancellation_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `cancelled_by` int(11) DEFAULT NULL,
  `cancellation_date` datetime DEFAULT current_timestamp(),
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `refund_amount` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_cancellations`
--


-- --------------------------------------------------------

--
-- Table structure for table `booking_coupons`
--

CREATE TABLE `booking_coupons` (
  `booking_coupon_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `coupon_id` int(11) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `applied_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `booking_guests`
--

CREATE TABLE `booking_guests` (
  `booking_guest_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `guest_role` varchar(20) DEFAULT 'Guest'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_guests`
--


-- --------------------------------------------------------

--
-- Table structure for table `booking_services`
--

CREATE TABLE `booking_services` (
  `booking_services_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `service_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_services`
--


-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `coupon_id` int(11) NOT NULL,
  `coupon_code` varchar(30) NOT NULL,
  `coupon_name` varchar(100) NOT NULL,
  `discount_type` varchar(20) NOT NULL DEFAULT 'Percentage',
  `discount_value` decimal(10,2) NOT NULL,
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `valid_from` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`coupon_id`, `coupon_code`, `coupon_name`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `valid_from`, `valid_until`, `is_active`, `created_at`) VALUES
(1, 'WELCOME10', 'Welcome Offer', 'Percentage', 10.00, 2000.00, 1000.00, NULL, NULL, 1, '2026-09-25 11:35:52'),
(2, 'CASA500', 'Casa Terra â‚¹500 Off', 'Fixed', 500.00, 5000.00, NULL, NULL, NULL, 1, '2026-09-25 11:35:52'),
(3, 'STAY15', 'Long Stay Saver', 'Percentage', 15.00, 10000.00, 2000.00, NULL, NULL, 1, '2026-09-25 11:35:52');

-- --------------------------------------------------------

--
-- Table structure for table `guests`
--

CREATE TABLE `guests` (
  `guest_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `gender` varchar(10) NOT NULL,
  `identity_proof_type` varchar(30) NOT NULL,
  `identity_proof_number` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `guests`
--


-- --------------------------------------------------------

--
-- Table structure for table `guest_accounts`
--

CREATE TABLE `guest_accounts` (
  `guest_account_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `guest_accounts`
--

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `invoice_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `invoice_date` datetime DEFAULT current_timestamp(),
  `subtotal` decimal(10,2) NOT NULL,
  `tax_amount` decimal(10,2) DEFAULT 0.00,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `grand_total` decimal(10,2) NOT NULL,
  `advance_paid` decimal(10,2) DEFAULT 0.00,
  `balance_due` decimal(10,2) NOT NULL,
  `payment_status` varchar(20) DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--


-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `invoice_item_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `item_type` varchar(30) NOT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoice_items`
--


-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `payment_date` datetime DEFAULT current_timestamp(),
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(20) NOT NULL,
  `payment_type` varchar(20) NOT NULL,
  `payment_status` varchar(20) DEFAULT 'Successful'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--


-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `room_id` int(11) NOT NULL,
  `room_number` varchar(10) NOT NULL,
  `room_type_id` int(11) NOT NULL,
  `room_price` decimal(10,2) NOT NULL,
  `room_status` varchar(20) DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`room_id`, `room_number`, `room_type_id`, `room_price`, `room_status`) VALUES
(1, '101', 1, 2000.00, 'Available'),
(2, '102', 1, 2000.00, 'Occupied'),
(3, '103', 1, 2000.00, 'Available'),
(4, '201', 2, 3000.00, 'Available'),
(5, '202', 2, 3000.00, 'Occupied'),
(6, '203', 2, 3000.00, 'Available'),
(7, '301', 3, 5000.00, 'Available'),
(8, '302', 3, 5000.00, 'Occupied'),
(9, '110', 3, 5000.00, 'Available');

-- --------------------------------------------------------

--
-- Table structure for table `room_types`
--

CREATE TABLE `room_types` (
  `room_type_id` int(11) NOT NULL,
  `room_type_name` varchar(50) NOT NULL,
  `max_occupancy` int(11) NOT NULL,
  `room_price` decimal(10,2) NOT NULL,
  `breakfast_included` tinyint(1) DEFAULT 0,
  `lunch_included` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `room_types`
--

INSERT INTO `room_types` (`room_type_id`, `room_type_name`, `max_occupancy`, `room_price`, `breakfast_included`, `lunch_included`) VALUES
(1, 'Standard', 2, 2000.00, 0, 0),
(2, 'Deluxe', 3, 3000.00, 0, 0),
(3, 'Suite', 2, 5000.00, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `service_id` int(11) NOT NULL,
  `service_name` varchar(100) NOT NULL,
  `service_description` varchar(255) DEFAULT NULL,
  `service_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`service_id`, `service_name`, `service_description`, `service_price`) VALUES
(1, 'Laundry', 'Clothes washing and ironing', 150.00),
(2, 'Room Service', 'Food and beverages delivered to room', 200.00),
(3, 'Extra Bed', 'Additional bed in room', 500.00),
(4, 'Airport Pickup', 'Airport to hotel transportation', 800.00),
(5, 'Spa Service', 'Hotel spa service', 1000.00);

--

-- --------------------------------------------------------
-- Exactly six fictional demo bookings. The previous booking records are excluded.
-- Related invoices/payments are consistent, and coupons are linked by code.
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (1, 'Demo Guest One', '', '0000000001', 'guest1@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0001');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (2, 'Demo Guest Two', '', '0000000002', 'guest2@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0002');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (3, 'Demo Guest Three', '', '0000000003', 'guest3@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0003');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (4, 'Demo Guest Four', '', '0000000004', 'guest4@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0004');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (5, 'Demo Guest Five', '', '0000000005', 'guest5@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0005');
INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `phone`, `email`, `gender`, `identity_proof_type`, `identity_proof_number`) VALUES (6, 'Demo Guest Six', '', '0000000006', 'guest6@example.com', 'Male', 'Aadhaar', 'DEMO-NOT-REAL-0006');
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

-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `bookings_ibfk_guest_account` (`guest_account_id`);

--
-- Indexes for table `booking_cancellations`
--
ALTER TABLE `booking_cancellations`
  ADD PRIMARY KEY (`cancellation_id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `cancelled_by` (`cancelled_by`);

--
-- Indexes for table `booking_coupons`
--
ALTER TABLE `booking_coupons`
  ADD PRIMARY KEY (`booking_coupon_id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `coupon_id` (`coupon_id`);

--
-- Indexes for table `booking_guests`
--
ALTER TABLE `booking_guests`
  ADD PRIMARY KEY (`booking_guest_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `guest_id` (`guest_id`);

--
-- Indexes for table `booking_services`
--
ALTER TABLE `booking_services`
  ADD PRIMARY KEY (`booking_services_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`coupon_id`),
  ADD UNIQUE KEY `coupon_code` (`coupon_code`);

--
-- Indexes for table `guests`
--
ALTER TABLE `guests`
  ADD PRIMARY KEY (`guest_id`);

--
-- Indexes for table `guest_accounts`
--
ALTER TABLE `guest_accounts`
  ADD PRIMARY KEY (`guest_account_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`invoice_id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`invoice_item_id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`room_id`),
  ADD UNIQUE KEY `room_number` (`room_number`),
  ADD KEY `room_type_id` (`room_type_id`);

--
-- Indexes for table `room_types`
--
ALTER TABLE `room_types`
  ADD PRIMARY KEY (`room_type_id`),
  ADD UNIQUE KEY `room_type_name` (`room_type_name`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `booking_cancellations`
--
ALTER TABLE `booking_cancellations`
  MODIFY `cancellation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `booking_coupons`
--
ALTER TABLE `booking_coupons`
  MODIFY `booking_coupon_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `booking_guests`
--
ALTER TABLE `booking_guests`
  MODIFY `booking_guest_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `booking_services`
--
ALTER TABLE `booking_services`
  MODIFY `booking_services_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `coupon_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=682;

--
-- AUTO_INCREMENT for table `guests`
--
ALTER TABLE `guests`
  MODIFY `guest_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `guest_accounts`
--
ALTER TABLE `guest_accounts`
  MODIFY `guest_account_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `invoice_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `invoice_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `room_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `room_types`
--
ALTER TABLE `room_types`
  MODIFY `room_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `service_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  ADD CONSTRAINT `admin_activity_log_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  ADD CONSTRAINT `bookings_ibfk_guest_account` FOREIGN KEY (`guest_account_id`) REFERENCES `guest_accounts` (`guest_account_id`);

--
-- Constraints for table `booking_cancellations`
--
ALTER TABLE `booking_cancellations`
  ADD CONSTRAINT `booking_cancellations_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`),
  ADD CONSTRAINT `booking_cancellations_ibfk_2` FOREIGN KEY (`cancelled_by`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `booking_coupons`
--
ALTER TABLE `booking_coupons`
  ADD CONSTRAINT `booking_coupons_ibfk_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_coupons_ibfk_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`coupon_id`);

--
-- Constraints for table `booking_guests`
--
ALTER TABLE `booking_guests`
  ADD CONSTRAINT `booking_guests_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`),
  ADD CONSTRAINT `booking_guests_ibfk_2` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`);

--
-- Constraints for table `booking_services`
--
ALTER TABLE `booking_services`
  ADD CONSTRAINT `booking_services_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`),
  ADD CONSTRAINT `booking_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`);

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`);

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`);

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `rooms_ibfk_1` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`room_type_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


