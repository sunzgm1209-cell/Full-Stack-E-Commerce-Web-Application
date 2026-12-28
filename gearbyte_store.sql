-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 01:48 AM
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
-- Database: `gearbyte_store`
--

-- --------------------------------------------------------

--
-- Table structure for table `articles`
--

CREATE TABLE `articles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `excerpt` varchar(500) NOT NULL DEFAULT '',
  `body` mediumtext NOT NULL,
  `keywords` varchar(255) NOT NULL DEFAULT '',
  `meta_title` varchar(180) NOT NULL DEFAULT '',
  `meta_description` varchar(255) NOT NULL DEFAULT '',
  `image_path` varchar(96) NOT NULL DEFAULT '',
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `author_id` bigint(20) UNSIGNED DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `articles`
--

INSERT INTO `articles` (`id`, `title`, `slug`, `excerpt`, `body`, `keywords`, `meta_title`, `meta_description`, `image_path`, `status`, `author_id`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 'Bắt đầu xây dựng góc setup của riêng bạn', 'bat-dau-xay-dung-goc-setup', 'Những gợi ý cơ bản để lựa chọn phụ kiện phù hợp với không gian và nhu cầu.', 'Một góc setup tốt bắt đầu từ nhu cầu thực tế. Hãy ưu tiên thiết bị phù hợp với công việc, không gian sử dụng và ngân sách của bạn.\n\nBàn phím, chuột và tai nghe nên được lựa chọn đồng bộ về công năng trước khi cân nhắc màu sắc. Dữ liệu trong website là nội dung minh họa cho bài tập lớn.', 'setup, phụ kiện, gearbyte', 'Bắt đầu xây dựng góc setup | Gearbyte', 'Gợi ý lựa chọn phụ kiện công nghệ và gaming theo nhu cầu.', 'news-1', 'published', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41', '2026-12-02 08:27:41');

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cart_token` char(64) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL DEFAULT '',
  `customer_email` varchar(190) NOT NULL DEFAULT '',
  `customer_phone` varchar(20) NOT NULL DEFAULT '',
  `customer_address` varchar(255) NOT NULL DEFAULT '',
  `status` enum('active','contacted','converted','abandoned') NOT NULL DEFAULT 'active',
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `carts`
--

INSERT INTO `carts` (`id`, `cart_token`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `status`, `updated_at`) VALUES
(32, '2e02c09b2cd29d35af9c98df47962bfec4876e019c258dc6076e2a17e29b8b12', 2, '', '', '', '', 'active', '2026-12-08 14:47:18');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cart_items`
--

INSERT INTO `cart_items` (`cart_id`, `product_id`, `quantity`) VALUES
(32, 6, 1);

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `target_type` enum('article','product') NOT NULL,
  `target_id` bigint(20) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `content` text NOT NULL,
  `status` enum('pending','approved','hidden') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `subject` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') NOT NULL DEFAULT 'unread',
  `reply` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'published',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `category_id`, `question`, `answer`, `status`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Làm sao để đặt hàng?', 'Thêm sản phẩm vào giỏ, điền thông tin nhận hàng và xác nhận đặt hàng. Đơn hàng sẽ được lưu để quản trị viên xử lý.', 'published', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(2, 2, 'Phí giao hàng được tính thế nào?', 'Phí giao hàng mẫu là 30.000đ, miễn phí cho đơn hàng từ 1.500.000đ.', 'published', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(3, 3, 'Sản phẩm được bảo hành bao lâu?', 'Thời hạn bảo hành tùy theo sản phẩm; vui lòng kiểm tra thông tin chi tiết trên trang sản phẩm.', 'published', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(5, 1, 'ádfaasdafasdafasdf', '', 'draft', 0, '2026-12-08 14:47:33', '2026-12-08 14:47:33');

-- --------------------------------------------------------

--
-- Table structure for table `faq_categories`
--

CREATE TABLE `faq_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faq_categories`
--

INSERT INTO `faq_categories` (`id`, `name`, `sort_order`) VALUES
(1, 'Đặt hàng', 1),
(2, 'Giao hàng', 2),
(3, 'Bảo hành', 3);

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `bucket` char(64) NOT NULL,
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `window_started` datetime NOT NULL,
  `blocked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_code` varchar(32) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` varchar(255) NOT NULL,
  `note` varchar(500) NOT NULL DEFAULT '',
  `subtotal` int(10) UNSIGNED NOT NULL,
  `shipping_fee` int(10) UNSIGNED NOT NULL,
  `total` int(10) UNSIGNED NOT NULL,
  `status` enum('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `user_id`, `customer_name`, `email`, `phone`, `address`, `note`, `subtotal`, `shipping_fee`, `total`, `status`, `created_at`, `updated_at`) VALUES
(1, 'GB-261202-995B85', 2, 'Nguyễn Minh An', 'an@gearbyte.test', '0900000001', '123 Nguyen Trai, Quan 1, TP HCM', '', 990000, 30000, 1020000, 'cancelled', '2026-12-02 08:29:50', '2026-12-02 09:07:16');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_name` varchar(160) NOT NULL,
  `sku` varchar(40) NOT NULL,
  `image_path` varchar(96) NOT NULL DEFAULT '',
  `unit_price` int(10) UNSIGNED NOT NULL,
  `quantity` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `sku`, `image_path`, `unit_price`, `quantity`) VALUES
(1, 1, 6, 'Tay cầm PULSE Pad Pro', 'PLS-PADPRO', 'controller', 990000, 1);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(160) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `sku` varchar(40) NOT NULL,
  `brand` varchar(80) NOT NULL DEFAULT '',
  `category` varchar(40) NOT NULL,
  `price` int(10) UNSIGNED NOT NULL,
  `old_price` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `features` varchar(255) NOT NULL DEFAULT '',
  `color` varchar(100) NOT NULL DEFAULT '',
  `connection` varchar(120) NOT NULL DEFAULT '',
  `badge` varchar(40) NOT NULL DEFAULT '',
  `warranty` tinyint(3) UNSIGNED NOT NULL DEFAULT 12,
  `description` text NOT NULL,
  `image_path` varchar(96) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `slug`, `sku`, `brand`, `category`, `price`, `old_price`, `stock`, `features`, `color`, `connection`, `badge`, `warranty`, `description`, `image_path`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Bàn phím cơ NOVA K75', 'nova-k75', 'NVA-K75', 'NOVA', 'keyboard', 1490000, 1790000, 24, '75% layout · Hot-swap · 3 chế độ', 'Trắng / Cam', 'USB-C / Bluetooth / 2.4GHz', 'Nổi bật', 12, 'Bàn phím cơ NOVA K75 là phụ kiện được thiết kế để hoàn thiện góc setup. 75% layout · Hot-swap · 3 chế độ.', 'keyboard', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(2, 'Chuột gaming PULSE X1', 'pulse-x1', 'PLS-X1', 'PULSE', 'mouse', 890000, 1090000, 35, '56g siêu nhẹ · 26.000 DPI', 'Đen / Cam', 'USB-C / 2.4GHz', 'Bán chạy', 12, 'Chuột gaming PULSE X1 là phụ kiện được thiết kế để hoàn thiện góc setup. 56g siêu nhẹ · 26.000 DPI.', 'mouse', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(3, 'Tai nghe gaming VORTEX H7', 'vortex-h7', 'VTX-H7', 'VORTEX', 'audio', 1290000, 1490000, 18, 'Âm thanh vòm · Micro chống ồn', 'Đen', 'USB-C / 3.5mm', 'Mới', 12, 'Tai nghe gaming VORTEX H7 là phụ kiện được thiết kế để hoàn thiện góc setup. Âm thanh vòm · Micro chống ồn.', 'headset', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(4, 'Hub USB-C CORE 7-in-1', 'core-hub7', 'COR-HUB7', 'CORE', 'accessory', 650000, 790000, 42, '7 cổng kết nối · HDMI · USB-C PD', 'Xám', 'USB-C', '', 12, 'Hub USB-C CORE 7-in-1 là phụ kiện được thiết kế để hoàn thiện góc setup. 7 cổng kết nối · HDMI · USB-C PD.', 'hub', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(5, 'Bàn phím cơ NOVA T68', 'nova-t68', 'NVA-T68', 'NOVA', 'keyboard', 1190000, 1390000, 16, '65% layout · Gasket mount', 'Xám đen', 'USB-C / Bluetooth', '', 12, 'Bàn phím cơ NOVA T68 là phụ kiện được thiết kế để hoàn thiện góc setup. 65% layout · Gasket mount.', 'keyboard-dark', 1, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(6, 'Tay cầm PULSE Pad Pro', 'pulse-padpro', 'PLS-PADPRO', 'PULSE', 'controller', 990000, 1190000, 20, 'Hall Effect · Rung kép · Đa nền tảng', 'Trắng / Cam', 'USB-C / Bluetooth', 'Nổi bật', 12, 'Tay cầm PULSE Pad Pro là phụ kiện được thiết kế để hoàn thiện góc setup. Hall Effect · Rung kép · Đa nền tảng.', 'controller', 1, '2026-12-02 08:27:41', '2026-12-02 08:29:50');

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('about_image', '', '2026-12-02 08:27:41'),
('about_intro', 'Gearbyte mang đến phụ kiện công nghệ và gaming giúp bạn hoàn thiện góc setup theo cách riêng.', '2026-12-02 08:27:41'),
('company_name', 'Gearbyte', '2026-12-02 08:27:41'),
('contact_address', '268 Lý Thường Kiệt, Quận 10, TP. Hồ Chí Minh', '2026-12-02 08:27:41'),
('contact_email', 'hello@gearbyte.test', '2026-12-02 08:27:41'),
('contact_phone', '028 7300 2026', '2026-12-02 08:45:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `display_name` varchar(80) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `address` varchar(255) NOT NULL DEFAULT '',
  `birthday` date DEFAULT NULL,
  `bio` varchar(500) NOT NULL DEFAULT '',
  `avatar_path` varchar(64) DEFAULT NULL,
  `role` enum('member','admin') NOT NULL DEFAULT 'member',
  `status` enum('active','locked') NOT NULL DEFAULT 'active',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `session_version` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `password_changed_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `display_name`, `email`, `password_hash`, `phone`, `address`, `birthday`, `bio`, `avatar_path`, `role`, `status`, `must_change_password`, `session_version`, `password_changed_at`, `last_login_at`, `locked_at`, `created_at`, `updated_at`) VALUES
(1, 'Quản trị Gearbyte', 'admin@gearbyte.test', '$2y$12$XcLDUcpFKmCL.YvllQze4u7rlLHKbXJdG0ez413DgT7ZAzxwz/tCu', '', '', NULL, '', '9cd0da4dc68c4d0dbfc69b39b24e54f0.png', 'admin', 'active', 0, 1, NULL, '2026-12-02 09:05:37', NULL, '2026-12-02 08:27:41', '2026-12-02 09:06:01'),
(2, 'Nguyễn Minh An', 'an@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000001', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, '2026-12-08 14:47:10', NULL, '2026-12-02 08:27:41', '2026-12-08 14:47:10'),
(3, 'Trần Gia Huy', 'member2@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000002', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(4, 'Lê Hoàng Nam', 'member3@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000003', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(5, 'Phạm Ngọc Linh', 'member4@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000004', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(6, 'Võ Tuấn Anh', 'member5@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000005', '', NULL, '', NULL, 'member', 'locked', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(7, 'Đặng Thanh Hà', 'member6@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000006', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(8, 'Bùi Quang Minh', 'member7@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000007', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(9, 'Ngô Hải Yến', 'member8@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000008', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(10, 'Đỗ Đức Anh', 'member9@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000009', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(11, 'Hoàng Thảo Vy', 'member10@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000010', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(12, 'Lý Minh Khang', 'member11@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000011', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41'),
(13, 'Phan Bảo Ngọc', 'member12@gearbyte.test', '$2y$12$eCeX.AQQ3y2l/HQD0DZoRe3BP/IEWQVzgb4iKv3i4ZoOr4y0VWFia', '0900000012', '', NULL, '', NULL, 'member', 'active', 0, 1, NULL, NULL, NULL, '2026-12-02 08:27:41', '2026-12-02 08:27:41');

-- --------------------------------------------------------

--
-- Table structure for table `user_audit_logs`
--

CREATE TABLE `user_audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `target_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_audit_logs`
--

INSERT INTO `user_audit_logs` (`id`, `actor_id`, `target_id`, `action`, `created_at`) VALUES
(5, 1, 1, 'avatar_uploaded', '2026-12-02 09:06:01'),
(6, 2, 2, 'profile_updated', '2026-12-08 14:47:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `articles_slug_unique` (`slug`),
  ADD KEY `articles_status_published` (`status`,`published_at`),
  ADD KEY `articles_author_fk` (`author_id`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `carts_token_unique` (`cart_token`),
  ADD KEY `carts_status_updated` (`status`,`updated_at`),
  ADD KEY `carts_user_fk` (`user_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_id`,`product_id`),
  ADD KEY `cart_items_product_fk` (`product_id`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `comments_target_status` (`target_type`,`target_id`,`status`),
  ADD KEY `comments_created_at` (`created_at`),
  ADD KEY `comments_user_fk` (`user_id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contacts_status_created` (`status`,`created_at`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `faqs_category_status` (`category_id`,`status`,`sort_order`);

--
-- Indexes for table `faq_categories`
--
ALTER TABLE `faq_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `faq_categories_name_unique` (`name`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`bucket`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_code_unique` (`order_code`),
  ADD KEY `orders_status_created` (`status`,`created_at`),
  ADD KEY `orders_user_fk` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_fk` (`order_id`),
  ADD KEY `order_items_product_fk` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_slug_unique` (`slug`),
  ADD UNIQUE KEY `products_sku_unique` (`sku`),
  ADD KEY `products_category_active` (`category`,`is_active`),
  ADD KEY `products_created_at` (`created_at`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_status_role` (`status`,`role`),
  ADD KEY `users_created_at` (`created_at`);

--
-- Indexes for table `user_audit_logs`
--
ALTER TABLE `user_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_audit_target` (`target_id`,`id`),
  ADD KEY `audit_actor_fk` (`actor_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `articles`
--
ALTER TABLE `articles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `faq_categories`
--
ALTER TABLE `faq_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `user_audit_logs`
--
ALTER TABLE `user_audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `articles`
--
ALTER TABLE `articles`
  ADD CONSTRAINT `articles_author_fk` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_cart_fk` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `faqs`
--
ALTER TABLE `faqs`
  ADD CONSTRAINT `faqs_category_fk` FOREIGN KEY (`category_id`) REFERENCES `faq_categories` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_fk` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_audit_logs`
--
ALTER TABLE `user_audit_logs`
  ADD CONSTRAINT `audit_actor_fk` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `audit_target_fk` FOREIGN KEY (`target_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
