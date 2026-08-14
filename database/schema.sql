-- ============================================================
-- ShopEase E-Commerce Database Schema
-- Run this file in phpMyAdmin (XAMPP) or via:
--   mysql -u root -p < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_db;

-- ------------------------------------------------------------
-- USERS
-- ------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,          -- bcrypt hash
    phone VARCHAR(20) DEFAULT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    status ENUM('active','blocked') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ADDRESSES (multiple per user)
-- ------------------------------------------------------------
CREATE TABLE addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255) DEFAULT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    pincode VARCHAR(20) NOT NULL,
    is_default TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CATEGORIES
-- ------------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PRODUCTS
-- ------------------------------------------------------------
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    sku VARCHAR(50) DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    featured TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    FULLTEXT KEY ft_name_desc (name, description)
) ENGINE=InnoDB;

-- Additional product images (gallery)
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image VARCHAR(255) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- REVIEWS & RATINGS
-- ------------------------------------------------------------
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    status ENUM('approved','pending') DEFAULT 'approved',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_product_review (product_id, user_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CART
-- ------------------------------------------------------------
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_product_cart (user_id, product_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- WISHLIST
-- ------------------------------------------------------------
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_product_wishlist (user_id, product_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- COUPONS
-- ------------------------------------------------------------
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('percent','flat') NOT NULL DEFAULT 'percent',
    value DECIMAL(10,2) NOT NULL,
    min_order_amount DECIMAL(10,2) DEFAULT 0,
    max_discount DECIMAL(10,2) DEFAULT NULL,
    usage_limit INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    expires_at DATE DEFAULT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ORDERS
-- ------------------------------------------------------------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    address_id INT DEFAULT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    coupon_code VARCHAR(50) DEFAULT NULL,
    shipping_fee DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    payment_method ENUM('razorpay','upi_demo','cod') NOT NULL DEFAULT 'upi_demo',
    payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    razorpay_order_id VARCHAR(100) DEFAULT NULL,
    razorpay_payment_id VARCHAR(100) DEFAULT NULL,
    razorpay_signature VARCHAR(255) DEFAULT NULL,
    order_status ENUM('placed','processing','shipped','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'placed',
    shipping_name VARCHAR(100) NOT NULL,
    shipping_phone VARCHAR(20) NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(100) NOT NULL,
    shipping_state VARCHAR(100) NOT NULL,
    shipping_pincode VARCHAR(20) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    product_image VARCHAR(255) DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- Order status history (for tracking timeline)
CREATE TABLE order_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(30) NOT NULL,
    note VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE / SEED DATA
-- ============================================================

-- Admin user (password: Admin@123)
-- Customer user (password: Customer@123)
INSERT INTO users (name, email, password, phone, role) VALUES
('Admin User', 'admin@shopease.com', '$2y$10$4x7wYc1JQO2vXjXewrb4WeGz5t7g2xkq0m4qkPQeYVqUZ8O6l9V8y', '9999999999', 'admin'),
('John Doe', 'john@example.com', '$2y$10$4x7wYc1JQO2vXjXewrb4WeGz5t7g2xkq0m4qkPQeYVqUZ8O6l9V8y', '9876543210', 'customer');
-- NOTE: run database/reset_passwords.php after import to set real bcrypt hashes for the above test accounts.

INSERT INTO categories (name, slug, description, image) VALUES
('Electronics', 'electronics', 'Phones, laptops, gadgets and accessories', 'electronics.jpg'),
('Fashion', 'fashion', 'Clothing, footwear and accessories for men and women', 'fashion.jpg'),
('Home & Kitchen', 'home-kitchen', 'Furniture, decor and kitchen appliances', 'home-kitchen.jpg'),
('Books', 'books', 'Fiction, non-fiction and educational books', 'books.jpg'),
('Sports & Fitness', 'sports-fitness', 'Sportswear, gym equipment and outdoor gear', 'sports.jpg'),
('Beauty & Personal Care', 'beauty-personal-care', 'Skincare, haircare and grooming products', 'beauty.jpg');

INSERT INTO products (category_id, name, slug, description, price, discount_price, stock, sku, image, featured) VALUES
(1, 'Wireless Bluetooth Headphones', 'wireless-bluetooth-headphones', 'Premium over-ear wireless headphones with active noise cancellation, 30-hour battery life and deep bass sound.', 2999.00, 1999.00, 50, 'ELEC-001', 'headphones.jpg', 1),
(1, 'Smartwatch Pro Series 5', 'smartwatch-pro-series-5', 'Fitness tracking smartwatch with heart rate monitor, GPS, sleep tracking and 7-day battery life.', 5999.00, 4499.00, 35, 'ELEC-002', 'smartwatch.jpg', 1),
(1, '65W Fast Charging Power Bank', 'fast-charging-power-bank', '20000mAh power bank with 65W fast charging, dual USB-C ports, digital display.', 1799.00, 1299.00, 80, 'ELEC-003', 'powerbank.jpg', 0),
(2, "Men's Slim Fit Cotton Shirt", 'mens-slim-fit-cotton-shirt', 'Breathable 100% cotton casual shirt, machine washable, available in multiple colors.', 1299.00, 899.00, 100, 'FASH-001', 'shirt.jpg', 1),
(2, "Women's Running Shoes", 'womens-running-shoes', 'Lightweight cushioned running shoes with breathable mesh upper and shock-absorbing sole.', 2499.00, 1799.00, 60, 'FASH-002', 'shoes.jpg', 1),
(2, 'Leather Wallet for Men', 'leather-wallet-for-men', 'Genuine leather bi-fold wallet with RFID protection and multiple card slots.', 899.00, 599.00, 120, 'FASH-003', 'wallet.jpg', 0),
(3, 'Non-Stick Cookware Set (5pcs)', 'non-stick-cookware-set', 'Durable non-stick cookware set including pans and pots, induction compatible.', 3499.00, 2799.00, 25, 'HOME-001', 'cookware.jpg', 0),
(3, 'LED Table Lamp', 'led-table-lamp', 'Adjustable LED desk lamp with 3 brightness modes and USB charging port.', 999.00, 749.00, 70, 'HOME-002', 'lamp.jpg', 0),
(4, 'The Art of Clean Code', 'the-art-of-clean-code', 'A practical guide to writing maintainable and readable software.', 599.00, 449.00, 40, 'BOOK-001', 'book1.jpg', 0),
(5, 'Yoga Mat with Carry Strap', 'yoga-mat-with-carry-strap', 'Anti-slip 6mm thick yoga mat, eco-friendly material, includes carry strap.', 799.00, 549.00, 90, 'SPRT-001', 'yogamat.jpg', 1),
(5, 'Adjustable Dumbbell Set', 'adjustable-dumbbell-set', 'Pair of adjustable dumbbells 2-20kg each, space saving home gym equipment.', 4999.00, 3999.00, 20, 'SPRT-002', 'dumbbell.jpg', 0),
(6, 'Vitamin C Face Serum', 'vitamin-c-face-serum', 'Brightening face serum with vitamin C and hyaluronic acid for glowing skin.', 699.00, 499.00, 150, 'BEAU-001', 'serum.jpg', 1);

INSERT INTO coupons (code, type, value, min_order_amount, max_discount, usage_limit, expires_at) VALUES
('WELCOME10', 'percent', 10.00, 500.00, 300.00, 100, DATE_ADD(CURDATE(), INTERVAL 6 MONTH)),
('FLAT200', 'flat', 200.00, 1500.00, NULL, 50, DATE_ADD(CURDATE(), INTERVAL 3 MONTH));

INSERT INTO reviews (product_id, user_id, rating, comment) VALUES
(1, 2, 5, 'Amazing sound quality and battery life. Totally worth the price!'),
(4, 2, 4, 'Good fabric quality, fits true to size.');
