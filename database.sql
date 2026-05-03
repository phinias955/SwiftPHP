-- SwiftPHP Database Setup
--
-- Option A — Laravel-style CLI (recommended after first .env setup):
--   php swift migrate
--   (Creates tables from database/migrations/*.sql and records them in `migrations`.)
--
-- Option B — Manual import (creates database + tables in one file):
--   mysql -u root -p < database.sql
--
-- Align DB name: this file uses swiftphp_db; set DB_DATABASE in .env to match or edit below.

CREATE DATABASE IF NOT EXISTS swiftphp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE swiftphp_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(120) NOT NULL,
    email               VARCHAR(180) NOT NULL UNIQUE,
    password            VARCHAR(255) NOT NULL,
    role                ENUM('user','admin') DEFAULT 'user',
    reset_token         VARCHAR(100) NULL,
    reset_token_expires DATETIME NULL,
    created_at          DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference        VARCHAR(60) NOT NULL UNIQUE,
    user_id          INT UNSIGNED NULL,
    phone            VARCHAR(20)  NULL,
    bank_account     VARCHAR(50)  NULL,
    amount           DECIMAL(12,2) NOT NULL,
    currency         VARCHAR(5) DEFAULT 'TZS',
    provider         VARCHAR(20) NULL,
    -- provider values: mpesa | tigo | airtel | halotel | selcom | azampay
    --                  crdb | nmb | stanbic | dtb
    gateway_type     ENUM('mobile','bank','aggregator') DEFAULT 'mobile',
    status           ENUM('pending','processing','completed','failed','refunded') DEFAULT 'pending',
    gateway_response JSON NULL,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Sessions (optional — if you want DB sessions)
CREATE TABLE IF NOT EXISTS sessions (
    id         VARCHAR(128) PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    payload    TEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
