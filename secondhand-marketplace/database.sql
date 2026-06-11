-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 11, 2026 at 11:47 PM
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
-- Database: `secondhand_marketplace`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `created_at`) VALUES
(1, 1, 'release_fund', 'Admin mencairkan dana rekber untuk transaksi ID 1', '2026-06-11 21:39:56'),
(2, 1, 'release_fund', 'Admin mencairkan dana rekber untuk transaksi ID 2', '2026-06-11 21:41:51');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `created_at`) VALUES
(1, 'Elektronik', '2026-06-11 16:55:46'),
(2, 'Fashion', '2026-06-11 16:55:46'),
(3, 'Buku', '2026-06-11 16:55:46'),
(4, 'Perlengkapan Rumah', '2026-06-11 16:55:46'),
(5, 'Hobi & Koleksi', '2026-06-11 16:55:46'),
(6, 'Otomotif', '2026-06-11 16:55:46'),
(7, 'Lainnya', '2026-06-11 16:55:46');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('open','processed','closed') NOT NULL DEFAULT 'open',
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `escrow_logs`
--

CREATE TABLE `escrow_logs` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `status` enum('held','released','refunded') NOT NULL DEFAULT 'held',
  `note` text DEFAULT NULL,
  `handled_by` int(11) DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `escrow_logs`
--

INSERT INTO `escrow_logs` (`id`, `transaction_id`, `amount`, `status`, `note`, `handled_by`, `released_at`, `created_at`) VALUES
(1, 1, 23000.00, 'released', 'Dana dicairkan ke penjual karena barang sudah diterima pembeli.', 1, '2026-06-11 21:39:56', '2026-06-11 21:32:45'),
(2, 2, 42000.00, 'released', 'Dana dicairkan ke penjual karena barang sudah diterima pembeli.', 1, '2026-06-11 21:41:51', '2026-06-11 21:40:22');

-- --------------------------------------------------------

--
-- Table structure for table `negotiations`
--

CREATE TABLE `negotiations` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `offered_price` decimal(15,2) NOT NULL,
  `status` enum('pending','accepted','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `seller_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `negotiations`
--

INSERT INTO `negotiations` (`id`, `product_id`, `buyer_id`, `seller_id`, `offered_price`, `status`, `seller_note`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 3, 30000.00, 'accepted', '', '2026-06-11 21:28:24', '2026-06-11 21:38:12');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `sender_bank` varchar(100) DEFAULT NULL,
  `sender_name` varchar(100) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `proof_image` varchar(255) NOT NULL,
  `status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `transaction_id`, `payment_method`, `sender_bank`, `sender_name`, `amount`, `proof_image`, `status`, `admin_note`, `verified_by`, `verified_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'E-Wallet', 'Dana', 'Budi Siregar', 23000.00, 'public/uploads/payments/img_6a2b29073e3bc8.15098639.webp', 'verified', 'Pembayaran valid dan dana masuk rekber.', 1, '2026-06-11 21:32:45', '2026-06-11 21:30:47', '2026-06-11 21:32:45'),
(2, 2, 'Transfer Bank', 'BCA', 'Budi Siregar', 42000.00, 'public/uploads/payments/img_6a2b2b17c4c883.55605197.webp', 'verified', 'Pembayaran valid dan dana masuk rekber.', 1, '2026-06-11 21:40:22', '2026-06-11 21:39:35', '2026-06-11 21:40:22');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `description` text NOT NULL,
  `condition_status` enum('new','like_new','good','fair','damaged') NOT NULL DEFAULT 'good',
  `product_status` enum('available','reserved','sold','inactive') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `seller_id`, `category_id`, `name`, `price`, `description`, `condition_status`, `product_status`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 'Buku Novel', 35000.00, 'Baru', 'new', 'sold', '2026-06-11 21:26:50', '2026-06-11 21:41:51'),
(2, 3, 7, 'Pulpen Tinta Air', 10000.00, 'Baru', 'like_new', 'sold', '2026-06-11 21:27:45', '2026-06-11 21:39:56'),
(3, 3, 3, 'Buku Novel', 39999.00, 'Baru', 'new', 'available', '2026-06-11 21:42:44', NULL),
(4, 3, 4, 'Kompor', 79998.00, 'Minus Pemakaian', 'good', 'available', '2026-06-11 21:43:14', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_path`, `created_at`) VALUES
(1, 1, 'public/uploads/products/img_6a2b281a0bf177.50199241.webp', '2026-06-11 21:26:50'),
(2, 2, 'public/uploads/products/img_6a2b2851e10960.04944477.jpg', '2026-06-11 21:27:45'),
(3, 3, 'public/uploads/products/img_6a2b2bd4dfe7c0.87866851.webp', '2026-06-11 21:42:44'),
(4, 4, 'public/uploads/products/img_6a2b2bf20553a2.90639361.jpg', '2026-06-11 21:43:14');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `transaction_code` varchar(50) NOT NULL,
  `product_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `negotiation_id` int(11) DEFAULT NULL,
  `final_price` decimal(15,2) NOT NULL,
  `shipping_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  `buyer_name` varchar(100) NOT NULL,
  `buyer_phone` varchar(20) NOT NULL,
  `buyer_address` text NOT NULL,
  `courier` varchar(50) DEFAULT NULL,
  `tracking_number` varchar(100) DEFAULT NULL,
  `status` enum('pending_payment','waiting_verification','payment_rejected','escrow','shipped','delivered','completed','cancelled','disputed') NOT NULL DEFAULT 'pending_payment',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `shipped_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `transaction_code`, `product_id`, `buyer_id`, `seller_id`, `negotiation_id`, `final_price`, `shipping_cost`, `total_amount`, `buyer_name`, `buyer_phone`, `buyer_address`, `courier`, `tracking_number`, `status`, `created_at`, `updated_at`, `shipped_at`, `delivered_at`, `completed_at`) VALUES
(1, 'TRX-20260611233013-152', 2, 4, 3, NULL, 10000.00, 13000.00, 23000.00, 'Budi', '087840574617', 'Jl. Tuntungan No. 45', 'SiCepat', 'JNE1234567890', 'completed', '2026-06-11 21:30:13', '2026-06-11 21:39:56', '2026-06-11 21:38:06', '2026-06-11 21:38:48', '2026-06-11 21:39:56'),
(2, 'TRX-20260611233918-140', 1, 4, 3, 1, 30000.00, 12000.00, 42000.00, 'Budi', '087840574617', 'Jl. Tuntungan No. 45', 'Anteraja', 'JNE1234567891', 'completed', '2026-06-11 21:39:18', '2026-06-11 21:41:51', '2026-06-11 21:40:45', '2026-06-11 21:41:03', '2026-06-11 21:41:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `address`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', 'admin@gmail.com', '$2y$10$Q8F1Bapo8coJF6KV3.RZyeWDea7aImfuS3gT51KX5G6RTCgk59ccC', '081234567890', 'Alamat Admin', 'admin', 'active', '2026-06-11 17:23:39', NULL),
(3, 'Sinta', 'sinta@gmail.com', '$2y$10$SvqOXQVZHn3GoVq1P8Qmy.pXQO/5G480CEMmV88mtD49DkYYDw7zm', '00000', 'jl. damar', 'seller', 'active', '2026-06-11 17:27:03', '2026-06-11 21:32:10'),
(4, 'Budi', 'budi@gmail.com', '$2y$10$clc2qePr6hx7HOlUbHscCeeQi.RTXDbZGmgi9iUD9u/Ek1JG3EsBi', '123', 'asd', 'buyer', 'active', '2026-06-11 20:32:41', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_activity_logs_user` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_complaints_transaction` (`transaction_id`),
  ADD KEY `fk_complaints_user` (`user_id`);

--
-- Indexes for table `escrow_logs`
--
ALTER TABLE `escrow_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_escrow_transaction` (`transaction_id`),
  ADD KEY `fk_escrow_admin` (`handled_by`);

--
-- Indexes for table `negotiations`
--
ALTER TABLE `negotiations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_negotiations_product` (`product_id`),
  ADD KEY `fk_negotiations_buyer` (`buyer_id`),
  ADD KEY `fk_negotiations_seller` (`seller_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_payments_transaction` (`transaction_id`),
  ADD KEY `fk_payments_admin` (`verified_by`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_seller` (`seller_id`),
  ADD KEY `fk_products_category` (`category_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_product_images_product` (`product_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_code` (`transaction_code`),
  ADD KEY `fk_transactions_product` (`product_id`),
  ADD KEY `fk_transactions_buyer` (`buyer_id`),
  ADD KEY `fk_transactions_seller` (`seller_id`),
  ADD KEY `fk_transactions_negotiation` (`negotiation_id`);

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
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `escrow_logs`
--
ALTER TABLE `escrow_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `negotiations`
--
ALTER TABLE `negotiations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `fk_complaints_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_complaints_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `escrow_logs`
--
ALTER TABLE `escrow_logs`
  ADD CONSTRAINT `fk_escrow_admin` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_escrow_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `negotiations`
--
ALTER TABLE `negotiations`
  ADD CONSTRAINT `fk_negotiations_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_negotiations_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_negotiations_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_admin` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_payments_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `fk_products_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transactions_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_transactions_negotiation` FOREIGN KEY (`negotiation_id`) REFERENCES `negotiations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transactions_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_transactions_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
