-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 08, 2026 at 01:33 AM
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
-- Database: `marketplace`
--
CREATE DATABASE IF NOT EXISTS `marketplace`

  DEFAULT CHARACTER SET utf8mb4

  COLLATE utf8mb4_general_ci;

USE `marketplace`;
-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `added_at`) VALUES
(1, 1, 7, 1, '2026-04-07 23:23:59'),
(2, 1, 18, 1, '2026-04-07 23:25:16');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(4, 'Books'),
(2, 'CDs & Vinyl'),
(3, 'Clothing'),
(5, 'Collectibles'),
(1, 'Electronics'),
(6, 'Other');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(10) UNSIGNED NOT NULL,
  `receiver_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `product_price` decimal(10,2) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `seller_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `condition` enum('New','Like New','Good','Fair','Poor') NOT NULL DEFAULT 'Good',
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `status` enum('active','sold','removed') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `seller_id`, `category_id`, `name`, `description`, `price`, `image_url`, `condition`, `stock`, `status`, `created_at`) VALUES
(1, 1, 1, 'IPhone 16 Pro Max 256G', 'This is a fantastic phone that was used twice. with a battery health of 95%. The screen had no scratches and has  a protector on it.', 950.00, '/marketplace/assets/img/uploads/1502eaef8705b304.webp', 'Like New', 1, 'active', '2026-04-07 22:31:59'),
(2, 1, 1, 'Asus Zenbook 14 Oled', 'This is a 14-inch-old Zenbook with a 2k resolution and a 65W charger; the box is also available.', 1200.00, '/marketplace/assets/img/uploads/743b8e004665907a.jpg', 'Like New', 1, 'active', '2026-04-07 22:38:44'),
(3, 1, 1, 'Espon Printer', 'This is the new edition ET-4950 printer, which comes with 4 cartridges (red, black, blue, and orange). It has a 1ms response time.', 650.00, '/marketplace/assets/img/uploads/dd309a9803c07aa5.jpg', 'Good', 1, 'active', '2026-04-07 22:46:40'),
(4, 1, 2, 'The Beatles – Abbey Road Vinyl', 'Original 1969 pressing of Abbey Road. Both sides play perfectly with minimal surface noise. Sleeve has slight wear on corners.', 45.00, '/marketplace/assets/img/uploads/01d270a793a3fef5.jpg', 'Good', 4, 'active', '2026-04-07 22:56:38'),
(5, 1, 2, 'Michael Jackson – Thriller CD', 'Classic 1982 album CD in original jewel case. Disc is scratch-free. All tracks play perfectly. Booklet included.', 8.00, '/marketplace/assets/img/uploads/c12a76eb4482cc8f.jpg', 'Like New', 5, 'active', '2026-04-07 22:58:01'),
(6, 1, 2, 'Pink Floyd – The Dark Side of the Moon Vinyl', '180g reissue vinyl. Played only a handful of times. Comes in original gatefold sleeve with both posters and stickers.', 55.00, '/marketplace/assets/img/uploads/b4029282d28fb9ae.jpg', 'Like New', 1, 'active', '2026-04-07 22:59:28'),
(7, 1, 2, 'Fleetwood Mac – Rumours Vinyl', 'Second hand copy in excellent playing condition. Original inner sleeve included. Cover shows minor shelf wear.', 35.00, '/marketplace/assets/img/uploads/2d2513c44c9dfe10.jpg', 'Good', 1, 'active', '2026-04-07 23:01:06'),
(8, 1, 3, 'Vintage Levi\'s 501 Jeans – Size 32x30', 'Classic straight-leg Levi\'s 501s in a medium wash. Slight fading on thighs which adds to the vintage look. No rips or stains.', 40.00, '/marketplace/assets/img/uploads/a845fb02227558d1.jpg', 'Good', 1, 'active', '2026-04-07 23:02:54'),
(9, 1, 3, 'Nike Air Max 90 Sneakers – Size 10', 'Worn only a few times. White and black colourway. Soles are clean with no yellowing. Original box included.', 85.00, '/marketplace/assets/img/uploads/bc6ba1eea5bdb296.jpg', 'Like New', 1, 'active', '2026-04-07 23:04:34'),
(10, 1, 3, 'Wool Peacoat – Men\'s Large', 'Charcoal grey double-breasted peacoat. 80% wool blend. Dry cleaned and ready to wear. Two front pockets, fully lined.', 60.00, '/marketplace/assets/img/uploads/9a1f7beee9840cc9.webp', 'Good', 1, 'active', '2026-04-07 23:06:23'),
(11, 1, 3, 'Floral Summer Dress – Women\'s Medium', 'Lightweight floral print midi dress. Perfect for summer. Machine washable. Worn twice, no damage.', 25.00, '/marketplace/assets/img/uploads/07878ba963e666be.jpg', 'Like New', 1, 'active', '2026-04-07 23:08:30'),
(12, 1, 4, 'Harry Potter and the Philosopher\'s Stone – Hardcover', 'First edition hardcover in very good condition. Dust jacket intact with minor edge wear. Pages clean and unmarked.', 30.00, '/marketplace/assets/img/uploads/8ca6bcf4047f14ab.jpg', 'Good', 1, 'active', '2026-04-07 23:10:35'),
(13, 1, 4, 'The Great Gatsby – F. Scott Fitzgerald', 'Penguin Classics paperback edition. Some highlighting in the first two chapters but otherwise clean. Great for students.', 5.00, '/marketplace/assets/img/uploads/64f485de2ce6666e.jpg', 'Good', 1, 'active', '2026-04-07 23:12:13'),
(14, 1, 4, 'Atomic Habits – James Clear', 'Paperback in excellent condition. Read once. No highlighting or notes. One of the best self-improvement books out there.', 12.00, '/marketplace/assets/img/uploads/efbbaf0cb9c49974.jpg', 'Like New', 2, 'active', '2026-04-07 23:14:17'),
(15, 1, 4, 'The Lord of the Rings Trilogy – Box Set', 'Complete paperback box set — Fellowship, Two Towers, Return of the King. Spines intact, pages slightly yellowed with age.', 20.00, '/marketplace/assets/img/uploads/1adf97df07228b7f.jpg', 'Good', 1, 'active', '2026-04-07 23:15:51'),
(16, 1, 5, 'Pokemon Base Set Charizard Card', 'Heavily played Charizard from the original 1999 Base Set. Visible wear on edges and back. For collectors only.', 200.00, '/marketplace/assets/img/uploads/5d964c9e1aa2ff77.jpg', 'Fair', 1, 'active', '2026-04-07 23:18:09'),
(17, 1, 5, 'LEGO Star Wars Millennium Falcon – Set 75257', 'Complete set with all minifigures and instructions. Built once and displayed on shelf. All pieces accounted for. Box included.', 95.00, '/marketplace/assets/img/uploads/33be441dac9709a2.jpg', 'Like New', 1, 'active', '2026-04-07 23:19:48'),
(18, 1, 5, 'Vintage Coca-Cola Tin Sign', '1950s style reproduction tin sign. 30cm x 40cm. Some intentional distressing for vintage look. Great for man cave or kitchen.', 18.00, '/marketplace/assets/img/uploads/82e1c59c3a5e71f1.jpg', 'Good', 2, 'active', '2026-04-07 23:21:17'),
(19, 1, 5, 'Hot Wheels 1969 Volkswagen Beach Bomb', 'Rare original Hot Wheels die-cast. Shows paint wear and play use. Stored in original case. A genuine piece of toy history.', 200.00, '/marketplace/assets/img/uploads/fa9e0d436b51c568.jpg', 'Fair', 1, 'active', '2026-04-07 23:22:56');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `image_url` varchar(500) NOT NULL,
  `sort_order` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_admin`, `created_at`) VALUES
(1, 'Admin', 'admin@marketplace.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2026-04-03 02:45:22'),
(2, 'Mohaisin Shahadu', 'muhaisin555@gmail.com', '$2y$10$aOhUvscARurH7uGqNFiq7uX9xJp.SpJBIrbvgE5Eri8pqjR4bn/Iy', 0, '2026-04-03 02:47:15'),
(3, 'Salwa Shadadu', 'salwa@gmail.com', '$2y$10$sypUMHTGfwVhqieXH9t8SePQUjnNYGpbX2D.h8nBBQMrNnwk6vNjm', 0, '2026-04-07 22:17:31');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cart_item` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_review` (`product_id`,`user_id`),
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
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
