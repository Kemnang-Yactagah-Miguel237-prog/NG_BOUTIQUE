-- NG Business E-Commerce Database Schema
-- Created for Laragon (MySQL)

CREATE DATABASE IF NOT EXISTS ng_business CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ng_business;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('customer','admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name_en VARCHAR(100) NOT NULL,
    name_fr VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name_en VARCHAR(200) NOT NULL,
    name_fr VARCHAR(200) NOT NULL,
    description_en TEXT,
    description_fr TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255),
    sizes VARCHAR(100),
    colors VARCHAR(200),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    payment_method ENUM('orange_money','mtn_momo','airtel_money') NOT NULL,
    payment_status ENUM('unpaid','paid') DEFAULT 'unpaid',
    payment_ref VARCHAR(100),
    shipping_address TEXT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Order items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    size VARCHAR(20),
    color VARCHAR(50),
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Insert default admin
INSERT INTO users (name, email, password, role) VALUES
('Admin NG', 'admin@ngbusiness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- Default password: password

-- Insert sample categories
INSERT INTO categories (name_en, name_fr) VALUES
('Men\'s Clothing', 'Vêtements Hommes'),
('Women\'s Clothing', 'Vêtements Femmes'),
('Traditional Wear', 'Tenues Traditionnelles'),
('Accessories', 'Accessoires'),
('Footwear', 'Chaussures');

-- Insert sample products
INSERT INTO products (category_id, name_en, name_fr, description_en, description_fr, price, stock, sizes, colors) VALUES
(1, 'Classic Polo Shirt', 'Polo Classique', 'Premium quality polo shirt', 'Polo de qualité supérieure', 15000, 50, 'S,M,L,XL,XXL', 'White,Black,Navy,Red'),
(2, 'Elegant Dress', 'Robe Élégante', 'Beautiful evening dress', 'Belle robe de soirée', 35000, 30, 'S,M,L,XL', 'Black,Red,Blue'),
(3, 'Ankara Set', 'Ensemble Ankara', 'Traditional Ankara fabric set', 'Ensemble en tissu Ankara traditionnel', 45000, 20, 'S,M,L,XL,XXL', 'Multicolor'),
(1, 'Slim Fit Jeans', 'Jean Slim', 'Modern slim fit denim jeans', 'Jean denim coupe slim moderne', 25000, 40, '28,30,32,34,36', 'Blue,Black,Grey'),
(2, 'Casual Blouse', 'Blouse Casual', 'Light and comfortable blouse', 'Blouse légère et confortable', 18000, 35, 'S,M,L,XL', 'White,Pink,Yellow');
