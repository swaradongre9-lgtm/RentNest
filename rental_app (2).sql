-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2025 at 04:08 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rental_app`
--

-- --------------------------------------------------------

--
-- Table structure for table `bikes`
--

CREATE TABLE `bikes` (
  `Bikes` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bikes`
--

INSERT INTO `bikes` (`Bikes`) VALUES
(0),
(0);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Electronics', 'electronics'),
(2, 'Furniture', 'furniture'),
(3, 'Tools', 'tools'),
(4, 'Appliances', 'appliances'),
(5, 'Laptops', 'laptops');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `daily_rate`, `stock`, `image_url`, `created_at`) VALUES
(1, 5, 'HP Laptop', 'HP Laptop 15 inch, Core i5, 8GB RAM', 800.00, 3, 'assets/laptop.jpg', '2025-08-19 14:20:51'),
(2, 2, 'Sofa', '3-Seater Comfortable Sofa', 500.00, 2, 'assets/sofa.jpg', '2025-08-19 14:20:51'),
(3, 3, 'Drill', 'Bosch Electric Drill Machine', 200.00, 4, 'assets/drill.jpg', '2025-08-19 14:20:51'),
(4, 4, 'Mixer', 'Philips Mixer Grinder 750W', 150.00, 0, 'assets/mixer.jpg', '2025-08-19 14:20:51'),
(5, 1, 'Camera', 'Canon DSLR 24MP with lens kit', 1000.00, 5, 'assets/camera.jpg', '2025-08-19 14:20:51'),
(6, 2, 'Dining Table', '6-Seater Wooden Dining Table', 700.00, 1, 'assets/dining.jpg', '2025-08-19 14:20:51'),
(7, 3, 'Hammer Set', 'Heavy-duty hammer tool set', 100.00, 5, 'assets/hammer.jpg', '2025-08-19 14:20:51'),
(8, 4, 'Microwave Oven', 'Samsung 28L Convection Microwave', 300.00, 2, 'assets/microwave.jpg', '2025-08-19 14:20:51'),
(10, 2, '6 Seater Sofa Set', 'Wooden Sofa Set for Living Room Furniture 3+2+1 (Standard, Natural Teak Finish)', 1500.00, 1, 'assets/6seatersofa.jpg', '2025-09-20 14:24:02'),
(11, 1, 'Double Door Refrigerator', '2 Star Double Door Intellisense Inverter Technology and 17 Hours Cooling Retention, Crystal Black', 300.00, 3, 'assets/Double Door Refrigerator.jpg', '2025-09-20 18:18:17'),
(12, 5, 'Dell Laptop', 'Dell Laptop Powered by Windows 10,New thinner design,Optional infrared camera with Windows Hello,', 9000.00, 2, 'assets/Dell Laptop.jpg', '2025-09-20 18:28:58'),
(13, 4, 'Unique Fan', 'Palm Springs (122 cm Span, Black Metal Body, Rattan Wood Processed Dry Palm Tree Leaves) Ceiling Fan', 200.00, 1, 'assets/Fan.jpg', '2025-09-20 18:36:02'),
(14, 1, 'Antique Speaker', 'Hobipix Antique Classic Wooden Bluetooth Speaker FM Radio-Gramophone B6(Vintage)', 130.00, 1, 'assets/Antique Speaker.jpg', '2025-09-20 18:43:11'),
(15, 3, 'Hot Glue Gan', 'Standard Temperature 40 Watt Hot Melt Glue Gun with On/Off Switch', 180.00, 6, 'assets/Hot Glue Gun.jpg', '2025-09-20 18:53:12'),
(16, 5, 'Lenovo Laptop', 'Lenovo IdeaPad 3 Intel Celeron Dual Core N4020 - (4 GB/256 GB SSD/Windows 10 Home) 15IGL05 Thin and Light Laptop  (15.6 Inch, Platinum Grey, 1.7 kg, With MS Office)', 1900.00, 6, 'assets/Lenovo Laptop.jpg', '2025-09-20 19:00:37'),
(17, 2, 'Wooden Dining Table', 'Simple Modern Space Saving Storage Cabinet Kitchen Furniture Foldable Wooden Dining Table\r\n\r\n', 350.00, 2, 'assets/Wooden Dining Table.jpg', '2025-09-20 19:09:52');

-- --------------------------------------------------------

--
-- Table structure for table `rentals`
--

CREATE TABLE `rentals` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `renter_name` varchar(100) NOT NULL,
  `renter_phone` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `days` int(11) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rentals`
--

INSERT INTO `rentals` (`id`, `product_id`, `renter_name`, `renter_phone`, `start_date`, `end_date`, `days`, `daily_rate`, `total_amount`, `created_at`) VALUES
(1, 1, 'Rahul Sharma', '9876543210', '2025-08-10', '2025-08-12', 2, 800.00, 1600.00, '2025-08-19 14:22:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `created_at`) VALUES
(1, 'Swara Dongre', 'swaradongre9@gmail.com', '$2y$10$cuA/jyDwqDOouNEQVZuuEOgRN0NddZbGbiESZ3QcAOy3YVNjTB6c.', '2025-09-13 16:14:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `rentals`
--
ALTER TABLE `rentals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `rentals`
--
ALTER TABLE `rentals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rentals`
--
ALTER TABLE `rentals`
  ADD CONSTRAINT `rentals_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
