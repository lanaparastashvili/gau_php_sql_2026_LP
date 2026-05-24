-- ყვავილების მაღაზია - მონაცემთა ბაზა
-- გაუშვით: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS flower_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE flower_shop;

-- 1. მომხმარებლები
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. კატეგორიები
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. მომწოდებლები
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(150),
    country VARCHAR(80) DEFAULT 'საქართველო',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. პროდუქტები (ყვავილები)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    supplier_id INT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT DEFAULT 0,
    image_url VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
);

-- 5. შეკვეთები
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    total_amount DECIMAL(10, 2) NOT NULL,
    shipping_address TEXT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- 6. შეკვეთის ელემენტები
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- 7. მიმოხილვები (დამატებითი ფუნქცია)
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (user_id, product_id)
);

-- საწყისი მონაცემები
INSERT INTO users (full_name, email, password, phone, role) VALUES
('ადმინისტრატორი', 'admin@flowers.ge', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555123456', 'admin'),
('ნინო ბერიძე', 'nino@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555111222', 'customer');

INSERT INTO categories (name, description, image_url) VALUES
('ვარდები', 'კლასიკური და პრემიუმ ვარდები ყველა შემთხვევისთვის', 'roses.jpg'),
('ტიტები', 'გაზაფხულის ყვავილები და ბუკეტები', 'tulips.jpg'),
('ორქიდეები', 'ელეგანტური ორქიდეები სახლისა და ოფისისთვის', 'orchids.jpg'),
('ბუკეტები', 'მზა ბუკეტები საჩუქრად', 'bouquets.jpg');

INSERT INTO suppliers (company_name, contact_person, phone, email, country) VALUES
('Flora Georgia', 'გიორგი მაისურაძე', '0322123456', 'info@florageorgia.ge', 'საქართველო'),
('Dutch Blooms', 'Anna de Vries', '+31201234567', 'sales@dutchblooms.nl', 'ნიდერლანდები'),
('Rose Valley', 'მარიამ ქათამაძე', '599887766', 'orders@rosevalley.ge', 'საქართველო');

INSERT INTO products (category_id, supplier_id, name, description, price, stock, image_url) VALUES
(1, 1, 'წითელი ვარდები (12 ცალი)', 'პრემიუმ წითელი ვარდები ელეგანტურ შეფუთვაში', 89.00, 50, 'red-roses.jpg'),
(1, 3, 'თეთრი ვარდები (6 ცალი)', 'კლასიკური თეთრი ვარდები', 45.00, 40, 'white-roses.jpg'),
(2, 2, 'ნაფრისფერი ტიტები', 'ჰოლლანდიური ტიტების ბუკეტი 15 ცალი', 55.00, 30, 'pink-tulips.jpg'),
(3, 1, 'თეთრი ორქიდეა', 'ფალენოპსისი ქოთანში', 120.00, 15, 'white-orchid.jpg'),
(4, 3, 'საჩუქრის ბუკეტი "გაზაფხული"', 'ვარდები, ტიტები და გრინდელია', 95.00, 25, 'spring-bouquet.jpg'),
(4, 1, 'ლუქს ბუკეტი', 'პრემიუმ ყვავილების კომბინაცია', 150.00, 10, 'lux-bouquet.jpg');

INSERT INTO orders (user_id, status, total_amount, shipping_address, notes) VALUES
(2, 'delivered', 134.00, 'თბილისი, ვაკე, ჭანტურია 12', 'საჩუქარი დაბადების დღეზე');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 1, 89.00),
(1, 3, 1, 45.00);

INSERT INTO reviews (user_id, product_id, rating, comment) VALUES
(2, 1, 5, 'ძალიან ლამაზი ვარდები იყო, სწრაფი მიწოდება!');
