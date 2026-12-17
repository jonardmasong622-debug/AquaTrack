-- AquaTrack — Mineral Water Delivery Management System
-- Import in phpMyAdmin (Import tab) to set up or add any missing AquaTrack tables.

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE users ENGINE=InnoDB;

-- Sample account for testing the login page.
-- Username: admin   Password: admin123
-- (the password below is a bcrypt hash — never store plain-text passwords)
INSERT IGNORE INTO users (full_name, username, password, role, contact_no) VALUES
('Jonard Masong', 'admin', '$2y$10$IapI7j6jFoAD8x8ei9S52OvOZG7pUNHE834LpIGL6g8Hwgsaaah.y', 'Owner', '09171234567');

CREATE TABLE IF NOT EXISTS products (
    product_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_name   VARCHAR(100) NOT NULL,
    unit_price     DECIMAL(10,2) UNSIGNED NOT NULL,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Example catalog values for testing; update the prices and stock for your business.
INSERT IGNORE INTO products (product_id, product_name, unit_price, stock_quantity) VALUES
(1, '5-Gallon Refill', 35.00, 100),
(2, '5-Gallon Container with Water', 250.00, 20);

CREATE TABLE IF NOT EXISTS orders (
    order_id          INT AUTO_INCREMENT PRIMARY KEY,
    created_by        INT NOT NULL,
    customer_name     VARCHAR(100) NOT NULL,
    customer_contact  VARCHAR(30) NOT NULL,
    delivery_address  VARCHAR(255) NOT NULL,
    total_amount      DECIMAL(10,2) UNSIGNED NOT NULL,
    amount_paid       DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00,
    payment_status    ENUM('Unpaid', 'Partially Paid', 'Paid') NOT NULL DEFAULT 'Unpaid',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_created_by FOREIGN KEY (created_by)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    product_id    INT NOT NULL,
    quantity      INT UNSIGNED NOT NULL,
    unit_price    DECIMAL(10,2) UNSIGNED NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders (order_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id)
        REFERENCES products (product_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
    payment_id   INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    recorded_by  INT NOT NULL,
    amount       DECIMAL(10,2) UNSIGNED NOT NULL,
    method       ENUM('Cash', 'GCash', 'Bank Transfer') NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id)
        REFERENCES orders (order_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_payments_recorded_by FOREIGN KEY (recorded_by)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS deliveries (
    delivery_id  INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL UNIQUE,
    status       ENUM('Pending', 'Out for delivery', 'Delivered') NOT NULL DEFAULT 'Pending',
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    delivered_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT fk_deliveries_order FOREIGN KEY (order_id)
        REFERENCES orders (order_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
