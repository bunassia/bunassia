-- ============================================
-- Bunassia Admin Panel - Database Schema
-- ============================================
-- Run this file in phpMyAdmin or MySQL CLI to set up the database.
-- Default admin login: username = admin, password = admin123

CREATE DATABASE IF NOT EXISTS bunassia_admin;
USE bunassia_admin;

-- ============================================
-- Table: admin_users
-- Stores admin login credentials
-- ============================================
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table: categories
-- Product categories
-- ============================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table: products
-- Main product inventory table
-- ============================================
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    category_id INT DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table: orders (placeholder)
-- ============================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table: users (placeholder)
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Seed data: Default admin user
-- Password: admin123 (bcrypt hashed)
-- ============================================
-- IMPORTANT: Generate a fresh password hash and replace below.
-- Run: php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
INSERT INTO admin_users (username, email, password) VALUES
('admin', 'admin@bunassia.com', '$2y$10$wCysXxoqN21DCEnnXg7wueteXM4/N0O8Ik.u7KH190HxRuOiIPCX2')
ON DUPLICATE KEY UPDATE username = username;

-- ============================================
-- Seed data: Sample categories
-- ============================================
INSERT INTO categories (name) VALUES
('Single Origin'),
('Blends'),
('Organic'),
('Roasted')
ON DUPLICATE KEY UPDATE name = name;

-- ============================================
-- Seed data: Coffee products
-- ============================================
INSERT INTO products (name, description, price, category_id, stock, image) VALUES
('Yirgacheffe Natural', 'Floral notes with citrus and blueberry', 24.99, 1, 50, NULL),
('Sidamo Washed', 'Complex with wine and chocolate notes', 22.99, 1, 45, NULL),
('Harrar Longberry', 'Bold with mocha and spice undertones', 26.99, 1, 60, NULL),
('Limu Washed', 'Spicy with hints of cardamom', 21.99, 1, 55, NULL),
('Guji Highland Organic', 'Bright with bergamot and jasmine', 28.99, 3, 40, NULL),
('Djimmah Grade 1', 'Smooth with berry and cocoa notes', 19.99, 1, 70, NULL),
('Teppi Anaerobic', 'Complex fruity with wine notes', 34.99, 1, 25, NULL),
('Kaffa Forest Blend', 'Rich with earthy chocolate tones', 18.99, 2, 80, NULL),
('Ethiopian Breakfast Blend', 'Smooth medium roast, perfect for morning', 16.99, 2, 100, NULL),
('Dark Roast Espresso Blend', 'Bold and intense with crema', 20.99, 4, 65, NULL)
ON DUPLICATE KEY UPDATE name = name;
