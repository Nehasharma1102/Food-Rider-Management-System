-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2026 at 04:09 PM
-- Server version: 8.0.46
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fooddeliverydb`
--

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `address` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `name`, `phone`, `address`, `created_at`) VALUES
(1, 'Rahul Sharma', '9876543210', 'Nanded', '2026-11-17 14:04:33'),
(2, 'Priya Patil', '9876543211', 'Vazirabad, Nanded', '2026-11-17 14:04:33'),
(3, 'Amit Verma', '9876543212', 'CIDCO, Nanded', '2026-11-17 14:04:33'),
(4, 'Sneha Joshi', '9876543213', 'Shivaji Nagar, Nanded', '2026-11-17 14:04:33'),
(5, 'Rohan Deshmukh', '9876543214', 'Taroda, Nanded', '2026-11-17 14:04:33');

-- --------------------------------------------------------

--
-- Table structure for table `deliveries`
--

CREATE TABLE `deliveries` (
  `delivery_id` int NOT NULL,
  `order_id` int NOT NULL,
  `rider_id` int DEFAULT NULL,
  `delivery_fee` decimal(10,2) DEFAULT '0.00',
  `status` enum('ASSIGNED','PICKED_UP','OUT_FOR_DELIVERY','DELIVERED','CANCELLED') DEFAULT 'ASSIGNED',
  `assigned_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `picked_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `deliveries`
--

INSERT INTO `deliveries` (`delivery_id`, `order_id`, `rider_id`, `delivery_fee`, `status`, `assigned_at`, `picked_at`, `delivered_at`) VALUES
(1, 1, 5, 40.00, 'DELIVERED', '2026-11-17 20:11:05', '2026-11-17 20:13:02', '2026-11-17 20:13:21'),
(2, 2, 2, 40.00, 'DELIVERED', '2026-11-17 20:20:30', '2026-11-17 20:21:38', '2026-11-17 20:22:42'),
(3, 3, 5, 40.00, 'ASSIGNED', '2026-11-18 14:30:45', NULL, NULL),
(4, 4, 4, 40.00, 'ASSIGNED', '2026-11-18 14:34:39', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `item_id` int NOT NULL,
  `restaurant_id` int NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`item_id`, `restaurant_id`, `item_name`, `price`) VALUES
(1, 1, 'Veg Biryani', 150.00),
(2, 1, 'Paneer Masala', 180.00),
(3, 2, 'Chicken Biryani', 220.00),
(4, 2, 'Veg Thali', 130.00),
(5, 3, 'Margherita Pizza', 199.00),
(6, 3, 'Farmhouse Pizza', 299.00),
(7, 4, 'Veg Burger', 99.00),
(8, 4, 'Cheese Burger', 149.00);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `restaurant_id` int NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('PLACED','ASSIGNED','OUT_FOR_DELIVERY','DELIVERED','CANCELLED') DEFAULT 'PLACED',
  `order_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `customer_id`, `restaurant_id`, `total_amount`, `status`, `order_date`) VALUES
(1, 5, 3, 340.00, 'DELIVERED', '2026-11-17 14:40:21'),
(2, 4, 3, 999.00, 'DELIVERED', '2026-11-17 14:49:41'),
(3, 5, 4, 70.00, 'ASSIGNED', '2026-11-18 09:00:12'),
(4, 3, 3, 340.00, 'ASSIGNED', '2026-11-18 09:04:06');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int NOT NULL,
  `order_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('CASH','UPI','CARD') DEFAULT 'UPI',
  `payment_status` enum('PENDING','PAID','FAILED','REFUNDED') DEFAULT 'PENDING',
  `payment_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `order_id`, `amount`, `payment_method`, `payment_status`, `payment_date`) VALUES
(1, 1, 340.00, 'UPI', 'PENDING', '2026-11-17 14:40:21'),
(2, 2, 999.00, 'UPI', 'PENDING', '2026-11-17 14:49:41'),
(3, 3, 70.00, 'UPI', 'PENDING', '2026-11-18 09:00:12'),
(4, 4, 340.00, 'UPI', 'PENDING', '2026-11-18 09:04:06');

-- --------------------------------------------------------

--
-- Table structure for table `restaurants`
--

CREATE TABLE `restaurants` (
  `restaurant_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `restaurants`
--

INSERT INTO `restaurants` (`restaurant_id`, `name`, `phone`, `address`) VALUES
(1, 'Food Palace', '9123456780', 'Vazirabad, Nanded'),
(2, 'Spice Hub', '9123456781', 'CIDCO, Nanded'),
(3, 'Pizza Corner', '9123456782', 'Shivaji Nagar, Nanded'),
(4, 'Burger House', '9123456783', 'Taroda, Nanded');

-- --------------------------------------------------------

--
-- Table structure for table `riders`
--

CREATE TABLE `riders` (
  `rider_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `vehicle` varchar(50) DEFAULT NULL,
  `vehicle_number` varchar(30) DEFAULT NULL,
  `status` enum('AVAILABLE','BUSY','INACTIVE') DEFAULT 'AVAILABLE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `riders`
--

INSERT INTO `riders` (`rider_id`, `name`, `phone`, `vehicle`, `vehicle_number`, `status`) VALUES
(1, 'Aman Khan', '9000000001', 'Bike', 'MH-26-AB-1234', 'AVAILABLE'),
(2, 'Ravi More', '9000000002', 'Bike', 'MH-26-CD-2345', 'AVAILABLE'),
(3, 'Sahil Patil', '9000000003', 'Scooter', 'MH-26-EF-3456', 'AVAILABLE'),
(4, 'Neeraj Singh', '9000000004', 'Bike', 'MH-26-GH-4567', 'BUSY'),
(5, 'Karan Jadhav', '9000000005', 'Scooter', 'MH-26-IJ-5678', 'BUSY'),
(6, 'omkar singh', '1234567895', 'Scooter', 'MH23456', 'AVAILABLE'),
(7, 'karan singh', '1234567890', 'Scooter', 'MH234567', 'AVAILABLE');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`);

--
-- Indexes for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`delivery_id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `rider_id` (`rider_id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `restaurant_id` (`restaurant_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `restaurant_id` (`restaurant_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `order_id` (`order_id`);

--
-- Indexes for table `restaurants`
--
ALTER TABLE `restaurants`
  ADD PRIMARY KEY (`restaurant_id`);

--
-- Indexes for table `riders`
--
ALTER TABLE `riders`
  ADD PRIMARY KEY (`rider_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `delivery_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `item_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `restaurants`
--
ALTER TABLE `restaurants`
  MODIFY `restaurant_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `riders`
--
ALTER TABLE `riders`
  MODIFY `rider_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `deliveries_ibfk_2` FOREIGN KEY (`rider_id`) REFERENCES `riders` (`rider_id`);

--
-- Constraints for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD CONSTRAINT `menu_items_ibfk_1` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`restaurant_id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`restaurant_id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
