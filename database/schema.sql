-- Database Schema for lelang.maka.id
-- Storage Engine: InnoDB (Required for row-level locking & ACID transactions)
-- Charset: utf8mb4_unicode_ci

CREATE DATABASE IF NOT EXISTS `lelang_maka`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lelang_maka`;

-- ---------------------------------------------------------
-- Table 1: companies (Perusahaan Pemilik Aset & Rekening)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `companies` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `bank_name` VARCHAR(100) NOT NULL DEFAULT 'BCA',
  `account_number` VARCHAR(80) NOT NULL DEFAULT '-',
  `account_holder` VARCHAR(150) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_companies_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 2: users (Database User / Karyawan & Admin)
-- Roles:
--   super_admin   = Super Admin
--   admin_aset    = Admin Aset Lelang (Sahril, Niar, Rini, Marcel)
--   admin_finance = Admin Finance (Rinto, Rayi, Retha, Bayu)
--   user          = User Lelang (Karyawan)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nip` VARCHAR(30) NOT NULL,
  `pin_hash` VARCHAR(255) NULL DEFAULT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NULL DEFAULT NULL,
  `phone` VARCHAR(20) NULL DEFAULT NULL,
  `role` ENUM('user', 'super_admin', 'admin_aset', 'admin_finance') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_nip` (`nip`),
  KEY `idx_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 3: assets (Database Aset yang Dilelang)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assets` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `company_id` INT NULL DEFAULT NULL,
  `asset_code` VARCHAR(50) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `specifications` TEXT NULL DEFAULT NULL,
  `images` JSON NOT NULL,
  `open_bid` DECIMAL(15, 2) NOT NULL,
  `bid_increment` DECIMAL(15, 2) NOT NULL DEFAULT 100000.00,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NOT NULL,
  `status` ENUM('draft', 'active', 'closed') NOT NULL DEFAULT 'draft',
  `closed_notified_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_assets_code` (`asset_code`),
  KEY `idx_assets_status_time` (`status`, `start_time`, `end_time`),
  KEY `idx_assets_category` (`category`),
  KEY `idx_assets_company` (`company_id`),
  CONSTRAINT `fk_assets_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 4: biddings (Database Penawaran & Riwayat Bidding)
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
-- Table 5: auction_payments (Bukti Bayar Pemenang Lelang)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `auction_payments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `asset_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `company_id` INT NULL DEFAULT NULL,
  `amount` DECIMAL(15, 2) NOT NULL,
  `proof_image` VARCHAR(255) NOT NULL,
  `notes` TEXT NULL DEFAULT NULL,
  `status` ENUM('pending_verification', 'verified', 'rejected') NOT NULL DEFAULT 'pending_verification',
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_by` INT NULL DEFAULT NULL,
  `verified_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_asset` (`asset_id`),
  KEY `idx_payments_user` (`user_id`),
  KEY `idx_payments_status` (`status`),
  CONSTRAINT `fk_payments_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 6: notifications (Notifikasi Outbid, Menang, & GA)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `asset_id` INT NULL DEFAULT NULL,
  `type` VARCHAR(40) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `action_url` VARCHAR(255) NULL DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
  KEY `idx_notifications_asset` (`asset_id`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 7: email_logs (Audit Log Email Invoice & Notifikasi)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `asset_id` INT NULL DEFAULT NULL,
  `user_id` INT NULL DEFAULT NULL,
  `recipient_email` VARCHAR(150) NOT NULL,
  `recipient_name` VARCHAR(120) NOT NULL DEFAULT '',
  `email_type` VARCHAR(40) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `body_html` MEDIUMTEXT NOT NULL,
  `delivery_status` VARCHAR(40) NOT NULL DEFAULT 'logged',
  `error_message` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_logs_asset` (`asset_id`),
  KEY `idx_email_logs_type` (`email_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table 8: site_settings (Database CMS Tampilan & Konfigurasi)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
