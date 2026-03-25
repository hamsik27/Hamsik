-- ============================================================
-- Dynamic QR Code Management System - Database Setup
-- ============================================================

CREATE DATABASE IF NOT EXISTS qr_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE qr_manager;

-- ============================================================
-- Table: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) DEFAULT NULL,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: qr_links
-- ============================================================
CREATE TABLE IF NOT EXISTS qr_links (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(255) NOT NULL,
    destination_url TEXT         NOT NULL,
    short_code      VARCHAR(20)  NOT NULL UNIQUE,
    clicks          INT          DEFAULT 0,
    is_active       TINYINT(1)   DEFAULT 1,
    notes           TEXT         DEFAULT NULL,
    qr_color        VARCHAR(10)  DEFAULT '#000000',
    qr_bg_color     VARCHAR(10)  DEFAULT '#ffffff',
    qr_logo_url     TEXT         DEFAULT NULL,
    created_at      DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: qr_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS qr_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    qr_id       INT          NOT NULL,
    ip_address  VARCHAR(45)  DEFAULT NULL,
    user_agent  TEXT         DEFAULT NULL,
    referer     TEXT         DEFAULT NULL,
    country     VARCHAR(100) DEFAULT NULL,
    visited_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (qr_id) REFERENCES qr_links(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Sample Data
-- ============================================================

-- Sample QR links
INSERT INTO qr_links (title, destination_url, short_code, clicks) VALUES
('الموقع الرسمي - Google', 'https://www.google.com', 'google01', 142),
('يوتيوب - YouTube',       'https://www.youtube.com', 'yt-main', 87),
('GitHub Repository',      'https://www.github.com', 'github01', 34);

-- ============================================================
-- NOTE: Run setup.php to create the admin account securely.
-- Default credentials after running setup.php:
--   Username : admin
--   Password : Admin@1234
-- ============================================================

-- ============================================================
-- UPGRADE: For existing installations (run if columns missing)
-- ============================================================
ALTER TABLE qr_links
  ADD COLUMN IF NOT EXISTS qr_color    VARCHAR(10) DEFAULT '#000000',
  ADD COLUMN IF NOT EXISTS qr_bg_color VARCHAR(10) DEFAULT '#ffffff',
  ADD COLUMN IF NOT EXISTS qr_logo_url TEXT        DEFAULT NULL;
