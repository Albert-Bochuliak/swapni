-- Create database
CREATE DATABASE IF NOT EXISTS swapni_marketplace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE swapni_marketplace;

-- Create orders table
CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    marketplace VARCHAR(50) NOT NULL,
    external_order_id VARCHAR(100) NOT NULL,
    UNIQUE KEY unique_marketplace_order (marketplace, external_order_id),
    
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_street VARCHAR(255) NOT NULL,
    customer_city VARCHAR(100) NOT NULL,
    customer_postal_code VARCHAR(20) NOT NULL,
    
    status VARCHAR(50) NOT NULL DEFAULT 'pending',
    shipment_id VARCHAR(100),
    tracking_number VARCHAR(100),
    failure_reason LONGTEXT,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_marketplace (marketplace),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
