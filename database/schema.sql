-- Database Schema for lelang.maka.id
-- Storage Engine: InnoDB (Required for row-level locking & ACID transactions)
-- Charset: utf8mb4_unicode_ci

CREATE DATABASE IF NOT EXISTS `lelang_maka`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lelang_maka`;

-- ---------------------------------------------------------
-- Table 1: users (Database User / Karyawan & Admin)
-- Note: Employee login uses NIP only (pin_hash is NULL).
--       Admin login uses NIP/Email + Bcrypt password stored in pin_hash.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nip` VARCHAR(30) NOT NULL,
  `pin_hash` VARCHAR(255) NULL DEFAULT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NULL DEFAULT NULL,
  `phone` VARCHAR(20) NULL DEFAULT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_nip` (`nip`),
  KEY `idx_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 2: assets (Database Aset yang Dilelang)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assets` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `asset_code` VARCHAR(50) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `images` JSON NOT NULL,
  `open_bid` DECIMAL(15, 2) NOT NULL,
  `bid_increment` DECIMAL(15, 2) NOT NULL DEFAULT 100000.00,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NOT NULL,
  `status` ENUM('draft', 'active', 'closed') NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_assets_code` (`asset_code`),
  KEY `idx_assets_status_time` (`status`, `start_time`, `end_time`),
  KEY `idx_assets_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 3: biddings (Database Penawaran & Riwayat Bidding)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `biddings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `asset_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `bid_amount` DECIMAL(15, 2) NOT NULL,
  `is_highest` TINYINT(1) NOT NULL DEFAULT 0,
  `bid_time` TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (`id`),
  KEY `idx_biddings_asset_highest` (`asset_id`, `is_highest`, `bid_amount`),
  KEY `idx_biddings_asset_time` (`asset_id`, `bid_time`),
  KEY `idx_biddings_user` (`user_id`),
  CONSTRAINT `fk_biddings_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_biddings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 4: site_settings (Database CMS Tampilan & Konfigurasi)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
