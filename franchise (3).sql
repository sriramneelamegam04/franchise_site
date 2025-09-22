-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 09, 2025 at 08:44 AM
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
-- Database: `franchise`
--

-- --------------------------------------------------------

--
-- Table structure for table `franchise`
--

CREATE TABLE `franchise` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `email` varchar(150) NOT NULL,
  `logo_img` varchar(255) DEFAULT NULL,
  `business_name` varchar(150) NOT NULL,
  `business_address` text NOT NULL,
  `gst_num` varchar(50) DEFAULT NULL,
  `bankaccount_holdername` varchar(150) DEFAULT NULL,
  `acc_num` varchar(50) DEFAULT NULL,
  `bank_details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise`
--

INSERT INTO `franchise` (`id`, `user_id`, `name`, `mobile`, `address`, `email`, `logo_img`, `business_name`, `business_address`, `gst_num`, `bankaccount_holdername`, `acc_num`, `bank_details`, `created_at`) VALUES
(5, 2, 'hello karthick', '9998887777', '', '', 'uploads/1756986406_Screenshot 2025-09-03 172208.png', '', '', '', '', '', '', '2025-09-04 11:46:46');

-- --------------------------------------------------------

--
-- Table structure for table `project`
--

CREATE TABLE `project` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `partner_name` varchar(150) NOT NULL,
  `client_name` varchar(150) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `project_type` enum('digital_marketing','web_development','app_development','whatsapp_api','whatsapp_360','other') DEFAULT 'other',
  `project_startdate` date NOT NULL,
  `deadline` date NOT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `project_value` decimal(12,2) DEFAULT 0.00,
  `total_price` decimal(12,2) DEFAULT 0.00,
  `partner_fee` decimal(12,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `partial_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `project_categories` varchar(255) DEFAULT NULL,
  `total_reviews` int(11) NOT NULL DEFAULT 0,
  `completed_reviews` int(11) NOT NULL DEFAULT 0,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project`
--

INSERT INTO `project` (`id`, `franchise_id`, `partner_name`, `client_name`, `mobile`, `project_type`, `project_startdate`, `deadline`, `status`, `project_value`, `total_price`, `partner_fee`, `created_at`, `partial_amount`, `project_categories`, `total_reviews`, `completed_reviews`, `updated_at`) VALUES
(2, 5, 'hello karthick', 'client one', '9876543210', 'web_development', '2025-09-05', '2025-10-05', 'completed', 2000.00, 3000.00, 2000.00, '2025-09-04 11:59:26', 0.00, NULL, 1, 1, '2025-09-09 05:40:29'),
(3, 5, 'john', 'acme ltd', '9876543210', 'web_development', '2025-09-10', '2025-09-30', 'completed', 50000.00, 60000.00, 5000.00, '2025-09-08 08:03:47', 20000.00, 'seo,branding', 8, 1, '2025-09-09 05:39:37');

-- --------------------------------------------------------

--
-- Table structure for table `project_reviews`
--

CREATE TABLE `project_reviews` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `review_content` text DEFAULT NULL,
  `rating` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('pending','completed') NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project_reviews`
--

INSERT INTO `project_reviews` (`id`, `project_id`, `title`, `description`, `review_content`, `rating`, `created_at`, `updated_at`, `status`) VALUES
(1, 3, 'ui design', 'homepage and dashboard screens', NULL, 4, '2025-09-09 04:50:05', '2025-09-09 04:50:05', 'pending'),
(2, 3, 'ui design', 'homepage and dashboard screens', NULL, 4, '2025-09-09 04:51:47', '2025-09-09 04:51:47', 'pending'),
(3, 3, 'ui design', 'homepage and dashboard screens', 'hello checkk', 5, '2025-09-09 04:54:12', '2025-09-09 04:54:12', 'pending'),
(4, 3, 'ui design', 'homepage and dashboard screens', 'hello checkk', 5, '2025-09-09 05:34:26', '2025-09-09 05:34:26', 'completed'),
(5, 3, 'final meeting avlothannn', 'all ui issues fixed', 'verified responsiveness and design', 5, '2025-09-09 05:36:00', '2025-09-09 06:41:44', 'completed'),
(6, 3, 'ui design', 'homepage and dashboard screens', 'hello checkk', 5, '2025-09-09 05:37:16', '2025-09-09 05:37:16', 'completed'),
(7, 3, 'ui design', 'homepage and dashboard screens', 'hello checkk', 5, '2025-09-09 05:39:37', '2025-09-09 05:39:37', 'completed'),
(8, 2, 'ui design', 'homepage and dashboard screens', 'hello checkk', 4, '2025-09-09 05:40:29', '2025-09-09 05:40:29', 'completed');

--
-- Triggers `project_reviews`
--
DELIMITER $$
CREATE TRIGGER `after_review_insert` AFTER INSERT ON `project_reviews` FOR EACH ROW BEGIN
  UPDATE project 
  SET total_reviews = total_reviews + 1
  WHERE id = NEW.project_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_review_update` AFTER UPDATE ON `project_reviews` FOR EACH ROW BEGIN
  IF NEW.status = 'completed' AND OLD.status != 'completed' THEN
    UPDATE project 
    SET completed_reviews = completed_reviews + 1
    WHERE id = NEW.project_id;
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_after_review_update` AFTER UPDATE ON `project_reviews` FOR EACH ROW BEGIN
  IF NEW.status = 'completed' AND OLD.status <> 'completed' THEN
    UPDATE project 
    SET completed_reviews = completed_reviews + 1
    WHERE id = NEW.project_id;
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_completed_review_insert` AFTER INSERT ON `project_reviews` FOR EACH ROW BEGIN
  IF NEW.status = 'completed' THEN
    UPDATE project 
    SET completed_reviews = completed_reviews + 1
    WHERE id = NEW.project_id;
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_completed_review_update` AFTER UPDATE ON `project_reviews` FOR EACH ROW BEGIN
  IF NEW.status = 'completed' AND OLD.status <> 'completed' THEN
    UPDATE project 
    SET completed_reviews = completed_reviews + 1
    WHERE id = NEW.project_id;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('admin','user') DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `created_at`, `role`) VALUES
(1, 'admin user', 'admin@example.com', '$2y$10$LvGaronmensx53jRYJ3DfOhQ/oD5o3jyTpKttZOYhPmXYKsYT/kxO', '2025-09-04 11:15:51', 'admin'),
(2, 'qads test', 'qads@gmail.com', '$2y$10$zM0t1x3Xb0L/fsQNDVipguxiu0RmVRJt5tFwP0BjiByYs9QCDSA/q', '2025-09-04 11:24:23', 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `franchise`
--
ALTER TABLE `franchise`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `project`
--
ALTER TABLE `project`
  ADD PRIMARY KEY (`id`),
  ADD KEY `franchise_id` (`franchise_id`);

--
-- Indexes for table `project_reviews`
--
ALTER TABLE `project_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`);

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
-- AUTO_INCREMENT for table `franchise`
--
ALTER TABLE `franchise`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `project`
--
ALTER TABLE `project`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `project_reviews`
--
ALTER TABLE `project_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `franchise`
--
ALTER TABLE `franchise`
  ADD CONSTRAINT `franchise_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `project`
--
ALTER TABLE `project`
  ADD CONSTRAINT `project_ibfk_1` FOREIGN KEY (`franchise_id`) REFERENCES `franchise` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `project_reviews`
--
ALTER TABLE `project_reviews`
  ADD CONSTRAINT `project_reviews_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `project` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
