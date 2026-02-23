-- Secure Student Management System Database Schema
-- Normalized to 3rd Normal Form (3NF)

CREATE DATABASE IF NOT EXISTS infosec_lab2;
USE infosec_lab2;

-- Drop tables if they exist (for fresh start)
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS users;

-- Users table with secure password storage
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Students table with foreign key constraint
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address VARCHAR(255),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_email (email),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user
-- Username: admin
-- Password: Admin@12345 (hashed with PASSWORD_BCRYPT)
INSERT INTO users (username, password, role, created_at) 
VALUES ('admin', '$2y$10$5Kbfiv\Vc7OmyILhbIPjVfunQv.bH3aAqkTdBXDInXgudGEiyoXUWKG', 'admin', NOW());
