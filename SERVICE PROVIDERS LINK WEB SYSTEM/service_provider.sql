-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 07, 2026 at 12:40 AM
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
-- Database: `service_provider`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `status` enum('pending','accepted','completed','cancelled') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-tools'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`, `icon`) VALUES
(1, 'Home & Property Services', 'fa-home'),
(2, 'Event & Personal Services', 'fa-calendar-alt'),
(3, 'Moving & Logistics', 'fa-truck'),
(4, 'Technical & IT Services', 'fa-laptop-code'),
(5, 'Automotive Services', 'fa-car'),
(6, 'Skilled Labor Services', 'fa-tools');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `budget` decimal(10,2) DEFAULT NULL,
  `status` enum('open','assigned','completed','cancelled') DEFAULT 'open',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `client_id`, `category_id`, `title`, `description`, `location`, `budget`, `status`, `created_at`) VALUES
(1, 5, 1, 'CCTV Installation', 'CCTV Installation', 'meru', 5000.00, 'open', '2026-04-03 02:29:51'),
(2, 2, 4, ' Network Installation ', 'Installing network like wifi internet', 'Isiolo', 123000.00, 'open', '2026-04-03 02:57:32'),
(3, 2, 6, 'Welding Services ', 'Welding services involve the process of joining two or more pieces of metal (or thermoplastics) by applying heat, pressure, or both, to create a strong and permanent bond. This is a critical service in construction, manufacturing, automotive repair, and general metal fabrication.', 'Tharaka Nithi', 4300.00, 'open', '2026-04-03 03:47:37'),
(4, 8, 2, 'Cybersecurity Services', 'A profession in Cybersecurity Services and any other software security related issues', 'Nandi', 1029.00, 'open', '2026-04-03 05:20:42'),
(5, 9, 5, 'Vehicle Inspection', 'inspecting every Kind of vehicle', 'Nyeri', 2000.00, 'open', '2026-04-04 05:08:46'),
(6, 9, 2, 'Borehole Drilling', 'Borehole Drilling', 'Samburu', 150000.00, 'open', '2026-04-04 05:11:27'),
(7, 9, 1, 'CCTV Installation', 'Installing every kind of CCTV at every angle', 'Kirinyaga', 6560.00, 'open', '2026-04-04 05:12:59'),
(8, 10, 2, 'Catering', 'catering services', 'Makueni', 2300.00, 'open', '2026-04-04 16:59:48'),
(9, 10, 3, 'Transport Services', 'Transporting goods and service', 'Machakos', 2300.00, 'open', '2026-04-05 18:48:37'),
(10, 9, 2, 'Caterer', 'Cooking and serving in professional way', 'Runyenjes', 2300.00, 'open', '2026-04-06 23:42:32'),
(11, 13, 4, ' Graphic Design', 'Tdoo Logo design, poster design, and  flyer design', 'Kisumu', 900.00, 'open', '2026-04-07 00:59:40'),
(12, 10, 1, 'Cleaner', 'cleaning every place needed to be cleaned', 'Nandi', 2500.00, 'open', '2026-04-07 01:02:16'),
(13, 9, 4, 'web developer', 'I need a fully functional E-commerce website', 'Nyeri', 125000.00, 'open', '2026-04-07 01:14:57'),
(14, 9, 1, 'Cleaner', 'Cleaning for an event', 'Nyeri', 25000.00, 'open', '2026-04-07 01:30:46'),
(15, 9, 2, 'Caterer', 'Cooking for the wedding ceremony this coming Saturday', 'Machakos', 3500.00, 'open', '2026-04-07 01:34:09');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `providers`
--

CREATE TABLE `providers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `profession` varchar(100) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `experience_years` int(3) DEFAULT 0,
  `hourly_rate` decimal(10,2) DEFAULT 0.00,
  `category` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `category_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `providers`
--

INSERT INTO `providers` (`id`, `user_id`, `profession`, `skills`, `bio`, `experience_years`, `hourly_rate`, `category`, `created_at`, `category_id`) VALUES
(1, 1, 'Caterer', NULL, 'caterer for 5 years', 5, 100.00, NULL, '2026-03-29 02:13:34', NULL),
(2, 3, 'cleaner', NULL, '4 years of experience', 4, 100.00, NULL, '2026-03-30 02:28:10', NULL),
(3, 4, 'web developer', NULL, 'I have 4 years of experience', 5, 200.00, NULL, '2026-04-01 14:23:23', NULL),
(4, 6, 'Blacksmith Services', NULL, 'Blacksmith Services', 3, 100.00, NULL, '2026-04-03 03:20:44', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` between 1 and 5),
  `review` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subcategories`
--

CREATE TABLE `subcategories` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subcategories`
--

INSERT INTO `subcategories` (`id`, `category_id`, `name`, `created_at`) VALUES
(1, 1, 'Borehole Drilling', '2026-04-01 11:26:55'),
(2, 1, 'CCTV Installation', '2026-04-01 11:26:55'),
(3, 1, 'Plumbing', '2026-04-01 11:26:55'),
(4, 1, 'Roofing Services', '2026-04-01 11:26:55'),
(5, 2, 'Catering Services', '2026-04-01 11:26:55'),
(6, 2, 'Photography & Videography', '2026-04-01 11:26:55'),
(7, 2, 'Event Planning', '2026-04-01 11:26:55'),
(8, 2, 'Makeup Artist Services', '2026-04-01 11:26:55'),
(9, 2, 'DJ Services', '2026-04-01 11:26:55'),
(10, 3, 'Moving Services', '2026-04-01 11:26:55'),
(11, 3, 'Courier & Delivery Services', '2026-04-01 11:26:55'),
(12, 3, 'Transport Services', '2026-04-01 11:26:55'),
(13, 4, 'Computer Repair & Maintenance', '2026-04-01 11:26:55'),
(14, 4, 'Network Installation', '2026-04-01 11:26:55'),
(15, 4, 'Software Development', '2026-04-01 11:26:55'),
(16, 4, 'Graphic Design', '2026-04-01 11:26:55'),
(17, 4, 'Software Installation', '2026-04-01 11:26:55'),
(18, 4, 'Cybersecurity Services', '2026-04-01 11:26:55'),
(19, 4, 'Phone Repair services', '2026-04-01 11:26:55'),
(20, 5, 'Car Repair / Mechanic', '2026-04-01 11:26:55'),
(21, 5, 'Car Wash Services', '2026-04-01 11:26:55'),
(22, 5, 'Car Towing Services', '2026-04-01 11:26:55'),
(23, 5, 'Vehicle Inspection', '2026-04-01 11:26:55'),
(24, 6, 'Welding Services', '2026-04-01 11:26:55'),
(25, 6, 'Aluminum & Glass Fitting', '2026-04-01 11:26:55'),
(26, 6, 'Furniture Making', '2026-04-01 11:26:55'),
(27, 6, 'Tailoring Services', '2026-04-01 11:26:55'),
(28, 6, 'Installation & Repair Services', '2026-04-01 11:26:55'),
(29, 6, 'Blacksmith Services', '2026-04-01 11:26:55'),
(30, 6, 'Shoe Repair (Cobbler)', '2026-04-01 11:26:55');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('client','provider','admin') NOT NULL DEFAULT 'client',
  `location` varchar(100) DEFAULT NULL,
  `rating` decimal(3,2) DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `role`, `location`, `rating`, `created_at`) VALUES
(1, 'Endwin Mutuma', 'edwinmutuma@gmail.com', '$2y$10$wuvp1mexI3txzwpuCqkD6uLV33MM6osfSKOnH3weJ5o8oEbJnPaUO', '+254786371130', 'provider', NULL, 0.00, '2026-03-29 02:13:34'),
(2, 'Kenneth Mutwiri', 'mutwirikenneth54@gmail.com', '$2y$10$/3g0noqLlV8DmiXWcZ4iNOVl0xxNGpTcHgiaqiBSDgpzyEWBoBRy6', '+254115441928', 'client', NULL, 0.00, '2026-03-29 02:24:25'),
(3, 'Daniel Kibet', 'danielkibet@gmail.com', '$2y$10$NMQ95aCGhnI5UYk1uQrwLOBrG5Gg/YsPrWklmkojIT7mxIg2Elyvq', '+254115443400', 'provider', NULL, 0.00, '2026-03-30 02:28:10'),
(4, 'Isaac Juma', 'isaacjuma@gmail.com', '$2y$10$6Kc3TWZmaSfZciZJiGOOqeEj7egQsPB/QLYnIfotALbXxK14bCWpK', '0710000000', 'provider', NULL, 0.00, '2026-04-01 14:23:23'),
(5, 'Precious Nyakio', 'preciousnyakio@gmail.com', '$2y$10$haCmS1k7rB55P0CsOcEkIeqJgxooiJyITs64v4y7NF8KW.qDa2JMq', '0788997766', 'client', NULL, 0.00, '2026-04-03 00:49:15'),
(6, 'Joy Mwongeli', 'joymwongeli@gmail.com', '$2y$10$rJ5X5aJJsZehoxVT3qV2EuzyNvW6DVjZohtpFFve1WJx6nkgiD0l6', '0712345566', 'provider', NULL, 0.00, '2026-04-03 03:20:44'),
(7, 'Brenda Jeptoo', 'brendajeptoo@gmail.com', '$2y$10$o.SBVK.fEwtFeF4eiqB5Qe.v8nHGipjLNw6I1S6orXirrkI3tNMDm', '0777009987', 'client', NULL, 0.00, '2026-04-03 03:25:41'),
(8, 'Grace Mwende', 'gracemwende@gmail.com', '$2y$10$8bMhB7AOdwoWoPnWRlih1.NJkE4LQ6DNR91y/k2X7JF.dvgK5nhuu', '0712345500', 'client', NULL, 0.00, '2026-04-03 05:17:11'),
(9, 'Felex Murimi', 'felexmurimi@gmail.com', '$2y$10$LM9vw.4.ChaZCp3XWl8bJu8OTyfmZNh04P6.hmIFnH01FwS.06Lia', '+254115441930', 'client', NULL, 0.00, '2026-04-03 23:39:11'),
(10, 'Derick Mutwiri', 'derickmutwiri@gmail.com', '$2y$10$5I1yAdlBA0h9Q088tdwebeY1zyP8MhZOnPKc9DnTtIPrNdVllUzWu', '+254115441076', 'client', NULL, 0.00, '2026-04-04 16:58:07'),
(11, 'Caroline Chebet', 'carolinechebet@gmail.com', '$2y$10$IOJ6Zf3dViji.2iYIwvVSulydvpNV5YIrCj/DVhCsLU3EHwNJvIuu', '+254115440097', 'admin', NULL, 0.00, '2026-04-06 01:29:29'),
(12, 'Kenneth Mutwiri', 'mutwirikenne09@gmail.com', '$2y$10$1Og8055JHd5nMi1O2cr0QeEUG79e5tpCWEpvGOIS.e787l59a6eVC', '+254115441928', 'client', NULL, 0.00, '2026-04-06 23:00:15'),
(13, 'Pius Onyango', 'piusonyango@gmail.com', '$2y$10$IDTj42TFdWkS5knzi.0SFOMa6I.yIeM1g59EDdiwNrLLm3T5yw422', '+254705441920', 'client', NULL, 0.00, '2026-04-07 00:56:04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `providers`
--
ALTER TABLE `providers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `subcategories`
--
ALTER TABLE `subcategories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_subcategory` (`category_id`,`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `providers`
--
ALTER TABLE `providers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subcategories`
--
ALTER TABLE `subcategories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `jobs`
--
ALTER TABLE `jobs`
  ADD CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `jobs_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `providers`
--
ALTER TABLE `providers`
  ADD CONSTRAINT `providers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `providers_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subcategories`
--
ALTER TABLE `subcategories`
  ADD CONSTRAINT `subcategories_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
