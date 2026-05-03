-- SwiftPHP schema (run via: php swift migrate)
-- Ensure DB_DATABASE in .env matches an existing database before migrating.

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

CREATE TABLE IF NOT EXISTS transactions (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference        VARCHAR(60) NOT NULL UNIQUE,
    user_id          INT UNSIGNED NULL,
    phone            VARCHAR(20)  NULL,
    bank_account     VARCHAR(50)  NULL,
    amount           DECIMAL(12,2) NOT NULL,
    currency         VARCHAR(5) DEFAULT 'TZS',
    provider         VARCHAR(20) NULL,
    gateway_type     ENUM('mobile','bank','aggregator') DEFAULT 'mobile',
    status           ENUM('pending','processing','completed','failed','refunded') DEFAULT 'pending',
    gateway_response JSON NULL,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS sessions (
    id         VARCHAR(128) PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    payload    TEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
