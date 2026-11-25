-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 25, 2026 at 01:34 PM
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
-- Database: `lost_and_found`
--

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `id` int(11) NOT NULL,
  `categoryName` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`id`, `categoryName`) VALUES
(5, 'bags'),
(6, 'clothes'),
(4, 'documents'),
(1, 'electronic'),
(3, 'keys'),
(7, 'others'),
(2, 'wallet');

-- --------------------------------------------------------

--
-- Table structure for table `crud_test_users`
--

CREATE TABLE `crud_test_users` (
  `id` int(11) NOT NULL,
  `name` varchar(50) DEFAULT NULL,
  `email` int(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `crud_test_users`
--

INSERT INTO `crud_test_users` (`id`, `name`, `email`) VALUES
(91, 'John', 0);

-- --------------------------------------------------------

--
-- Table structure for table `images`
--

CREATE TABLE `images` (
  `id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `sha256` char(64) NOT NULL,
  `image_count` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `images`
--

INSERT INTO `images` (`id`, `filename`, `sha256`, `image_count`, `created_at`) VALUES
(2, '869b55e81991b7eecbd17edd9d2d38304d2014546fe2e702e4cde49bdbee5ec3.jpg', '869b55e81991b7eecbd17edd9d2d38304d2014546fe2e702e4cde49bdbee5ec3', 1, '2026-11-21 11:13:28'),
(3, 'a90a4f9e5ee9afb85687871a0250cc18c1c594f349eb67b255dda4008fc05478.jpg', 'a90a4f9e5ee9afb85687871a0250cc18c1c594f349eb67b255dda4008fc05478', 1, '2026-11-21 11:50:07');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `report_type` enum('lost','found') NOT NULL,
  `status` enum('pending','approved','rejected','claim') DEFAULT 'pending',
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `lost_found_date` date NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `contact` varchar(255) DEFAULT NULL,
  `image_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `user_id`, `category_id`, `report_type`, `status`, `title`, `description`, `lost_found_date`, `location`, `contact`, `image_id`, `created_at`) VALUES
(16, 13, 7, 'lost', 'pending', 'Mollitia minus aspernatur lorem consequuntur proident officiis', 'Enim dolores fuga E', '2026-09-24', 'Itaque dolores est', '9800000000', NULL, '2026-11-18 07:24:06'),
(18, 13, 4, 'found', 'pending', 'Enim in velit sint consectetur ipsum magnam', 'Laboriosam voluptas', '2026-11-11', 'Ad vitae quis earum', '9800000000', NULL, '2026-11-18 07:31:55'),
(22, 13, 7, 'found', 'pending', 'Ullam veniam quos amet aut molestiae voluptatem Dolores ea quidem mollit autem', 'Ut dolor voluptatem', '2026-11-10', 'Incididunt quam expe', '98000200232', 2, '2026-11-21 11:13:28'),
(23, 13, 3, 'lost', 'pending', 'Qui provident et nulla odit occaecat eiusmod autem ex eum iusto minus duis earum illum', 'Esse nihil et dolor', '2026-10-07', 'Eaque error cillum q', '65598965656', 3, '2026-11-21 11:50:07'),
(24, 13, 4, 'lost', 'pending', 'Perferendis eligendi eu sed ad est excepturi dolore aut inventore lorem tenetur tempore in voluptate saepe esse ipsum facilis quae', 'Enim non voluptatem', '2026-10-08', 'Commodo autem in lor', '8989565656', NULL, '2026-11-21 11:50:31');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_image` varchar(255) DEFAULT 'default.png',
  `isAdmin` tinyint(1) NOT NULL DEFAULT 0,
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `profile_image`, `isAdmin`, `isActive`, `created_at`, `updated_at`) VALUES
(2, 'admin', 'admin@gmail.com', '$2y$10$bWmUo4Eex/zEGGDbyhg8UeQMyIviPw9vQfvqnldfiIAFh.YB0xC6e', 'default.png', 1, 1, '2026-05-25 16:41:04', '2026-05-28 12:35:44'),
(3, 'matezi', 'vynixefu@mailinator.com', '$2y$10$Pk8b7b5RztPmDI49srasXeZ9fLBHlFiLdAHERV1VZCqyYIZ7cmPCq', 'default.png', 1, 1, '2026-05-27 02:06:57', '2026-06-02 15:50:00'),
(4, 'sevevyj', 'bufahulyp@mailinator.com', '$2y$10$R9Wc8bf5RuZuVFBnKi/ZD.nuGCxvyKYtE9xtP2n/cjg1VUohJppm2', 'default.png', 0, 1, '2026-06-02 15:54:42', '2026-06-02 15:54:42'),
(5, 'qowoh', 'selahotite@mailinator.com', '$2y$10$kyRQVwLLElzBNN1/wmcugee3QYY.xFYhYjUp88EHXxxDwtw1c/l/6', 'default.png', 0, 1, '2026-06-02 22:42:15', '2026-06-02 22:42:15'),
(6, 'ceceru', 'dolixacax@mailinator.com', '$2y$10$Yp6h5zq/D7ZmU9fmIvRPAOz9pGXHR4P/VfbJnXHGzIK2Nh0G3ZQU.', 'default.png', 0, 1, '2026-06-02 22:42:29', '2026-06-02 22:42:29'),
(7, 'bodejate', 'baqo@mailinator.com', '$2y$10$muZsC1xW7gtyoQDdkSouc.kad0.9Mcu7LFNkW1iE.9qrwEEUFj7b.', 'default.png', 0, 1, '2026-06-02 22:42:43', '2026-06-02 22:42:43'),
(8, 'xyjyxum', 'leqiqasyh@mailinator.com', '$2y$10$RJRm1CCN8vfMPBH0YvZIi.YKVIP3BTLoH3QlLD10jon3HpC/nmLnu', 'default.png', 0, 1, '2026-06-02 22:43:00', '2026-06-02 22:43:00'),
(9, 'huwylufyfe', 'qoqoxi@mailinator.com', '$2y$10$pvwZNfderhQciCzJ9M1g1.FeL31FXTPN2nXXEqebiCMkrQTa7T1By', 'default.png', 0, 1, '2026-06-02 22:43:16', '2026-06-02 22:43:16'),
(10, 'foxyze', 'myhaty@mailinator.com', '$2y$10$ccuW8E27YivfxX9hwzSXlebB9i0a2.irMP.eXIEnhS0vnixR6IRia', 'default.png', 0, 1, '2026-06-02 22:43:31', '2026-06-02 22:43:31'),
(11, 'cunilawato', 'qukebypesy@mailinator.com', '$2y$10$4Y3rrAhNvV9ju5JwB552lOeMjlse50Ex2A1nF8mELVZwYfhgSLe46', 'default.png', 0, 1, '2026-06-02 22:43:45', '2026-06-02 22:43:45'),
(12, 'vuqumece', 'fogyd@mailinator.com', '$2y$10$OwwCH7s4yN.IVMJGR9h2DORw7PlFk7KEsW6P8plX94s2vz.CLLPZe', 'default.png', 1, 1, '2026-06-02 22:44:16', '2026-06-07 15:40:33'),
(13, 'thuman', 'thuman@gmail.com', '$2y$10$/Ms6WPFTTSRSyLomkq8LWePIAp9U3aerfrS4WLslb83YP9PD7xSiS', 'profile_f83ad72ecf446c95655020c30e76499d.jpg', 0, 0, '2026-06-09 06:35:13', '2026-11-21 12:07:09'),
(14, 'pogaxy', 'qadoke@mailinator.com', '$2y$10$ZgaMKkAW/fObJ5LMZrV5WOKib9EhoN5l6728c0PQZbPqazLFlBbzi', 'default.png', 0, 1, '2026-11-15 05:46:09', '2026-11-15 05:46:09'),
(15, 'givox', 'fisocynoda@mailinator.com', '$2y$10$8BVZ9sC8Xag7lcARv3AwmOPnwH6IoZIug1lyDcTPxr6yGb0eQ19Di', 'default.png', 0, 1, '2026-11-15 05:46:21', '2026-11-15 05:46:21'),
(16, 'sybilu', 'mutipoc@mailinator.com', '$2y$10$03w65ycYs8H7vYXgXEXmbunExABWG0W4AX8qwmTUgfquw63J6QYaO', 'default.png', 0, 1, '2026-11-15 05:52:29', '2026-11-15 05:52:29'),
(17, 'thaman', 'thamanrana1010@gmail.com', '$2y$10$spejVHF20.B69cce8mCTd.b5fv3Zgx10zEJUq6178hpAK9Zzc.DZy', 'default.png', 0, 1, '2026-11-15 06:12:51', '2026-11-15 06:12:51');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `categoryName` (`categoryName`);

--
-- Indexes for table `crud_test_users`
--
ALTER TABLE `crud_test_users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_sha256` (`sha256`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `fk_reports_image` (`image_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `crud_test_users`
--
ALTER TABLE `crud_test_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=92;

--
-- AUTO_INCREMENT for table `images`
--
ALTER TABLE `images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `fk_reports_image` FOREIGN KEY (`image_id`) REFERENCES `images` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
