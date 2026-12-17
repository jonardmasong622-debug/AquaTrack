-- AquaTrack — Mineral Water Delivery Management System
-- Run this once in phpMyAdmin (Import tab) to set everything up.

CREATE DATABASE IF NOT EXISTS water_db;
USE water_db;

CREATE TABLE IF NOT EXISTS users (
    user_id    INT AUTO_INCREMENT PRIMARY KEY,
    full_name  VARCHAR(100) NOT NULL,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('Owner', 'Office Staff', 'Delivery Staff') NOT NULL DEFAULT 'Office Staff',
    contact_no VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample account for testing the login page.
-- Username: admin   Password: admin123
-- (the password below is a bcrypt hash — never store plain-text passwords)
INSERT INTO users (full_name, username, password, role, contact_no) VALUES
('Jonard Masong', 'admin', '$2y$10$IapI7j6jFoAD8x8ei9S52OvOZG7pUNHE834LpIGL6g8Hwgsaaah.y', 'Owner', '09171234567');
