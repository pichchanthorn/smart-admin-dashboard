CREATE DATABASE IF NOT EXISTS smart_admin_dashboard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_admin_dashboard;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(25) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    sku VARCHAR(80) NOT NULL UNIQUE,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (name, email, password, role)
VALUES
('System Admin', 'admin@smart.com', '$2y$10$aJKbLMQjw5g83JSvtRhLFeqx0XisXiRCQX4CylMkWs1uuxupMmhvS', 'admin'),
('Normal User', 'user@smart.com', '$2y$10$aJKbLMQjw5g83JSvtRhLFeqx0XisXiRCQX4CylMkWs1uuxupMmhvS', 'user')
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO students (student_code, name, email, phone)
VALUES
('STU001', 'John Doe', 'john@student.com', '012345678'),
('STU002', 'Jane Smith', 'jane@student.com', '098765432')
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO products (name, sku, price, stock)
VALUES
('Laptop Pro 14', 'SKU-LAP-14', 1299.99, 10),
('Wireless Mouse', 'SKU-MOU-01', 25.50, 120)
ON DUPLICATE KEY UPDATE sku = VALUES(sku);