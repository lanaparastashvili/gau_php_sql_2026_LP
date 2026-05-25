

CREATE DATABASE IF NOT EXISTS `flower_shop_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `flower_shop_db`;

-- 1. კატეგორიების ცხრილი (categories)
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. ყვავილების/პროდუქტების ცხრილი (flowers)
CREATE TABLE IF NOT EXISTS `flowers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `price` DECIMAL(10,2) NOT NULL,
    `image_url` VARCHAR(255) DEFAULT NULL ,
    `stock` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. მომხმარებლების ცხრილი (users)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('customer', 'admin') DEFAULT 'customer',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. შეკვეთების ცხრილი (orders)
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `order_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `total_price` DECIMAL(10,2) NOT NULL,
    `status` ENUM('Pending', 'Completed', 'Cancelled') DEFAULT 'Pending',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. შეკვეთის დეტალების ცხრილი (order_items)
CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `flower_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`flower_id`) REFERENCES `flowers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. შეფასებების/კომენტარების ცხრილი (reviews)
CREATE TABLE IF NOT EXISTS `reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `flower_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `rating` INT NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
    `comment` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`flower_id`) REFERENCES `flowers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- საწყისი მონაცემების დამატება (Seed Data)

-- კატეგორიები
INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'ვარდები', 'ულამაზესი და ხარისხიანი ვარდების თაიგულები სხვადასხვა ფერში'),
(2, 'ტიტები', 'გაზაფხულის ფერადი და ნაზი ტიტები'),
(3, 'ქოთნის მცენარეები', 'ოთახის დეკორატიული და მარადმწვანე მცენარეები'),
(4, 'ორქიდეები', 'ეგზოტიკური და დახვეწილი ორქიდეები'),
(5, 'შროშანები', 'სურნელოვანი და საუცხოო შროშანების კომპოზიციები');

-- ყვავილები
INSERT INTO `flowers` (`id`, `category_id`, `name`, `description`, `price`, `image_url`, `stock`) VALUES
(1, 1, 'წითელი ვარდების პრემიუმ თაიგული', '25 ცალი პრემიუმ ხარისხის წითელი ვარდისგან შემდგარი კლასიკური თაიგული, რომელიც სიყვარულის საუკეთესო გამოხატულებაა.', 75.00, 'rose.jpg', 15),
(2, 1, 'ნაზი ვარდისფერი ვარდები', 'ნაზი ვარდისფერი ვარდების კომპოზიცია ულამაზეს შეფუთვაში, იდეალურია საჩუქრად.', 65.00, 'rose_pink.jpg', 10),
(3, 2, 'გაზაფხულის ტიტების მიქსი', 'სხვადასხვა ფერის ნაზი გაზაფხულის ტიტების 19-ცალიანი თაიგული, რომელიც პოზიტიურ განწყობას ქმნის.', 45.00, 'tulips_mix.jpg', 20),
(4, 3, 'დეკორატიული მონსტერა', 'მონსტერა (Monstera Deliciosa) ქოთანში - ულამაზესი, დიდი ფოთლებით, რომელიც ნებისმიერ ინტერიერს გაალამაზებს.', 35.00, 'monstera.jpg', 8),
(5, 4, 'სამეფო თეთრი ორქიდეა', 'ორტოტიანი თეთრი ეგზოტიკური ორქიდეა ქოთანში, რომელიც გამოირჩევა გამძლეობითა და ელეგანტურობით.', 60.00, 'orchid_white.jpg', 12),
(6, 5, 'სურნელოვანი თეთრი შროშანები', 'თოვლივით თეთრი შროშანების მდიდრული და სურნელოვანი თაიგული.', 55.00, 'lilies_white.jpg', 7);

-- მომხმარებლები
-- პაროლი: 'admin123' (bcrypt ჰეში) -> $2y$10$g5H.rFm7WkWGZ2x/rGZ4O.EwBqP2J7m0b/2lqg.7wL8G5U9Y8t6xG
-- პაროლი: 'user123' (bcrypt ჰეში) -> $2y$10$9a5Cg7lC0u1p1R54z5A2EeN8Yw/UvT7vUvFv5M.B/6e9v4Wp4uO2Wfa (ან გამოვიყენებთ ამავე ჰეშს)
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`) VALUES
(1, 'admin', 'admin@floralux.ge', '$2y$10$g5H.rFm7WkWGZ2x/rGZ4O.EwBqP2J7m0b/2lqg.7wL8G5U9Y8t6xG', 'admin'),
(2, 'nino', 'nino@gmail.com', '$2y$10$g5H.rFm7WkWGZ2x/rGZ4O.EwBqP2J7m0b/2lqg.7wL8G5U9Y8t6xG', 'customer'),
(3, 'giorgi', 'giorgi@gmail.com', '$2y$10$g5H.rFm7WkWGZ2x/rGZ4O.EwBqP2J7m0b/2lqg.7wL8G5U9Y8t6xG', 'customer');
(4, 'lana', 'lana@gmail.com', 'lana2006', 'admin');

-- შეკვეთები
INSERT INTO `orders` (`id`, `user_id`, `total_price`, `status`) VALUES
(1, 2, 120.00, 'Completed'),
(2, 3, 45.00, 'Pending');

-- შეკვეთის დეტალები
INSERT INTO `order_items` (`id`, `order_id`, `flower_id`, `quantity`, `price`) VALUES
(1, 1, 1, 1, 75.00),
(2, 1, 3, 1, 45.00),
(3, 2, 3, 1, 45.00);

-- შეფასებები
INSERT INTO `reviews` (`id`, `flower_id`, `user_id`, `rating`, `comment`) VALUES
(1, 1, 2, 5, 'საოცარი ვარდებია! ძალიან დიდი ხანი გაძლო და სურნელიც საუცხოო ჰქონდა.'),
(2, 3, 3, 4, 'ლამაზი ტიტებია, თუმცა შეფუთვა ოდნავ განსხვავდებოდა სურათისგან.'),
(3, 1, 3, 5, 'ჩემს მეუღლეს ძალიან მოეწონა, ნამდვილად პრემიუმ ხარისხია.');
