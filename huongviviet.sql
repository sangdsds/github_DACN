-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1:3306
-- Thời gian đã tạo: Th12 11, 2025 lúc 02:08 PM
-- Phiên bản máy phục vụ: 9.1.0
-- Phiên bản PHP: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `huongviviet`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `slug`, `name`, `created_at`) VALUES
(1, 'dinner', 'Bữa Tối', '2025-11-30 12:41:40'),
(2, 'appetizers', 'Khai Vị', '2025-11-30 12:41:40'),
(3, 'snacks', 'Ăn Vặt', '2025-11-30 12:41:40'),
(4, 'desserts', 'Tráng Miệng', '2025-11-30 12:41:40');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chat_messages`
--

DROP TABLE IF EXISTS `chat_messages`;
CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sender` enum('user','bot','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `customer_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `total_amount` decimal(15,0) DEFAULT NULL,
  `status` enum('pending','confirmed','completed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `customer_phone`, `customer_email`, `customer_address`, `total_amount`, `status`, `created_at`) VALUES
(1, 3, 'sa', '0963652342', 'test@example.com1', 'sấ', 410000, 'pending', '2025-12-11 12:55:16'),
(2, 3, 'sa', '0963652342', 'test@example.com1', 'sấ', 225000, 'pending', '2025-12-11 12:58:42'),
(3, 3, 'sa', '0963652342', 'test@example.com1', '180 Cao Lỗ', 225000, 'pending', '2025-12-11 12:58:51'),
(4, 3, 'sa', '0963652342', 'test@example.com1', 'sấ', 225000, 'pending', '2025-12-11 13:01:55'),
(5, 3, 'sa', '0963652342', 'test@example.com1', '180 Cao Lỗ', 160000, 'pending', '2025-12-11 13:03:18'),
(6, 3, 'sa', '0963652342', 'test@example.com1', '180 Cao Lỗ', 265000, 'pending', '2025-12-11 13:04:07'),
(7, 3, 'sa', '0963652342', 'test@example.com1', '21', 225000, 'pending', '2025-12-11 13:06:51');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_items`
--

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int DEFAULT NULL,
  `product_id` int DEFAULT NULL,
  `quantity` int NOT NULL,
  `price_at_time` decimal(10,0) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price_at_time`) VALUES
(1, 1, 1, 1, 250000),
(2, 1, 2, 1, 160000),
(3, 4, 2, 1, 160000),
(4, 4, 3, 1, 65000),
(5, 5, 2, 1, 160000),
(6, 6, 2, 1, 160000),
(7, 6, 5, 1, 105000),
(8, 7, 2, 1, 160000),
(9, 7, 3, 1, 65000);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,0) NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `image_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_slug` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_slug` (`category_slug`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `description`, `image_url`, `category_slug`, `created_at`) VALUES
(1, 'Phở Bò Wagyu', 250000, 'Sự kết hợp giữa truyền thống và bò Wagyu thượng hạng.', '../img/monan_693ab71344af4.png', 'dinner', '2025-11-30 12:41:41'),
(2, 'Nem Rán Hà Nội', 160000, 'Vỏ giòn rụm, nhân thịt mộc nhĩ đậm đà.', '../img/monan_693ab70a1d21f.webp', 'appetizers', '2025-11-30 12:41:41'),
(3, 'Chè Sen Long Nhãn', 65000, 'Vị ngọt thanh tao, giải nhiệt mùa hè.', '../img/monan_693ab6f749c99.png', 'desserts', '2025-11-30 12:41:41'),
(4, 'Gỏi Cuốn Tôm', 100000, 'Tôm tươi, rau sống, chấm mắm nêm.', '../img/monan_693ab6ecd92f6.jpg', 'appetizers', '2025-11-30 12:41:41'),
(5, 'Bò Kho Bánh Mì', 105000, 'Bò hầm mềm nhừ, sốt vang đỏ thơm lừng.', '../img/monan_693ab6e3a148f.jpg', 'dinner', '2025-11-30 12:41:41'),
(6, 'Bánh Flan Caramel', 95000, 'Béo ngậy trứng gà, sốt caramel đắng nhẹ.', '../img/monan_693ab6dbeeac5.jpg', 'desserts', '2025-11-30 12:41:41'),
(7, 'Khoai Tây Lắc Phô Mai', 55000, 'Giòn tan, phủ lớp phô mai thơm nức.', '../img/monan_693ab6d449b37.jpg', 'snacks', '2025-11-30 12:41:41'),
(8, 'Cơm Tấm Sườn Cốt Lết', 105000, 'Sườn nướng than hoa mật ong.', '../img/monan_693ab5f2dfd52.webp', 'dinner', '2025-11-30 12:41:41');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `reviews`
--

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `product_id` int NOT NULL,
  `rating` tinyint NOT NULL DEFAULT '5',
  `comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `role` enum('admin','customer') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'customer',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_deleted` tinyint DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `phone`, `address`, `role`, `created_at`, `is_deleted`) VALUES
(5, 'admin', '$2y$12$.X.T8IfoBrsXxnpo69ayi.YE9VD5bgTPMcBrW65SzlGSQ9DcUKi1.', 'admin@vinafood.com', 'sang', NULL, NULL, 'admin', '2025-12-11 12:10:15', 0),
(3, 'test@example.com1', '$2y$12$CFvi6DGs8KjHoNVGb0um1expk3YBySoyp1msMmPP.izzuXMKYSwnq', 'test@example.com', '', NULL, NULL, 'customer', '2025-12-01 12:46:49', 0);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
