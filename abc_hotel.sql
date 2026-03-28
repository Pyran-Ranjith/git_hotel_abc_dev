-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 24, 2026 at 09:18 AM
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
-- Database: `abc_hotel`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `room_id` int(11) DEFAULT NULL,
  `check_in` date DEFAULT NULL,
  `check_out` date DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `room_type` varchar(50) DEFAULT NULL,
  `guests` int(11) DEFAULT 1,
  `message` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `customer_name`, `email`, `phone`, `room_id`, `check_in`, `check_out`, `total_price`, `status`, `room_type`, `guests`, `message`, `created_at`) VALUES
(1, 'John Silva', 'john@example.com', '0771234567', 1, '2026-03-01', '2026-03-05', 480.00, 'Confirmed', NULL, 1, NULL, '2026-02-14 09:05:04'),
(2, 'Nadeesha Perera', 'nadeesha@example.com', '0719876543', 2, '2026-03-10', '2026-03-12', 500.00, 'Pending', NULL, 1, NULL, '2026-02-14 09:05:04'),
(3, 'Michael Fernando', 'michael@example.com', '0754567890', 3, '2026-04-01', '2026-04-07', 1080.00, 'Cancelled', NULL, 1, NULL, '2026-02-14 09:05:04'),
(4, 'Mahi Jayawardana', 'mahi@gmail.com', '0718111800', 2, '2026-02-18', '2026-02-20', NULL, 'Pending', NULL, 1, NULL, '2026-02-16 01:56:25'),
(37, 'test', 'test@gmail.com', '11111111', NULL, '2026-02-19', '2026-02-21', NULL, 'Pending', 'Grand Villa', 3, 'Please confirm this booking', '2026-02-19 02:06:36'),
(38, 'test1', 'test-1@gmail.com', '444444', NULL, '2026-02-19', '2026-02-20', NULL, 'Pending', '2', 2, 'Please confrm', '2026-02-19 02:40:18');

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `general_settings`
--

CREATE TABLE `general_settings` (
  `id` int(11) NOT NULL,
  `site_name` varchar(100) NOT NULL DEFAULT 'Red Lotus Bungalow',
  `phone` varchar(50) NOT NULL DEFAULT '+94 71 707 5724',
  `email` varchar(100) NOT NULL DEFAULT 'info@redlotusbungalow.com',
  `address` text DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `logo_icon_path` varchar(255) DEFAULT NULL,
  `notice_title` varchar(255) DEFAULT 'Welcome to Our Website!',
  `notice_message` text DEFAULT 'We are currently upgrading some features to serve you better. Everything is working normally. Thank you for your support!',
  `notice_date` varchar(50) DEFAULT '16-Mar-2026 at 09.50',
  `notice_enabled` tinyint(1) DEFAULT 1,
  `notice_button_text` varchar(100) DEFAULT 'Continue to Site',
  `favicon_path` varchar(255) DEFAULT NULL,
  `facebook_url` varchar(255) DEFAULT NULL,
  `instagram_url` varchar(255) DEFAULT NULL,
  `twitter_url` varchar(255) DEFAULT NULL,
  `booking_email` varchar(100) DEFAULT NULL,
  `currency` varchar(10) DEFAULT 'USD',
  `tax_rate` decimal(5,2) DEFAULT 10.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `checkin_date` date DEFAULT NULL,
  `checkout_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `general_settings`
--

INSERT INTO `general_settings` (`id`, `site_name`, `phone`, `email`, `address`, `logo_path`, `logo_icon_path`, `notice_title`, `notice_message`, `notice_date`, `notice_enabled`, `notice_button_text`, `favicon_path`, `facebook_url`, `instagram_url`, `twitter_url`, `booking_email`, `currency`, `tax_rate`, `created_at`, `updated_at`, `checkin_date`, `checkout_date`) VALUES
(1, 'Mellow Hotel', '+94 71 811 18 05', 'info@abchotel.com', 'No 166/8, Lady Maccullums Drive, Nuwara Eliya 22200, Sri Lanka', 'slider_image.jpg', 'main-logo.png', 'Welcome to Our Website!', 'We are currently upgrading some features to serve you better. Everything is working normally. Thank you for your support!', '18-Mar-2026 at 16.16', 1, 'Continue to Site', NULL, '', '', '', 'bookings@abchotel.com', 'USD', 10.00, '2026-03-04 05:14:49', '2026-03-23 10:48:15', '2026-03-21', '2026-03-22');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_logs`
--

CREATE TABLE `newsletter_logs` (
  `id` int(11) NOT NULL,
  `subscriber_id` int(11) NOT NULL,
  `email_type` varchar(50) DEFAULT 'newsletter',
  `subject` varchar(255) NOT NULL,
  `status` enum('sent','failed','opened','clicked') DEFAULT 'sent',
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `opened_at` datetime DEFAULT NULL,
  `clicked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `status` enum('active','unsubscribed','bounced') DEFAULT 'active',
  `subscribed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `unsubscribed_at` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `verification_token` varchar(64) DEFAULT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `verified_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `newsletter_subscribers`
--

INSERT INTO `newsletter_subscribers` (`id`, `name`, `email`, `status`, `subscribed_at`, `unsubscribed_at`, `ip_address`, `user_agent`, `verification_token`, `verified`, `verified_at`, `created_at`, `updated_at`) VALUES
(1, 'Mahi Jayawardana', 'mahi@gmail.com', 'active', '2026-03-24 04:12:15', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0', '6279e47686450d8902ceeeacd057d2d933060311225008bfdd9f7a694376f2e9', 0, NULL, '2026-03-24 04:12:15', '2026-03-24 04:12:15');

-- --------------------------------------------------------

--
-- Table structure for table `pgm_parameters`
--

CREATE TABLE `pgm_parameters` (
  `id` int(11) NOT NULL,
  `param_key` varchar(100) NOT NULL,
  `param_value` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pgm_parameters`
--

INSERT INTO `pgm_parameters` (`id`, `param_key`, `param_value`, `updated_at`) VALUES
(1, 'maintenance_popup', 0, '2026-02-22 06:05:47'),
(2, 'maintenance_alert', 0, '2026-02-22 06:30:01'),
(3, 'notice_popup', 1, '2026-02-22 07:10:00'),
(4, 'notice_alert', 0, '2026-02-22 07:10:00');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `role_description` text DEFAULT NULL,
  `permissions` longtext DEFAULT NULL COMMENT 'JSON encoded permissions',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `role_description`, `permissions`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'Full system access - can manage users, rooms, bookings and settings', '{\"dashboard\":true,\"rooms\":true,\"bookings\":true,\"users\":true,\"settings\":true,\"roles\":true}', '2026-03-05 01:03:23', NULL),
(2, 'editor', 'Can manage rooms and bookings but cannot manage users or settings', '{\"dashboard\":true,\"rooms\":true,\"bookings\":true,\"users\":false,\"settings\":false,\"roles\":false}', '2026-03-05 01:03:23', NULL),
(3, 'viewer', 'Read-only access - can view but not modify anything', '{\"dashboard\":true,\"rooms\":false,\"bookings\":false,\"users\":false,\"settings\":false,\"roles\":false}', '2026-03-05 01:03:23', NULL),
(4, 'manager', 'Can manage rooms and bookings, and view reports', '{\"dashboard\":true,\"rooms\":true,\"bookings\":true,\"users\":false,\"settings\":false,\"roles\":false}', '2026-03-05 01:03:23', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `capacity` int(11) DEFAULT 2,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `name`, `type`, `price`, `capacity`, `description`, `image`, `status`, `created_at`) VALUES
(1, 'Deluxe Garden Room', 'Deluxe', 15000.00, 2, 'Spacious room with garden view.', 'room3.jpg', 'Available', '2026-02-14 09:05:04'),
(2, 'Royal Loft', 'Deluxe', 18500.00, 4, 'Elevated views of misty hills, private timber balcony, and a cozy fireplace for romantic evenings', 'room2.jpg', 'Available', '2026-02-14 09:05:04'),
(3, 'Grand Villa', 'Deluxe', 24000.00, 5, 'Spacious living area, two master bedrooms, private dining, and exclusive butler service.', 'room1.jpg', 'Available', '2026-02-14 09:05:04');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) DEFAULT 'admin',
  `role_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `role_id`, `created_at`) VALUES
(1, 'admin', '$2y$10$yxwljCym4lJP5d6XMp9hL.1H2jRK70w10t3LoBUDtsaRRoi3X0VCS', 'admin', 1, '2026-02-14 09:05:03'),
(3, 'editor', '$2y$10$gJRp8AgxYB5xkhhHATjtHOexGhH/pTx9jmNTIoZ4P0n1.b6sHVqA.', 'editor', 2, '2026-03-03 11:49:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `general_settings`
--
ALTER TABLE `general_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `newsletter_logs`
--
ALTER TABLE `newsletter_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_subscriber_id` (`subscriber_id`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_email` (`email`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_verified` (`verified`);

--
-- Indexes for table `pgm_parameters`
--
ALTER TABLE `pgm_parameters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `param_key` (`param_key`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `general_settings`
--
ALTER TABLE `general_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `newsletter_logs`
--
ALTER TABLE `newsletter_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pgm_parameters`
--
ALTER TABLE `pgm_parameters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `newsletter_logs`
--
ALTER TABLE `newsletter_logs`
  ADD CONSTRAINT `newsletter_logs_ibfk_1` FOREIGN KEY (`subscriber_id`) REFERENCES `newsletter_subscribers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
