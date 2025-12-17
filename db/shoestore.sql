-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 17, 2025 at 11:59 AM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Create Database
-- --------------------------------------------------------

DROP DATABASE IF EXISTS `shoestore`;
CREATE DATABASE IF NOT EXISTS `shoestore` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `shoestore`;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shoestore`
--

-- --------------------------------------------------------

--
-- Table structure for table `banners`
--

DROP TABLE IF EXISTS `banners`;
CREATE TABLE IF NOT EXISTS `banners` (
  `id` int NOT NULL AUTO_INCREMENT,
  `position` int NOT NULL DEFAULT '1',
  `image_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_position` (`position`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banners`
--

INSERT INTO `banners` (`id`, `position`, `image_file`, `updated_at`) VALUES
(1, 1, 'banner.jpg', '2025-12-05 16:27:40'),
(2, 2, 'banner1.jpg', '2025-12-04 14:36:12'),
(3, 3, 'banner2.jpg', '2025-12-04 14:36:12');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

DROP TABLE IF EXISTS `cart_items`;
CREATE TABLE IF NOT EXISTS `cart_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `added_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_cart_product` (`product_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `shipping_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status_updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_order_user` (`user_id`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_history`
--

DROP TABLE IF EXISTS `order_history`;
CREATE TABLE IF NOT EXISTS `order_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `shipping_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `completed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `cancel_reason` text COLLATE utf8mb4_unicode_ci,
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` int DEFAULT NULL,
  `original_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_history_order` (`order_id`),
  KEY `user_id` (`user_id`),
  KEY `completed_at` (`completed_at`),
  KEY `idx_cancelled_at` (`cancelled_at`),
  KEY `idx_cancelled_by` (`cancelled_by`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_history`
--

INSERT INTO `order_history` (`id`, `order_id`, `user_id`, `total`, `status`, `shipping_address`, `completed_at`, `cancel_reason`, `cancelled_at`, `cancelled_by`, `original_status`) VALUES
(1, 4, 1, 1200000.00, 'completed', 'qqqqqqqqqq, Buôn Ma Thuột, Đắk Lắk || Tên: nguyễn đức quang | Email: quang@gmail.com | SĐT: 1111111111', '2025-12-11 07:52:40', NULL, NULL, NULL, NULL),
(2, 5, NULL, 1900000.00, 'cancelled', '1111, Buôn Ma Thuột, Đắk Lắk || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 08:00:20', 'sai size', '2025-12-11 18:27:16', 0, 'completed'),
(3, 6, 1, 1500000.00, 'completed', '1111, Thành phố Vĩnh Phúc, Vĩnh Phúc || Tên: nguyễn đức quang | Email: quang@gmail.com | SĐT: 1111111111', '2025-12-11 08:21:57', NULL, NULL, NULL, NULL),
(4, 7, NULL, 3100000.00, 'completed', '1111, Buôn Ma Thuột, Đắk Lắk || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 08:35:22', NULL, NULL, NULL, NULL),
(5, 8, NULL, 5200000.00, 'completed', '11, Buôn Ma Thuột, Đắk Lắk || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 08:59:30', NULL, NULL, NULL, NULL),
(6, 9, NULL, 4800000.00, 'completed', 'qqqqqqqqqq, Buôn Ma Thuột, Đắk Lắk || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 09:04:41', NULL, NULL, NULL, NULL),
(7, 10, NULL, 2100000.00, 'completed', '1111, Thành phố Cao Bằng, Cao Bằng || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 09:17:46', NULL, NULL, NULL, NULL),
(8, 11, NULL, 1700000.00, 'completed', '1111, Buôn Ma Thuột, Đắk Lắk || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 09:18:44', NULL, NULL, NULL, NULL),
(9, 12, NULL, 1700000.00, 'completed', '11, Sơn Trà, Đà Nẵng || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 09:23:22', NULL, NULL, NULL, NULL),
(10, 14, NULL, 2200000.00, 'cancelled', '11, Thành phố Bắc Kạn, Bắc Kạn || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 09:24:58', 'aa', '2025-12-11 18:23:55', 0, 'completed'),
(11, 15, NULL, 4875000.00, 'cancelled', '1111, Thành phố Điện Biên Phủ, Điện Biên || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-11 10:37:19', 'sản phẩm lỗi', '2025-12-11 18:23:08', 0, 'completed'),
(15, 20, NULL, 1500000.00, 'cancelled', 'aa, Thành phố Đắk Nông, Đắk Nông || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-12 06:42:09', 'sai số lượng', '2025-12-12 13:42:32', 0, 'completed'),
(16, 21, NULL, 1250000.00, 'completed', '11, Thành phố Điện Biên Phủ, Điện Biên || Tên: Administrator | Email: admin@gmail.com | SĐT: 1111111111', '2025-12-13 06:27:36', NULL, NULL, NULL, NULL),
(17, 22, 1, 4200000.00, 'completed', 'qqqq, Buôn Ma Thuột, Đắk Lắk || Tên: nguyễn đức quang | Email: quang@gmail.com | SĐT: 1111111111', '2025-12-13 06:27:43', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_history_items`
--

DROP TABLE IF EXISTS `order_history_items`;
CREATE TABLE IF NOT EXISTS `order_history_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `history_id` int NOT NULL,
  `product_id` int NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `size` varchar(20) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `history_id` (`history_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_history_items`
--

INSERT INTO `order_history_items` (`id`, `history_id`, `product_id`, `product_name`, `unit_price`, `quantity`, `size`, `subtotal`) VALUES
(1, 1, 3, 'Nike Air Force 1', 1200000.00, 1, '43', 1200000.00),
(2, 2, 95, 'Asics Gel-Evate', 1900000.00, 1, '43', 1900000.00),
(3, 3, 111, 'MLB Bold Monogram', 1500000.00, 1, '37', 1500000.00),
(4, 4, 128, 'MLB Bold Runner', 1550000.00, 1, '42', 1550000.00),
(5, 4, 128, 'MLB Bold Runner', 1550000.00, 1, '41', 1550000.00),
(6, 5, 42, 'Nike Phantom GT Elite', 5200000.00, 1, '36', 5200000.00),
(7, 6, 43, 'Nike Mercurial Superfly', 4800000.00, 1, '36', 4800000.00),
(8, 7, 88, 'New Balance 650R', 2100000.00, 1, '37', 2100000.00),
(9, 8, 59, 'Converse All Star Platform', 1700000.00, 1, '37', 1700000.00),
(10, 9, 60, 'Converse Pro Blaze Plus', 1700000.00, 1, '37', 1700000.00),
(11, 10, 102, 'Asics Gel-Netburner Ballistic', 2200000.00, 1, '36', 2200000.00),
(12, 11, 44, 'Nike ZoomX Vaporfly', 4875000.00, 1, '39', 4875000.00),
(16, 15, 111, 'MLB Bold Monogram', 1500000.00, 1, '35', 1500000.00),
(17, 16, 117, 'MLB Lifestyle', 1250000.00, 1, '35', 1250000.00),
(18, 17, 84, 'New Balance 990', 4200000.00, 1, '36', 4200000.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `product_id` int NOT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `size` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_orderitem_product` (`product_id`),
  KEY `order_id` (`order_id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `original_price` decimal(12,2) DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '',
  `category` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '',
  `stock` int DEFAULT '0',
  `sizes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'JSON: {"35":5,"36":3,...}',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `brand` (`brand`),
  KEY `category` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `original_price`, `description`, `image`, `brand`, `category`, `stock`, `sizes`, `created_at`) VALUES
(1, 'Converse 05 Cao Đen REP', 220000.00, 500000.00, 'Giày Converse rep cao cổ màu đen', '1764861308_Converse_05_Cao___en_REP.jpg', 'Converse', 'Nam', 0, '{\"35\":5,\"36\":5,\"37\":5,\"38\":5,\"39\":5,\"40\":5,\"41\":5,\"42\":5,\"43\":5}', '2025-12-04 14:36:12'),
(2, 'Converse 05 Thấp Đen REP', 220000.00, 500000.00, 'Giày Converse rep thấp cổ màu đen', '1764861326_Converse_05_Th___p___en_REP.jpg', 'Converse', 'Nữ', 0, '{\"35\":8,\"36\":8,\"37\":8,\"38\":8,\"39\":8}', '2025-12-04 14:36:12'),
(3, 'Nike Air Force 1', 1200000.00, 2500000.00, 'Giày Nike Air Force 1 chính hãng', '1764861357_Nike_Air_Force_1.jpg', 'Nike', 'Nam', 20, '{\"37\":3,\"38\":3,\"39\":3,\"40\":3,\"41\":3,\"42\":3,\"43\":2}', '2025-12-04 14:36:12'),
(4, 'Adidas Ultraboost', 1500000.00, 3000000.00, 'Giày Adidas Ultraboost cao cấp', '1764861375_Adidas_Ultraboost.jpg', 'Adidas', 'Nữ', 0, '{\"35\":4,\"36\":4,\"37\":4,\"38\":4,\"39\":4,\"40\":4}', '2025-12-04 14:36:12'),
(5, 'New Balance 574', 900000.00, 1800000.00, 'Giày New Balance 574 classic', '1764861398_New_Balance_574.jpg', 'New Balance', 'Nam', 0, '{\"36\":5,\"37\":5,\"38\":5,\"39\":5,\"40\":5,\"41\":5,\"42\":5}', '2025-12-04 14:36:12'),
(6, 'Asics Gel Lyte', 800000.00, 1600000.00, 'Giày Asics Gel Lyte sneaker', '1764861415_Asics_Gel_Lyte.jpg', 'Asics', 'Nữ', 0, '{\"35\":4,\"36\":4,\"37\":4,\"38\":4,\"39\":4,\"40\":4}', '2025-12-04 14:36:12'),
(7, 'MLB Sneaker', 550000.00, 1200000.00, 'Giày MLB thể thao', '1764861488_MLB_Sneaker.webp', 'MLB', 'Nam', 0, '{\"36\":6,\"37\":6,\"38\":6,\"39\":6,\"40\":6,\"41\":6,\"42\":6,\"43\":6}', '2025-12-04 14:36:12'),
(8, 'Converse All Star Pink', 250000.00, 600000.00, 'Giày Converse All Star màu hồng', '1764861506_Converse_All_Star_Pink.webp', 'Converse', 'Nữ', 0, '{\"35\":5,\"36\":5,\"37\":5,\"38\":5,\"39\":5,\"40\":5}', '2025-12-04 14:36:12'),
(9, 'Adidas Ultra Boost 22', 3500000.00, NULL, 'Giày chạy bộ cao cấp với công nghệ Boost', '1765441278_Adidas_Ultra_Boost_22.jpg', 'Adidas', 'Nam', 0, NULL, '2025-12-04 14:36:12'),
(10, 'Adidas Stan Smith', 1800000.00, NULL, 'Giày sneaker cổ điển từ Adidas', '1764861723_Adidas_Ultra_Boost_22.jpg', 'Adidas', '', 0, '{\"35\":3,\"36\":3,\"37\":34,\"39\":33,\"41\":3,\"42\":3}', '2025-12-04 14:36:12'),
(11, 'Adidas NMD R1', 2500000.00, NULL, 'Giày chạy bộ phong cách với NMD technology', '1764861742_Adidas_NMD_R1.jpg', 'Adidas', 'Nam', 0, '{\"36\":3,\"37\":3,\"38\":3,\"39\":3,\"40\":1,\"41\":3,\"42\":1}', '2025-12-04 14:36:12'),
(12, 'Adidas Superstar', 2000000.00, NULL, 'Giày sneaker huyền thoại Superstar', '1764861764_Adidas_Superstar.jpg', 'Adidas', '', 0, '{\"36\":3,\"37\":32,\"39\":23,\"40\":3,\"41\":3,\"42\":3}', '2025-12-04 14:36:12'),
(13, 'Adidas Yeezy 350 V2', 8500000.00, NULL, 'Giày Yeezy cao cấp collaboration', '1764861787_Adidas_Yeezy_350_V2.jpg', 'Adidas', 'Nam', 0, '{\"36\":13,\"37\":3,\"38\":3,\"40\":3,\"42\":30}', '2025-12-04 14:36:12'),
(14, 'Adidas Gazelle', 1900000.00, NULL, 'Giày sneaker retro Gazelle', '1764861807_Adidas_Gazelle.jpg', 'Adidas', 'Nữ', 0, '{\"35\":3,\"36\":213,\"37\":2,\"38\":2,\"40\":2}', '2025-12-04 14:36:12'),
(15, 'Adidas ZX 500', 1500000.00, NULL, 'Giày chạy bộ ZX 500 kinh điển', '1764861828_Adidas_ZX_500.jpg', 'Adidas', '', 0, '{\"36\":4,\"38\":4,\"40\":40,\"42\":40}', '2025-12-04 14:36:12'),
(16, 'Adidas EQT Support 93/17', 2800000.00, NULL, 'Giày chạy bộ EQT phiên bản 93/17', '1764861872_Adidas_EQT_Support_93.jpg', 'Adidas', '', 0, '{\"36\":4,\"37\":2,\"38\":24,\"40\":20,\"41\":440}', '2025-12-04 14:36:12'),
(17, 'Adidas Tubular Shadow', 2200000.00, NULL, 'Giày sneaker Tubular với thiết kế độc đáo', '1764861900_Adidas_Tubular_Shadow.jpg', 'Adidas', 'Nam', 0, NULL, '2025-12-04 14:36:12'),
(18, 'Adidas AlphaBounce Beyond', 2600000.00, NULL, 'Giày chạy bộ với công nghệ AlphaBounce', '1764862066_Adidas_AlphaBounce_Beyond.jpg', 'Adidas', '', 0, '{\"38\":1}', '2025-12-04 14:36:12'),
(19, 'Adidas Forum 84 High', 2400000.00, NULL, 'Giày bóng rổ classic Forum', '1764862085_Adidas_Forum_84_High.jpg', 'Adidas', '', 0, '{\"37\":3,\"40\":3}', '2025-12-04 14:36:12'),
(20, 'Adidas Dame 8', 3200000.00, NULL, 'Giày bóng rổ Dame 8 của Damian Lillard', '1764862102_Adidas_Dame_8.jpg', 'Adidas', '', 0, NULL, '2025-12-04 14:36:12'),
(21, 'Adidas Predator Freak', 4500000.00, NULL, 'Giày đá bóng Predator cao cấp', '1764862125_Adidas_Predator_Freak.jpg', 'Adidas', 'Nam', 0, '{\"37\":4,\"38\":4}', '2025-12-04 14:36:12'),
(22, 'Adidas Copa Sense', 3800000.00, NULL, 'Giày đá bóng Copa Sense', '1764862173_Adidas_Copa_Sense.jpg', 'Adidas', 'Nam', 0, '{\"36\":4,\"40\":40,\"41\":40,\"42\":4}', '2025-12-04 14:36:12'),
(23, 'Adidas Terrex Swift R3', 2900000.00, NULL, 'Giày leo núi Terrex Swift R3', '1764862196_Adidas_Terrex_Swift_R3.jpg', 'Adidas', '', 0, '{\"37\":4,\"38\":12,\"39\":4,\"40\":4,\"41\":2}', '2025-12-04 14:36:12'),
(24, 'Adidas Alphabounce+ Parley', 2700000.00, NULL, 'Giày chạy bộ eco-friendly', '1764862028_Adidas_Alphabounce__Parley.jpg', 'Adidas', 'Nam', 0, NULL, '2025-12-04 14:36:12'),
(25, 'Adidas NMD TS1 Primeknit', 2900000.00, NULL, 'Giày NMD TS1 với Primeknit', '1764862153_Adidas_NMD_TS1_Primeknit.jpg', 'Adidas', '', 0, NULL, '2025-12-04 14:36:12'),
(26, 'Adidas Torsion ZX 8000', 2100000.00, NULL, 'Giày chạy bộ retro Torsion ZX 8000', '1764862211_Adidas_Torsion_ZX_8000.jpg', 'Adidas', '', 0, NULL, '2025-12-04 14:36:12'),
(27, 'Adidas Rivalry Low', 1700000.00, NULL, 'Giày sneaker Rivalry với thiết kế cổ điển', '1764862230_Adidas_Rivalry_Low.jpg', 'Adidas', 'Nữ', 0, '{\"36\":3,\"37\":3,\"38\":3}', '2025-12-04 14:36:12'),
(28, 'Adidas Hoops 3.0', 1900000.00, NULL, 'Giày bóng rổ Hoops 3.0 giá rẻ', '1764862252_Adidas_Hoops_3.0.jpg', 'Adidas', '', 0, '{\"37\":40,\"39\":40,\"40\":4}', '2025-12-04 14:36:12'),
(29, 'Nike Air Max 90', 2800000.00, NULL, 'Giày chạy bộ huyền thoại Air Max 90', '1764862278_Nike_Air_Max_90.jpg', 'Nike', '', 0, '{\"37\":3,\"39\":4,\"40\":3,\"41\":3}', '2025-12-04 14:36:12'),
(30, 'Nike Air Force 11', 1900000.00, NULL, 'Giày sneaker cổ điển Air Force 1', '1764862317_Nike_Air_Force_11.jpg', 'Nike', '', 0, NULL, '2025-12-04 14:36:12'),
(31, 'Nike Jordan 1 Retro High', 6500000.00, NULL, 'Giày bóng rổ huyền thoại Jordan 1', '1764862335_Nike_Jordan_1_Retro_High.jpg', 'Nike', 'Nam', 0, '{\"36\":14,\"38\":40}', '2025-12-04 14:36:12'),
(32, 'Nike React Infinity Run', 3200000.00, NULL, 'Giày chạy bộ React Infinity cao cấp', '1764862367_Nike_React_Infinity_Run.jpg', 'Nike', 'Nữ', 0, '{\"36\":2,\"37\":40,\"38\":20}', '2025-12-04 14:36:12'),
(33, 'Nike LeBron Witness 7', 3800000.00, NULL, 'Giày bóng rổ LeBron Witness 7', '1764862442_Nike_LeBron_Witness_7.jpg', 'Nike', 'Nữ', 0, '{\"35\":3,\"36\":3,\"37\":3}', '2025-12-04 14:36:12'),
(34, 'Nike Blazer Mid 77', 2000000.00, NULL, 'Giày sneaker retro Blazer Mid', '1764862458_Nike_Blazer_Mid_77.jpg', 'Nike', 'Nam', 0, NULL, '2025-12-04 14:36:12'),
(35, 'Nike Cortez', 1800000.00, NULL, 'Giày sneaker cổ điển Cortez', '1764862580_Nike_Cortez.jpg', 'Nike', 'Nam', 0, '{\"36\":2,\"37\":2,\"38\":2,\"39\":2,\"41\":12}', '2025-12-04 14:36:12'),
(36, 'Nike Vaporfly Next%', 8000000.00, NULL, 'Giày chạy bộ racing cao cấp', '1764862598_Nike_Vaporfly_Next_.jpg', 'Nike', 'Nam', 0, '{\"38\":2,\"39\":22,\"41\":20}', '2025-12-04 14:36:12'),
(37, 'Nike Revolution 6', 1200000.00, NULL, 'Giày chạy bộ giá rẻ Revolution 6', '1764862621_Nike_Revolution_6.jpg', 'Nike', '', 0, '{\"36\":2,\"37\":20,\"39\":2,\"40\":2,\"42\":2,\"43\":2}', '2025-12-04 14:36:12'),
(38, 'Nike PG 6', 3500000.00, NULL, 'Giày bóng rổ Paul George PG 6', '1764862660_Nike_PG_6.jpg', 'Nike', '', 3148, '{\"37\":13,\"38\":1,\"39\":1,\"41\":3130,\"42\":3}', '2025-12-04 14:36:12'),
(39, 'Nike Kyrie 8', 3400000.00, NULL, 'Giày bóng rổ Kyrie Irving 8', '1764862051_Nike_Kyrie_8.jpg', 'Nike', 'Nam', 0, NULL, '2025-12-04 14:36:12'),
(40, 'Nike Waffle Trainer 2', 1600000.00, NULL, 'Giày sneaker retro Waffle Trainer', '1764862641_Nike_Waffle_Trainer_2.jpg', 'Nike', 'Nam', 0, '{\"37\":22,\"38\":12,\"39\":2,\"41\":20}', '2025-12-04 14:36:12'),
(41, 'Nike SB Dunk Low Pro', 2200000.00, NULL, 'Giày trượt ván SB Dunk Low', '1764862685_Nike_SB_Dunk_Low_Pro.webp', 'Nike', '', 0, '{\"36\":3,\"37\":3,\"38\":3,\"41\":2}', '2025-12-04 14:36:12'),
(42, 'Nike Phantom GT Elite', 5200000.00, NULL, 'Giày đá bóng Phantom GT Elite', '1764862707_Nike_Phantom_GT_Elite.jpg', 'Nike', 'Nam', 8, '{\"35\":1,\"36\":1,\"37\":2,\"41\":3,\"42\":1}', '2025-12-04 14:36:12'),
(43, 'Nike Mercurial Superfly', 4800000.00, NULL, 'Giày đá bóng Mercurial Superfly', '1764862725_Nike_Mercurial_Superfly.jpg', 'Nike', 'Nam', 17, '{\"36\":1,\"37\":2,\"38\":12,\"40\":2}', '2025-12-04 14:36:12'),
(44, 'Nike ZoomX Vaporfly', 7500000.00, NULL, 'Giày chạy bộ racing ZoomX', '1764862744_Nike_ZoomX_Vaporfly.jpg', 'Nike', '', 58, '{\"36\":12,\"37\":20,\"39\":20,\"40\":3,\"42\":3}', '2025-12-04 14:36:12'),
(45, 'Nike Winflo 10', 1400000.00, NULL, 'Giày chạy bộ Winflo 10', '1764862009_Nike_Winflo_10.jpg', 'Nike', '', 0, NULL, '2025-12-04 14:36:12'),
(46, 'Nike Pico 5', 800000.00, NULL, 'Giày thể thao Pico 5 giá rẻ', '1764862763_Nike_Pico_5.jpg', 'Nike', 'Nữ', 32, '{\"35\":2,\"37\":3,\"38\":28}', '2025-12-04 14:36:12'),
(47, 'Nike Metcon 8', 2700000.00, NULL, 'Giày tập luyện Metcon 8', '1764862789_Nike_Metcon_8.jpg', 'Nike', 'Nam', 80, '{\"37\":20,\"38\":3,\"39\":1,\"41\":26,\"42\":30}', '2025-12-04 14:36:12'),
(48, 'Nike Court Borough Low', 1500000.00, NULL, 'Giày sneaker Court Borough Low', '1764862809_Nike_Court_Borough_Low.jpg', 'Nike', 'Nam', 0, '{\"37\":2,\"38\":2,\"39\":2}', '2025-12-04 14:36:12'),
(49, 'Converse Chuck Taylor All Star', 1200000.00, NULL, 'Giày sneaker cổ điển Chuck Taylor', '1764862827_Converse_Chuck_Taylor_All_Star.webp', 'Converse', '', 0, NULL, '2025-12-04 14:36:12'),
(50, 'Converse Chuck Taylor High Top', 1300000.00, NULL, 'Giày Chuck Taylor cổ cao', '1764861936_Converse_Chuck_Taylor_High_Top.webp', 'Converse', '', 0, NULL, '2025-12-04 14:36:12'),
(51, 'Converse Chuck 70s', 1500000.00, NULL, 'Giày Chuck 70s phiên bản retro', '1764862853_Converse_Chuck_70s.webp', 'Converse', 'Nữ', 0, '{\"35\":2,\"36\":2,\"37\":20}', '2025-12-04 14:36:12'),
(52, 'Converse One Star', 1100000.00, NULL, 'Giày sneaker One Star cổ điển', '1764862872_Converse_One_Star.webp', 'Converse', '', 0, '{\"36\":2,\"37\":2,\"38\":1,\"40\":20,\"41\":13}', '2025-12-04 14:36:12'),
(53, 'Converse Jack Purcell', 1400000.00, NULL, 'Giày sneaker Jack Purcell', '1764862889_Converse_Jack_Purcell.webp', 'Converse', '', 0, '{\"39\":20,\"40\":2}', '2025-12-04 14:36:12'),
(54, 'Converse CTAS CX High', 1600000.00, NULL, 'Giày Chuck Taylor CX phiên bản cao', '1764862908_Converse_CTAS_CX_High.webp', 'Converse', 'Nữ', 0, '{\"35\":2,\"36\":2,\"37\":1}', '2025-12-04 14:36:12'),
(55, 'Converse Run Star Hike', 2000000.00, NULL, 'Giày hiking-inspired Run Star', '1764862926_Converse_Run_Star_Hike.webp', 'Converse', '', 0, '{\"35\":2,\"37\":2,\"39\":2,\"40\":120,\"42\":2}', '2025-12-04 14:36:12'),
(56, 'Converse Dr. J Pro', 1800000.00, NULL, 'Giày bóng rổ Dr. J Pro', '1764862942_Converse_Dr._J_Pro.jpg', 'Converse', 'Nam', 0, '{\"38\":2,\"39\":2,\"41\":20}', '2025-12-04 14:36:12'),
(57, 'Converse ERX 260', 1900000.00, NULL, 'Giày bóng rổ ERX 260 vintage', '1764862963_Converse_ERX_260.webp', 'Converse', 'Nam', 0, '{\"36\":2,\"38\":2,\"40\":2,\"42\":20}', '2025-12-04 14:36:12'),
(58, 'Converse Breakpoint', 1000000.00, NULL, 'Giày sneaker Breakpoint giá rẻ', '1764861983_Converse_Breakpoint.jpg', 'Converse', '', 0, NULL, '2025-12-04 14:36:12'),
(59, 'Converse All Star Platform', 1700000.00, NULL, 'Giày sneaker All Star lên đế', '1764863295_Converse_All_Star_Platform.webp', 'Converse', '', 9, '{\"36\":2,\"37\":1,\"38\":3,\"40\":3}', '2025-12-04 14:36:12'),
(60, 'Converse Pro Blaze Plus', 1700000.00, NULL, 'Giày bóng rổ Pro Blaze Plus', '1764863313_Converse_Pro_Blaze_Plus.webp', 'Converse', '', 21, '{\"36\":2,\"37\":2,\"38\":13,\"40\":1,\"41\":3}', '2025-12-04 14:36:12'),
(61, 'Converse Louie Lopez Pro', 1600000.00, NULL, 'Giày trượt ván Louie Lopez Pro', '1764863327_Converse_Louie_Lopez_Pro.webp', 'Converse', '', 0, NULL, '2025-12-04 14:36:12'),
(62, 'Converse Poorman Weapon', 1500000.00, NULL, 'Giày bóng rổ Poorman Weapon vintage', '1764863345_Converse_Poorman_Weapon.jpg', 'Converse', 'Nam', 0, '{\"36\":1,\"37\":2,\"38\":3,\"40\":3,\"41\":2}', '2025-12-04 14:36:12'),
(63, 'Converse Chuck Taylor X70 Hi', 1800000.00, NULL, 'Giày Chuck Taylor X70 cổ cao', '1764863363_Converse_Chuck_Taylor_X70_Hi.webp', 'Converse', 'Nữ', 0, '{\"36\":20,\"37\":2,\"38\":1}', '2025-12-04 14:36:12'),
(64, 'Converse Star Player 76', 1200000.00, NULL, 'Giày sneaker Star Player 76', '1764863394_Converse_Star_Player_76.webp', 'Converse', '', 0, '{\"36\":12,\"37\":3,\"38\":1,\"39\":3,\"41\":1}', '2025-12-04 14:36:12'),
(65, 'Converse Chuck Taylor Move', 1100000.00, NULL, 'Giày Chuck Taylor Move', '1764863272_Converse_Chuck_Taylor_Move.webp', 'Converse', 'Nữ', 0, '{\"35\":3,\"38\":12,\"39\":2,\"40\":12,\"41\":12}', '2025-12-04 14:36:12'),
(66, 'Converse CTAS Lift Ox', 1500000.00, NULL, 'Giày CTAS Lift Ox với đế cao', '1764863251_Converse_CTAS_Lift_Ox.webp', 'Converse', '', 0, '{\"36\":2,\"37\":1,\"39\":2,\"41\":2,\"42\":3}', '2025-12-04 14:36:12'),
(67, 'Converse Thunderbolt 75 Ox', 1300000.00, NULL, 'Giày sneaker Thunderbolt 75', '1764863232_Converse_Thunderbolt_75_Ox.webp', 'Converse', 'Nam', 0, '{\"37\":10,\"38\":2,\"39\":2,\"41\":3}', '2025-12-04 14:36:12'),
(68, 'Converse Chuck Taylor Love Fearlessly', 1400000.00, NULL, 'Giày Chuck Taylor limited edition', '1764861970_Converse_Chuck_Taylor_Love_Fearlessly.jpg', 'Converse', 'Nữ', 0, NULL, '2025-12-04 14:36:12'),
(69, 'New Balance 990v5', 4500000.00, NULL, 'Giày chạy bộ cao cấp 990v5', '1764863213_New_Balance_990v5.jpg', 'New Balance', '', 0, '{\"36\":12,\"38\":2,\"39\":2,\"42\":20,\"43\":3}', '2025-12-04 14:36:12'),
(70, 'New Balance 574', 2000000.00, NULL, 'Giày chạy bộ cổ điển 574', '1764863192_New_Balance_574.jpg', 'New Balance', 'Nam', 0, '{\"35\":2,\"36\":2,\"37\":2,\"39\":2,\"42\":2}', '2025-12-04 14:36:12'),
(71, 'New Balance 327', 1800000.00, NULL, 'Giày sneaker retro 327', '1764863157_New_Balance_327.webp', 'New Balance', 'Nữ', 0, '{\"37\":2,\"38\":3,\"39\":1,\"40\":3}', '2025-12-04 14:36:12'),
(72, 'New Balance 550', 2200000.00, NULL, 'Giày bóng rổ retro 550', '1764863135_New_Balance_550.webp', 'New Balance', 'Nam', 0, '{\"37\":2,\"38\":2,\"40\":120,\"41\":2}', '2025-12-04 14:36:12'),
(73, 'New Balance Fresh Foam 1080v12', 3200000.00, NULL, 'Giày chạy bộ Fresh Foam 1080v12', '1764863053_New_Balance_Fresh_Foam_1080v12.jpg', 'New Balance', 'Nam', 0, '{\"36\":2,\"37\":3,\"39\":3,\"41\":3,\"42\":30,\"43\":2}', '2025-12-04 14:36:12'),
(74, 'New Balance 990v6', 4800000.00, NULL, 'Giày chạy bộ cao cấp 990v6', '1764863032_New_Balance_990v6.webp', 'New Balance', '', 0, '{\"36\":2,\"37\":12,\"38\":2,\"40\":2}', '2025-12-04 14:36:12'),
(75, 'New Balance 2002R', 2500000.00, NULL, 'Giày chạy bộ retro 2002R', '1764861954_New_Balance_2002R.jpg', 'New Balance', 'Nam', 0, NULL, '2025-12-04 14:36:12'),
(76, 'New Balance Hierro v7', 2600000.00, NULL, 'Giày leo núi Hierro v7', '1764863114_New_Balance_Hierro_v71.webp', 'New Balance', 'Nam', 0, '{\"36\":20,\"37\":2,\"39\":2,\"41\":30}', '2025-12-04 14:36:12'),
(77, 'New Balance 720', 2300000.00, NULL, 'Giày chạy bộ 720', '1764863013_New_Balance_720.webp', 'New Balance', 'Nam', 0, '{\"36\":2,\"37\":2,\"38\":1}', '2025-12-04 14:36:12'),
(78, 'New Balance 530', 1700000.00, NULL, 'Giày sneaker 530 kinh điển', '1764862996_New_Balance_530.webp', 'New Balance', '', 0, NULL, '2025-12-04 14:36:12'),
(79, 'New Balance 997', 2700000.00, NULL, 'Giày chạy bộ cao cấp 997', '1764862981_New_Balance_997.jpg', 'New Balance', '', 0, '{\"37\":2,\"39\":2,\"40\":2,\"41\":1}', '2025-12-04 14:36:12'),
(80, 'New Balance 996', 2400000.00, NULL, 'Giày chạy bộ 996', '1764862559_New_Balance_996.jpg', 'New Balance', 'Nam', 0, '{\"38\":3,\"39\":3,\"40\":1,\"42\":30}', '2025-12-04 14:36:12'),
(81, 'New Balance Kawhi', 3500000.00, NULL, 'Giày bóng rổ Kawhi Leonard', '1764862540_New_Balance_Kawhi.jpg', 'New Balance', '', 0, NULL, '2025-12-04 14:36:12'),
(82, 'New Balance Tekela Pro', 3800000.00, NULL, 'Giày đá bóng Tekela Pro', '1764862527_New_Balance_Tekela_Pro.jpg', 'New Balance', '', 0, NULL, '2025-12-04 14:36:12'),
(83, 'New Balance Tekela V4', 3600000.00, NULL, 'Giày đá bóng Tekela V4', '1764862510_New_Balance_Tekela_V4.jpg', 'New Balance', '', 0, '{\"36\":13,\"37\":3,\"38\":11,\"39\":3,\"42\":4}', '2025-12-04 14:36:12'),
(84, 'New Balance 990', 4200000.00, NULL, 'Giày chạy bộ 990 huyền thoại', '1764862492_New_Balance_990.jpg', 'New Balance', 'Nam', 9, '{\"36\":2,\"37\":3,\"38\":1,\"41\":3}', '2025-12-04 14:36:12'),
(85, 'New Balance 480', 1500000.00, NULL, 'Giày chạy bộ 480 giá rẻ', '1764862473_New_Balance_480.jpg', 'New Balance', '', 0, NULL, '2025-12-04 14:36:12'),
(86, 'New Balance 520', 1600000.00, NULL, 'Giày chạy bộ 520', '1764862422_New_Balance_520.jpg', 'New Balance', '', 0, NULL, '2025-12-04 14:36:12'),
(87, 'New Balance 373', 1400000.00, NULL, 'Giày sneaker 373', '1764862409_New_Balance_373.jpg', 'New Balance', '', 0, '{\"36\":3}', '2025-12-04 14:36:12'),
(88, 'New Balance 650R', 2100000.00, NULL, 'Giày sneaker 650R', '1764862393_New_Balance_650R.jpg', 'New Balance', '', 21, '{\"36\":4,\"37\":3,\"40\":2,\"41\":4,\"42\":4,\"43\":4}', '2025-12-04 14:36:12'),
(89, 'Asics Gel-Lyte III', 2200000.00, NULL, 'Giày chạy bộ retro Gel-Lyte III', '1764861916_Asics_Gel-Lyte_III.jpg', 'Asics', '', 0, NULL, '2025-12-04 14:36:12'),
(90, 'Asics Gel-Kayano 29', 3500000.00, NULL, 'Giày chạy bộ cao cấp Gel-Kayano 29', '1764861699_Asics_Gel-Kayano_29.jpg', 'Asics', 'Nữ', 0, '{\"35\":42,\"36\":20,\"37\":3,\"38\":4,\"39\":4}', '2025-12-04 14:36:12'),
(91, 'Asics Gel-Quantum 360', 2800000.00, NULL, 'Giày chạy bộ Gel-Quantum 360', '1764861678_Asics_Gel-Quantum_360.webp', 'Asics', '', 0, '{\"36\":4,\"38\":40,\"40\":40,\"41\":20,\"42\":40}', '2025-12-04 14:36:12'),
(92, 'Asics Noosa Tri 14', 2400000.00, NULL, 'Giày chạy bộ Noosa Tri 14', '1764861635_Asics_Noosa_Tri_14.jpg', 'Asics', 'Nam', 0, '{\"36\":14,\"37\":44,\"38\":14,\"39\":4,\"40\":4,\"41\":4,\"42\":4,\"43\":4}', '2025-12-04 14:36:12'),
(93, 'Asics Gel-Contend 7', 1800000.00, NULL, 'Giày chạy bộ Gel-Contend 7', '1764861614_Asics_Gel-Contend_7.jpg', 'Asics', 'Nữ', 0, '{\"35\":4,\"36\":2,\"37\":24,\"38\":4,\"39\":2}', '2025-12-04 14:36:12'),
(94, 'Asics Gel-Nimbus 24', 3800000.00, NULL, 'Giày chạy bộ cao cấp Gel-Nimbus 24', '1764861595_Asics_Gel-Nimbus_24.jpg', 'Asics', 'Nam', 0, '{\"36\":5,\"37\":5,\"38\":5,\"40\":5,\"41\":15}', '2025-12-04 14:36:12'),
(95, 'Asics Gel-Evate', 1900000.00, NULL, 'Giày chạy bộ Gel-Evate', '1764861574_Asics_Gel-Evate.jpg', 'Asics', '', 70, '{\"35\":4,\"36\":4,\"37\":4,\"38\":4,\"39\":4,\"40\":4,\"41\":4,\"42\":40,\"43\":2}', '2025-12-04 14:36:12'),
(96, 'Asics Gel-Cumulus 24', 3200000.00, NULL, 'Giày chạy bộ Gel-Cumulus 24', '1764861552_Asics_Gel-Cumulus_24.jpg', 'Asics', 'Nữ', 0, '{\"35\":4,\"36\":40,\"38\":144,\"39\":40}', '2025-12-04 14:36:12'),
(97, 'Asics Gel-Sonoma 6', 2700000.00, NULL, 'Giày leo núi Gel-Sonoma 6', '1764861530_Asics_Gel-Sonoma_6.webp', 'Asics', 'Nam', 0, '{\"36\":4,\"37\":2,\"38\":40,\"39\":40,\"40\":124,\"41\":4,\"42\":4}', '2025-12-04 14:36:12'),
(98, 'Asics Gel-Lyte V', 2300000.00, NULL, 'Giày chạy bộ retro Gel-Lyte V', '1764861462_Asics_Gel-Lyte_V.jpg', 'Asics', '', 0, '{\"35\":4,\"36\":20,\"37\":4,\"38\":4,\"39\":412,\"40\":24,\"42\":14,\"43\":4}', '2025-12-04 14:36:12'),
(99, 'Asics Gel-Superion 2', 2600000.00, NULL, 'Giày chạy bộ Gel-Superion 2', '1764861438_Asics_Gel-Superion_2.jpg', 'Asics', 'Nữ', 0, '{\"35\":4,\"36\":4,\"37\":4,\"39\":24,\"40\":24,\"41\":4,\"42\":4,\"43\":2}', '2025-12-04 14:36:12'),
(100, 'Asics Gel-Resolution 8', 2800000.00, NULL, 'Giày quần vợt Gel-Resolution 8', '1764861279_Asics_Gel-Resolution_8.jpg', 'Asics', 'Nam', 0, '{\"36\":4,\"37\":142,\"38\":12,\"39\":1,\"40\":4,\"41\":2,\"42\":42,\"43\":2}', '2025-12-04 14:36:12'),
(101, 'Asics Gel-Court Hunter', 2000000.00, NULL, 'Giày bóng chuyền Gel-Court Hunter', '1764861253_Asics_Gel-Court_Hunter.jpg', 'Asics', '', 0, '{\"35\":4,\"36\":50,\"37\":14,\"38\":5,\"39\":4,\"40\":5,\"41\":5,\"42\":14,\"43\":4}', '2025-12-04 14:36:12'),
(102, 'Asics Gel-Netburner Ballistic', 2200000.00, NULL, 'Giày bóng chuyền Gel-Netburner', '1764861220_Asics_Gel-Netburner_Ballistic.webp', 'Asics', 'Nữ', 17, '{\"35\":3,\"36\":4,\"37\":3,\"38\":3,\"39\":4}', '2025-12-04 14:36:12'),
(103, 'Asics Gel-Rocket 10', 1900000.00, NULL, 'Giày bóng chuyền Gel-Rocket 10', '1764861196_Asics_Gel-Rocket_10.jpg', 'Asics', 'Nam', 0, '{\"36\":3,\"37\":4,\"38\":12,\"39\":4,\"40\":12,\"41\":124,\"42\":4,\"43\":4}', '2025-12-04 14:36:12'),
(104, 'Asics Patriot 12', 1500000.00, NULL, 'Giày chạy bộ Patriot 12 giá rẻ', '1764861170_Asics_Patriot_12.jpg', 'Asics', 'Nam', 0, '{\"36\":4,\"37\":4,\"38\":2,\"39\":4,\"40\":4,\"41\":2,\"42\":4,\"43\":25}', '2025-12-04 14:36:12'),
(105, 'Asics Jolt 3', 1200000.00, NULL, 'Giày chạy bộ Jolt 3', '1764861134_Asics_Jolt_3.jpg', 'Asics', '', 0, '{\"36\":13,\"37\":14,\"38\":5,\"39\":60,\"40\":15,\"41\":1}', '2025-12-04 14:36:12'),
(106, 'Asics Metaride', 3000000.00, NULL, 'Giày chạy bộ công nghệ Metaride', '1764861104_Asics_Metaride.jpg', 'Asics', '', 0, '{\"36\":3,\"37\":4,\"38\":40,\"39\":4,\"40\":4,\"41\":4,\"42\":4}', '2025-12-04 14:36:12'),
(107, 'Asics Gel-Lyte Ns', 2000000.00, NULL, 'Giày sneaker Gel-Lyte Ns', '1764861014_Asics_Gel-Lyte_Ns.jpg', 'Asics', '', 0, '{\"35\":3,\"36\":4,\"37\":44,\"38\":14,\"39\":2,\"40\":3,\"41\":14,\"42\":4,\"43\":2}', '2025-12-04 14:36:12'),
(108, 'Asics Tarther Edge', 3400000.00, NULL, 'Giày chạy bộ racing Tarther Edge', '1764860987_Asics_Tarther_Edge.jpg', 'Asics', 'Nam', 0, '{\"37\":1,\"38\":2,\"39\":20,\"40\":3,\"41\":21,\"42\":31,\"43\":12}', '2025-12-04 14:36:12'),
(109, 'MLB Classic Canvas', 1100000.00, NULL, 'Giày sneaker canvas cổ điển MLB', '1764860950_MLB_Classic_Canvas.webp', 'MLB', 'Nữ', 0, '{\"35\":1,\"36\":3,\"37\":2,\"38\":30,\"39\":1}', '2025-12-04 14:36:12'),
(110, 'MLB High Top', 1300000.00, NULL, 'Giày sneaker MLB cổ cao', '1764860912_MLB_High_Top.webp', 'MLB', 'Nữ', 0, '{\"35\":3,\"36\":3,\"37\":4,\"38\":3,\"39\":2}', '2025-12-04 14:36:12'),
(111, 'MLB Bold Monogram', 1500000.00, NULL, 'Giày sneaker MLB Bold Monogram', '1764860885_MLB_Bold_Monogram.jpg', 'MLB', 'Nam', 79, '{\"35\":2,\"36\":3,\"37\":2,\"38\":1,\"39\":55,\"40\":11,\"41\":2,\"42\":3}', '2025-12-04 14:36:12'),
(112, 'MLB Retro Runner', 1600000.00, NULL, 'Giày chạy bộ retro MLB', '1764860845_MLB_Retro_Runner.webp', 'MLB', '', 0, '{\"35\":1,\"37\":2,\"38\":3,\"39\":14,\"40\":1,\"41\":55,\"42\":5}', '2025-12-04 14:36:12'),
(113, 'MLB Court Sneaker', 1200000.00, NULL, 'Giày sneaker Court MLB', '1764860810_MLB_Court_Sneaker.webp', 'MLB', 'Nữ', 0, '{\"35\":1,\"36\":3,\"37\":4,\"38\":14,\"39\":15,\"40\":6,\"41\":15,\"42\":4,\"43\":1}', '2025-12-04 14:36:12'),
(114, 'MLB Chunky Monogram', 1700000.00, NULL, 'Giày sneaker Chunky Monogram', '1764860781_MLB_Chunky_Monogram.webp', 'MLB', 'Nam', 0, '{\"36\":4,\"37\":4,\"38\":5,\"39\":540,\"40\":5,\"41\":4,\"42\":4}', '2025-12-04 14:36:12'),
(115, 'MLB Street Runner', 1400000.00, NULL, 'Giày chạy bộ Street Runner', '1764860748_MLB_Street_Runner.webp', 'MLB', '', 0, '{\"36\":2,\"37\":44,\"38\":4,\"39\":6,\"40\":5,\"41\":6}', '2025-12-04 14:36:12'),
(116, 'MLB Fashion Sneaker', 1050000.00, NULL, 'Giày sneaker fashion MLB', '1764860723_MLB_Fashion_Sneaker.webp', 'MLB', 'Nữ', 0, '{\"36\":5,\"37\":6,\"38\":7,\"39\":70,\"40\":18,\"41\":8,\"43\":4}', '2025-12-04 14:36:12'),
(117, 'MLB Lifestyle', 1250000.00, NULL, 'Giày lifestyle MLB', '1764860696_MLB_Lifestyle.webp', 'MLB', 'Nam', 71, '{\"35\":14,\"36\":5,\"37\":5,\"38\":5,\"39\":15,\"40\":5,\"41\":15,\"42\":5,\"43\":2}', '2025-12-04 14:36:12'),
(118, 'MLB Urban Runner', 1450000.00, NULL, 'Giày chạy bộ Urban Runner', '1764860670_MLB_Urban_Runner.webp', 'MLB', '', 64, '{\"35\":5,\"36\":5,\"37\":6,\"38\":7,\"39\":7,\"40\":8,\"41\":18,\"42\":8}', '2025-12-04 14:36:12'),
(119, 'MLB Stadium Vibes', 1350000.00, NULL, 'Giày sneaker Stadium Vibes', '1764860637_MLB_Stadium_Vibes.webp', 'MLB', 'Nữ', 0, '{\"35\":3,\"36\":4,\"37\":4,\"38\":4,\"39\":4,\"40\":4}', '2025-12-04 14:36:12'),
(120, 'MLB Monogram Cross', 1600000.00, NULL, 'Giày sneaker Monogram Cross', '1764860595_MLB_Monogram_Cross.webp', 'MLB', 'Nam', 0, '{\"36\":5,\"37\":15,\"38\":5,\"39\":5,\"40\":5,\"41\":5,\"42\":5}', '2025-12-04 14:36:12'),
(121, 'MLB Classic Low', 1000000.00, NULL, 'Giày sneaker Classic Low MLB', '1764860543_MLB_Classic_Low.webp', 'MLB', '', 0, '{\"35\":14,\"36\":4,\"37\":50,\"38\":5,\"39\":5,\"40\":5,\"41\":50,\"42\":5,\"43\":5}', '2025-12-04 14:36:12'),
(122, 'MLB Bold Canvas', 1150000.00, NULL, 'Giày sneaker Bold Canvas', '1764860498_MLB_Bold_Canvas.webp', 'MLB', '', 54, '{\"35\":6,\"36\":6,\"37\":6,\"38\":6,\"39\":6,\"40\":6,\"41\":6,\"42\":6,\"43\":6}', '2025-12-04 14:36:12'),
(123, 'MLB Runner Premium', 1800000.00, NULL, 'Giày chạy bộ Runner Premium', '1764860451_MLB_Runner_Premium.webp', 'MLB', 'Nữ', 0, '{\"35\":15,\"36\":5,\"37\":5,\"38\":5,\"39\":5,\"40\":5}', '2025-12-04 14:36:12'),
(124, 'MLB Casual Comfort', 1100000.00, NULL, 'Giày casual Comfort MLB', '1764860376_MLB_Casual_Comfort.webp', 'MLB', 'Nam', 0, '{\"37\":2,\"38\":15,\"39\":5,\"40\":5,\"41\":5,\"42\":5}', '2025-12-04 14:36:12'),
(125, 'MLB Sport Runner', 1500000.00, NULL, 'Giày chạy bộ Sport Runner', '1764860302_MLB_Sport_Runner.webp', 'MLB', '', 0, '{\"35\":5,\"36\":5,\"37\":5,\"38\":5,\"39\":5,\"40\":5,\"41\":5,\"42\":5}', '2025-12-04 14:36:12'),
(126, 'MLB Canvas Court', 1200000.00, NULL, 'Giày sneaker Canvas Court', '1764860256_MLB_Signature_Cross.jpg', 'MLB', 'Nữ', 20, '{\"35\":5,\"36\":5,\"37\":5,\"38\":5}', '2025-12-04 14:36:12'),
(127, 'MLB Signature Cross', 1400000.00, NULL, 'Giày sneaker Signature Cross', '1764860221_MLB_Signature_Cross.jpg', 'MLB', 'Nam', 23, '{\"36\":3,\"37\":2,\"38\":4,\"39\":5,\"40\":5,\"41\":5}', '2025-12-04 14:36:12'),
(128, 'MLB Bold Runner', 1550000.00, NULL, 'Giày chạy bộ Bold Runner', '1764860094_MLB_Bold_Runner.webp', 'MLB', '', 27, '{\"36\":2,\"37\":7,\"38\":2,\"39\":3,\"40\":5,\"41\":3,\"42\":5}', '2025-12-04 14:36:12');

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

DROP TABLE IF EXISTS `promotions`;
CREATE TABLE IF NOT EXISTS `promotions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_percent` int NOT NULL DEFAULT '0',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `start_date` (`start_date`),
  KEY `active` (`active`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `promotions`
--

INSERT INTO `promotions` (`id`, `name`, `discount_percent`, `start_date`, `end_date`, `active`, `created_at`) VALUES
(1, 'Sale cuối năm', 35, '2025-12-04', '2025-12-31', 1, '2025-12-04 15:52:12'),
(5, 'xả kho', 20, '2025-12-11', '2025-12-12', 1, '2025-12-11 07:53:42'),
(6, 'aa', 10, '2025-12-05', '2025-12-20', 1, '2025-12-13 11:08:17'),
(9, 'cuối năm', 10, '2025-12-13', '2025-12-27', 1, '2025-12-13 11:30:20');

-- --------------------------------------------------------

--
-- Table structure for table `promotion_products`
--

DROP TABLE IF EXISTS `promotion_products`;
CREATE TABLE IF NOT EXISTS `promotion_products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `promotion_id` int NOT NULL,
  `product_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_promo_product` (`promotion_id`,`product_id`),
  KEY `promotion_id` (`promotion_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `promotion_products`
--

INSERT INTO `promotion_products` (`id`, `promotion_id`, `product_id`) VALUES
(23, 1, 11),
(20, 1, 16),
(17, 1, 18),
(21, 1, 19),
(19, 1, 22),
(18, 1, 24),
(22, 1, 28),
(30, 1, 36),
(31, 1, 40),
(29, 1, 41),
(33, 1, 44),
(32, 1, 45),
(26, 1, 61),
(25, 1, 89),
(24, 1, 90),
(27, 1, 116),
(28, 1, 127),
(43, 5, 11),
(44, 5, 17),
(45, 6, 128),
(48, 9, 124);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `email_2` (`email`),
  KEY `phone` (`phone`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `created_at`) VALUES
(1, 'nguyễn đức quang', 'quang@gmail.com', '1111111111', '$2y$10$RY76v03/eYopvSmMfIY/0O8L6u9Rs3QdXHOg6JmLZbSijzMEFFSva', '2025-12-04 15:54:55'),
(2, 'trương hoàng thái thuận', 'thuan@gmail.com', '2222222222', '$2y$10$jHpHvl06ZvisUVctevPwV.fpPImx194n2990gsnGZgFLjUXiXlIyG', '2025-12-04 15:55:19'),
(3, 'trần thị A', 'a@gmail.com', '01234567891', '$2y$10$4UtX/O1kaOHkkYWJQ23uLuVgfWVtTMxU8FPkgl3uC6tC9IzHyA4eG', '2025-12-12 06:45:17');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_history`
--
--
-- Constraints for table `order_history_items`
--
ALTER TABLE `order_history_items`
  ADD CONSTRAINT `fk_history_item_history` FOREIGN KEY (`history_id`) REFERENCES `order_history` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_orderitem_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_orderitem_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `promotion_products`
--
ALTER TABLE `promotion_products`
  ADD CONSTRAINT `fk_promoprod_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_promoprod_promo` FOREIGN KEY (`promotion_id`) REFERENCES `promotions` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
