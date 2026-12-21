-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 21, 2026 at 09:04 AM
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
-- Database: `community-reporting`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Roads & Infrastructure', 'Road and bridge damages, potholes', '2026-09-22 21:46:46'),
(2, 'Water & Sanitation', 'Water leaks, sewer problems', '2026-09-22 21:46:46'),
(3, 'Electricity & Lighting', 'Power outages, broken street lights', '2026-09-22 21:46:46'),
(4, 'Public Health', 'Health hazards, waste management', '2026-09-22 21:46:46'),
(5, 'Security', 'Crime and safety concerns', '2026-09-22 21:46:46'),
(6, 'Environment', 'Pollution, deforestation, dumping', '2026-09-22 21:46:46'),
(7, 'Other', 'Other community issues', '2026-09-22 21:46:46'),
(8, 'Matatizo ya Barabara', 'tutafanyia kazi', '2026-11-20 05:56:59');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `report_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `reference_code` varchar(20) DEFAULT NULL,
  `reporter_name` varchar(100) DEFAULT NULL,
  `reporter_phone` varchar(20) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(255) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Under Review','In Progress','Resolved','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `user_id`, `reference_code`, `reporter_name`, `reporter_phone`, `category_id`, `title`, `description`, `location`, `image`, `status`, `created_at`) VALUES
(2, 1, 'CRS-000002', NULL, NULL, 1, 'Broken street', 'dhshsusu', 'tanga', 'uploads/1790156387_9135c204c15b5442.jpg', 'In Progress', '2026-09-23 09:39:47'),
(3, 1, 'CRS-000003', NULL, NULL, 1, 'road', 'imehbgtfr', 'mkwakwani, tanga', 'uploads/1790515286_fda9055472debb54.jpg', 'Pending', '2026-09-27 13:21:26'),
(4, NULL, 'CRS-326PLQ', 'KGAFKJAHK', '0712249518', 6, 'BARABARA MBOVU', 'HVGASJFHAKSJHFKA', 'MIANZINI', 'uploads/1795153593_2dc288fdde291af2.png', 'In Progress', '2026-11-20 05:46:33');

-- --------------------------------------------------------

--
-- Table structure for table `report_updates`
--

CREATE TABLE `report_updates` (
  `id` int(11) NOT NULL,
  `report_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `report_updates`
--

INSERT INTO `report_updates` (`id`, `report_id`, `user_id`, `status`, `comment`, `created_at`) VALUES
(3, 2, 2, 'In Progress', 'Tutalifanyia kazi', '2026-09-23 09:40:46'),
(4, 4, 2, 'Pending', '', '2026-11-20 05:57:41'),
(5, 4, 2, 'Pending', 'Tutalifanyia kazi', '2026-11-20 05:57:52'),
(6, 4, 2, 'In Progress', 'Hali imesasishwa hadi Inaendelea', '2026-11-20 06:02:09'),
(7, 4, 2, 'Under Review', 'Hali imesasishwa hadi Inakaguliwa', '2026-11-20 06:02:17'),
(8, 4, 2, 'In Progress', 'Hali imesasishwa hadi Inaendelea', '2026-11-20 06:02:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('citizen','admin') DEFAULT 'citizen',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role`, `created_at`) VALUES
(1, 'DAVID STEVEN SHETUI', 'davidshetui46@gmail.com', '0758783738', '$2y$10$DPzrgSJZwy5LkzE3ZMTnUORSHGHhvAd8DmqS7jJ.uYbYe0tCHb55u', 'citizen', '2026-09-22 21:53:57'),
(2, 'Administrator', 'admin@123', '0700000000', '$2y$10$6vzH1R5Nq.fYCfrFe26dCeGmX0zzrlVCK8HGO52fRqN05p8ltHYjS', 'admin', '2026-09-22 22:15:35'),
(3, 'Naomi Julius', 'naomijulius100@gmail.com', '0712249518', '$2y$10$8XQjuGKGnUQg8FBEYZSk1e0bYDUZTALtoUsts0bLyMvOLB8VaZ0F6', 'citizen', '2026-09-23 05:37:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `report_id` (`report_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `report_updates`
--
ALTER TABLE `report_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `report_id` (`report_id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `report_updates`
--
ALTER TABLE `report_updates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `reports` (`id`),
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `report_updates`
--
ALTER TABLE `report_updates`
  ADD CONSTRAINT `report_updates_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `reports` (`id`),
  ADD CONSTRAINT `report_updates_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
