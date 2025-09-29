-- TINDAHAN Database Schema

-- Create database
CREATE DATABASE IF NOT EXISTS tindahan;
USE tindahan;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('admin', 'user') DEFAULT 'user',
    department VARCHAR(50),
    last_login DATETIME,
    account_created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    category_id INT,
    stock_level INT DEFAULT 0,
    expiry_date DATE,
    price DECIMAL(10,2),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Sales table
CREATE TABLE IF NOT EXISTS sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT,
    quantity INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    sale_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Inventory logs table
CREATE TABLE IF NOT EXISTS inventory_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT,
    action ENUM('add', 'remove', 'update') NOT NULL,
    quantity INT NOT NULL,
    reason TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert sample data
INSERT INTO users (username, password, full_name, email, phone, role, department) VALUES
('user1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator User', 'admin@tindahan.com', '+63 912 345 6789', 'admin', 'Management'),
('user2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Regular User', 'user@tindahan.com', '+63 987 654 3210', 'user', 'Sales');

INSERT INTO categories (name, description) VALUES
('Grains', 'Rice, wheat, and other grains'),
('Household', 'Household items and supplies'),
('Canned Food', 'Canned goods and preserved food'),
('Dairy', 'Milk, cheese, and dairy products'),
('Frozen Food', 'Frozen meats and vegetables'),
('Snacks', 'Snacks and confectionery'),
('Drinks', 'Beverages and drinks');

INSERT INTO products (name, category_id, stock_level, expiry_date, price) VALUES
('Rice 25kg', 1, 45, '2024-06-15', 1200.00),
('Cooking Oil 1L', 2, 3, '2024-03-20', 150.00),
('Canned Tuna', 3, 0, '2024-01-10', 45.00),
('Sugar 1kg', 2, 32, '2024-08-30', 80.00),
('Milk Powder 500g', 4, 15, '2024-05-22', 200.00),
('Instant Noodles', 6, 2, '2024-04-18', 25.00),
('Potato Chips', 6, 24, '2024-07-10', 35.00),
('Cheese Slices', 4, 18, '2024-04-30', 120.00),
('Frozen Chicken', 5, 12, '2024-09-15', 250.00),
('Bottled Water 1L', 7, 36, '2025-12-31', 20.00),
('Corn Kernels', 3, 20, '2024-10-20', 40.00),
('Detergent Powder', 2, 8, '2024-11-30', 180.00);

-- Insert sample sales data
INSERT INTO sales (product_id, quantity, total_amount, sale_date) VALUES
(1, 5, 6000.00, '2024-01-15 10:30:00'),
(2, 2, 300.00, '2024-01-15 11:00:00'),
(4, 3, 240.00, '2024-01-15 14:20:00'),
(5, 1, 200.00, '2024-01-15 16:45:00'),
(7, 4, 140.00, '2024-01-16 09:15:00'),
(8, 2, 240.00, '2024-01-16 13:30:00'),
(10, 6, 120.00, '2024-01-16 17:00:00'),
(1, 3, 3600.00, '2024-01-17 10:00:00'),
(4, 2, 160.00, '2024-01-17 12:30:00'),
(6, 1, 25.00, '2024-01-17 15:45:00');
