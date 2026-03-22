-- EA Gold Trading Database Schema
-- Run this in your IONOS phpMyAdmin

CREATE DATABASE IF NOT EXISTS eagoldtrading;
USE eagoldtrading;

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id VARCHAR(36) PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    product_type ENUM('standard', 'configured') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('ETH', 'USDT') NOT NULL,
    status ENUM('pending', 'verified', 'rejected', 'downloaded') DEFAULT 'pending',
    verification_token VARCHAR(64) DEFAULT NULL,
    download_token VARCHAR(64) DEFAULT NULL,
    download_used TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    verified_at DATETIME DEFAULT NULL,
    INDEX idx_verification_token (verification_token),
    INDEX idx_download_token (download_token),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
