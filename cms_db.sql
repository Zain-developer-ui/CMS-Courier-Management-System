-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 06, 2026 at 09:14 AM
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
-- Database: `cms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `user_role` tinyint(4) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `couriers`
--

CREATE TABLE `couriers` (
  `id` int(11) NOT NULL,
  `tracking_no` varchar(20) NOT NULL,
  `sender_name` varchar(100) NOT NULL,
  `sender_phone` varchar(20) NOT NULL,
  `sender_address` text NOT NULL,
  `receiver_name` varchar(100) NOT NULL,
  `receiver_phone` varchar(20) NOT NULL,
  `receiver_address` text NOT NULL,
  `weight` decimal(5,2) NOT NULL,
  `service_type` enum('standard','express','overnight') NOT NULL DEFAULT 'standard',
  `status` enum('pending','picked_up','in_transit','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `assigned_agent` int(11) DEFAULT NULL,
  `parcel_type` varchar(50) DEFAULT 'general',
  `dimensions` varchar(100) DEFAULT NULL,
  `declared_value` decimal(10,2) DEFAULT 0.00,
  `payment_method` enum('cash','online','cod') DEFAULT 'cash',
  `booking_verified` tinyint(1) DEFAULT 0,
  `verified_by` int(11) DEFAULT NULL,
  `booking_verified_at` datetime DEFAULT NULL,
  `sender_cnic` varchar(15) DEFAULT NULL,
  `sender_email` varchar(100) DEFAULT NULL,
  `sender_cnic_img` varchar(255) DEFAULT NULL,
  `sender_bill_img` varchar(255) DEFAULT NULL,
  `receiver_cnic` varchar(15) DEFAULT NULL,
  `receiver_email` varchar(100) DEFAULT NULL,
  `receiver_cnic_img` varchar(255) DEFAULT NULL,
  `receiver_bill_img` varchar(255) DEFAULT NULL,
  `sender_city` varchar(100) DEFAULT NULL,
  `receiver_city` varchar(100) DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `delivery_proof` varchar(255) DEFAULT NULL,
  `otp_verified` tinyint(1) DEFAULT 0,
  `assigned_staff` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `couriers`
--

INSERT INTO `couriers` (`id`, `tracking_no`, `sender_name`, `sender_phone`, `sender_address`, `receiver_name`, `receiver_phone`, `receiver_address`, `weight`, `service_type`, `status`, `amount`, `notes`, `user_id`, `created_at`, `updated_at`, `assigned_agent`, `parcel_type`, `dimensions`, `declared_value`, `payment_method`, `booking_verified`, `verified_by`, `booking_verified_at`, `sender_cnic`, `sender_email`, `sender_cnic_img`, `sender_bill_img`, `receiver_cnic`, `receiver_email`, `receiver_cnic_img`, `receiver_bill_img`, `sender_city`, `receiver_city`, `rejection_reason`, `delivery_proof`, `otp_verified`, `assigned_staff`) VALUES
(27, 'FST-BADE-E4CB', 'Zain Ansari Develoepr', '03222126776', 'Street 4, Orangi Sector 11, Mominabad Town, Orangi District, Karachi Division, 75840, Pakistan\r\nurdu chock', 'Zain Ansari Develoepr', '03222126776', 'Street 4, Orangi Sector 11, Mominabad Town, Orangi District, Karachi Division, 75840, Pakistan\r\nurdu chock', 223.00, 'overnight', 'delivered', 11650.00, 'hello', 3, '2026-04-06 06:49:57', '2026-04-06 06:54:43', NULL, '0', 'sda', 0.00, '', 1, 3, '2026-04-06 11:49:57', '23423-4234234-2', 'gamerzain131@gmail.com', 'scnic_1775458183_292.jpg', 'sbill_1775458183_942.jpg', '23423-4234234-2', 'gamerzain131@gmail.com', 'rcnic_1775458183_947.jpg', 'rbill_1775458183_434.jpg', 'Sukkur', 'Abbottabad', NULL, NULL, 1, NULL),
(29, 'FST-442E-D8CE', 'Zain Ansari Develoepr', '03222126776', 'Street 4, Orangi Sector 11, Mominabad Town, Orangi District, Karachi Division, 75840, Pakistan\r\nurdu chock', 'Zain Ansari Develoepr', '03222126776', 'Street 4, Orangi Sector 11, Mominabad Town, Orangi District, Karachi Division, 75840, Pakistan\r\nurdu chock', 223.00, '', 'pending', 11650.00, '0', 4, '2026-04-06 06:58:45', '2026-04-06 07:10:15', 2, 'electronics', '0', 1000.00, 'cash', 1, 1, '2026-04-06 12:01:24', '23423-4234234-2', 'gamerzain131@gmail.com', 'scnic_1775458712_403.jpg', 'sbill_1775458712_892.jpg', '23423-4234234-2', 'zainansari4370@gmail.com', 'rcnic_1775458712_392.jpg', 'rbill_1775458712_327.jpg', 'Lahore', 'Islamabad', NULL, NULL, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `courier_otps`
--

CREATE TABLE `courier_otps` (
  `id` int(11) NOT NULL,
  `phone` varchar(100) NOT NULL,
  `otp` varchar(6) NOT NULL,
  `tracking_no` varchar(30) NOT NULL,
  `expires_at` datetime NOT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courier_otps`
--

INSERT INTO `courier_otps` (`id`, `phone`, `otp`, `tracking_no`, `expires_at`, `verified`, `created_at`) VALUES
(43, 'gamerzain131@gmail.com', '022549', 'FST-442E-D8CE', '2026-04-06 12:08:32', 1, '2026-04-06 06:58:32'),
(44, 'demo@gmail.com', '224369', 'FST-DA20-FA8F', '2026-04-06 12:10:41', 0, '2026-04-06 07:00:41');

-- --------------------------------------------------------

--
-- Table structure for table `email_verifications`
--

CREATE TABLE `email_verifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_verifications`
--

INSERT INTO `email_verifications` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(3, 12, 'db4845c1d65b2ee29337bad9132bd2849d136f0672e5ac88aeb670bd3ae6d89a', '2026-04-01 14:02:47', '2026-03-31 12:02:47');

-- --------------------------------------------------------

--
-- Table structure for table `notifications_log`
--

CREATE TABLE `notifications_log` (
  `id` int(11) NOT NULL,
  `courier_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications_log`
--

INSERT INTO `notifications_log` (`id`, `courier_id`, `type`, `phone`, `email`, `sent_at`) VALUES
(1, 27, 'status_picked_up', '03222126776', 'firststaff@faster.com', '2026-04-06 06:51:29'),
(2, 27, 'status_in_transit', '03222126776', 'firststaff@faster.com', '2026-04-06 06:53:47'),
(3, 27, 'status_delivered', '03222126776', 'firststaff@faster.com', '2026-04-06 06:54:50'),
(4, 29, 'booking_confirmed', '03222126776', 'demo@gmail.com', '2026-04-06 06:58:53');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `expires_at`, `created_at`) VALUES
(1, 'admin@faster.com', 'f01cac954e772f32c9e8bca0cf708a9becb5ef3615fe8e4a353cd3c9748f0482', '2026-03-28 11:24:02', '2026-03-28 09:24:02');

-- --------------------------------------------------------

--
-- Table structure for table `pricing`
--

CREATE TABLE `pricing` (
  `id` int(11) NOT NULL,
  `service_type` varchar(50) NOT NULL,
  `base_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `per_kg_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pricing`
--

INSERT INTO `pricing` (`id`, `service_type`, `base_rate`, `per_kg_rate`, `updated_at`) VALUES
(1, 'standard', 150.00, 50.00, '2026-03-31 11:09:49'),
(2, 'express', 300.00, 50.00, '2026-03-31 11:09:49'),
(3, 'overnight', 500.00, 50.00, '2026-03-31 11:09:49');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id_role` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id_role`, `role_name`) VALUES
(1, 'admin'),
(2, 'user'),
(3, 'agent'),
(4, 'staff');

-- --------------------------------------------------------

--
-- Table structure for table `tracking_history`
--

CREATE TABLE `tracking_history` (
  `id` int(11) NOT NULL,
  `courier_id` int(11) NOT NULL,
  `status` varchar(100) NOT NULL,
  `location` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tracking_history`
--

INSERT INTO `tracking_history` (`id`, `courier_id`, `status`, `location`, `description`, `updated_at`) VALUES
(78, 27, 'pending', 'FASTER Office', 'Booked & OTP verified by: first staff (Staff)', '2026-04-06 06:49:57'),
(79, 27, 'picked_up', '24.9419, 66.9895 (Coordinates)', 'dfg', '2026-04-06 06:51:24'),
(80, 27, 'in_transit', '24.9419, 66.9895 (Coordinates)', 'sad', '2026-04-06 06:53:39'),
(81, 27, 'delivered', '24.9419, 66.9895 (Coordinates)', 'ok', '2026-04-06 06:54:43'),
(83, 29, 'pending', 'FASTER Main Office', 'Booking submitted and verified', '2026-04-06 06:58:45'),
(84, 29, 'pending', 'FASTER Office', 'Booking verified by: Admin', '2026-04-06 07:01:24');

-- --------------------------------------------------------

--
-- Table structure for table `users_tbl`
--

CREATE TABLE `users_tbl` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `password` varchar(255) NOT NULL,
  `id_role` int(11) NOT NULL DEFAULT 2,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `address_proof` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `verified_at` datetime DEFAULT NULL,
  `cnic` varchar(15) DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `otp_code` varchar(6) DEFAULT NULL,
  `otp_expires` datetime DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `city` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users_tbl`
--

INSERT INTO `users_tbl` (`id`, `name`, `email`, `phone`, `address`, `password`, `id_role`, `created_at`, `address_proof`, `is_verified`, `verified_at`, `cnic`, `rejection_reason`, `otp_code`, `otp_expires`, `email_verified`, `city`, `dob`) VALUES
(1, 'Admin', 'admin@faster.com', '03001234567', 'Main Office, City Center', '$2y$10$AI9Lc4nNkUtYTDqWRrg65OBQ58a6zSKWzuPZ1KvxvrTeZKWru8juq', 1, '2026-03-25 16:16:09', NULL, 1, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL),
(2, 'first agent', 'firstagent@faster.com', '02342352', 'kjsfjksdnf', '$2y$10$FU4gatGQEU8Cz2KhYtqp8OvmnAr3ljmbtoCe2mmyWHbmyyx0F17qS', 3, '2026-03-25 16:26:51', NULL, 1, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL),
(3, 'first staff', 'firststaff@faster.com', '03242352', 'sfujndfknak', '$2y$10$FnlhUugzhT.19xd0kmQay.DpWG2iwpSeUWoxntn2X12eOFAz5D0fK', 4, '2026-03-25 16:36:24', NULL, 1, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL),
(4, 'demo', 'demo@gmail.com', '241241', 'aslkdknafn', '$2y$10$NejAoQdgbz6iU2eNVhITDu7INR4mlPck0HrsDyRcyNbwx4dhBY89q', 2, '2026-03-25 17:02:15', 'proof_1774458135_336.png', 1, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL),
(9, 'Zain Ansari Develoepr', 'zainansari4370@gmail.com', '03222126776', 'demo', '$2y$10$Jb0hZHPsK2Wrlqzoql/Lducpy0rHwe2EyKez0MhRa60nydXbm/.6a', 2, '2026-03-28 10:10:39', 'proof_1774692639_707.jpg', 1, '2026-03-28 15:11:55', NULL, NULL, NULL, NULL, 1, NULL, NULL),
(11, 'Zain Ansari Develoepr', 'gamerzain131@gmail.com', '03222126776', 'Kaachi\r\ngai 2 house 3', '$2y$10$1EX0B3BOU9zmYJ9e6cOxEe9OW80VFMJZgl0Ao8ThW67qM3pmJlJb2', 2, '2026-03-30 07:58:44', 'proof_1774857524_325.jpg', 1, '2026-03-30 13:05:34', '23423-4234234-2', NULL, NULL, NULL, 1, 'Sukkur', '2010-04-05'),
(12, 'Zain Gamer', 'aw3922179@gmail.com', '12361231868', 'de,poqwejoiqw', '$2y$10$rgfGpUQYrN4OrsKGQZ6Sz.hpNswxr72oxQ4QmIwCHik8oAqO3eTYa', 2, '2026-03-31 12:02:47', 'proof_1774958567_744.jpg', 1, '2026-04-06 12:07:11', '21321-2112331-2', NULL, NULL, NULL, 0, 'Gujranwala', '1999-02-02');

-- --------------------------------------------------------

--
-- Table structure for table `user_notifications`
--

CREATE TABLE `user_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_notifications`
--

INSERT INTO `user_notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 4, 'Courier Status Updated', 'Your courier FST-2BD9-C24F is now: Delivered', 1, '2026-04-01 11:11:16'),
(2, 4, 'Courier Status Updated', 'Your courier FST-12F2-92CE is now: Delivered', 1, '2026-04-06 06:39:19'),
(3, 3, 'Courier Status Updated', 'Your courier FST-BADE-E4CB is now: Picked Up', 0, '2026-04-06 06:51:24'),
(4, 3, 'Courier Status Updated', 'Your courier FST-BADE-E4CB is now: In Transit', 0, '2026-04-06 06:53:39'),
(5, 3, 'Courier Status Updated', 'Your courier FST-BADE-E4CB is now: Delivered', 0, '2026-04-06 06:54:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `couriers`
--
ALTER TABLE `couriers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tracking_no` (`tracking_no`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `courier_otps`
--
ALTER TABLE `courier_otps`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications_log`
--
ALTER TABLE `notifications_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `pricing`
--
ALTER TABLE `pricing`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_role`);

--
-- Indexes for table `tracking_history`
--
ALTER TABLE `tracking_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `courier_id` (`courier_id`);

--
-- Indexes for table `users_tbl`
--
ALTER TABLE `users_tbl`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `id_role` (`id_role`);

--
-- Indexes for table `user_notifications`
--
ALTER TABLE `user_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `couriers`
--
ALTER TABLE `couriers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `courier_otps`
--
ALTER TABLE `courier_otps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `email_verifications`
--
ALTER TABLE `email_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications_log`
--
ALTER TABLE `notifications_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pricing`
--
ALTER TABLE `pricing`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id_role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tracking_history`
--
ALTER TABLE `tracking_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=86;

--
-- AUTO_INCREMENT for table `users_tbl`
--
ALTER TABLE `users_tbl`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `user_notifications`
--
ALTER TABLE `user_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `couriers`
--
ALTER TABLE `couriers`
  ADD CONSTRAINT `couriers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users_tbl` (`id`);

--
-- Constraints for table `tracking_history`
--
ALTER TABLE `tracking_history`
  ADD CONSTRAINT `tracking_ibfk_1` FOREIGN KEY (`courier_id`) REFERENCES `couriers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users_tbl`
--
ALTER TABLE `users_tbl`
  ADD CONSTRAINT `users_tbl_ibfk_1` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
