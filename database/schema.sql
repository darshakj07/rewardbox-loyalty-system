-- =====================================================================
-- RewardBox – Smart Customer Loyalty Rewards System
-- Database Schema for MySQL / MariaDB (Compatible with MariaDB 10.4+)
-- =====================================================================

-- 1. Create database if it does not exist and set UTF-8 encoding
CREATE DATABASE IF NOT EXISTS `rewardbox`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `rewardbox`;

-- Disable foreign key checks during creation/reset
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Table 1: users
-- Stores customer accounts and factory owner/administrator accounts.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    `current_points_balance` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role_status` (`role`, `status`),
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 2: products
-- Manufactured physical products sold in boxes with points allocation.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `points_per_box` INT UNSIGNED NOT NULL DEFAULT 10,
    `image_path` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_products_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 3: code_batches
-- Groups of generated codes created by admin for a packaging run.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `code_batches`;
CREATE TABLE `code_batches` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `batch_number` VARCHAR(64) NOT NULL UNIQUE,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity_generated` INT UNSIGNED NOT NULL,
    `points_per_code` INT UNSIGNED NOT NULL,
    `created_by_admin_id` INT UNSIGNED NOT NULL,
    `notes` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_batches_product` FOREIGN KEY (`product_id`) 
        REFERENCES `products` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_batches_admin` FOREIGN KEY (`created_by_admin_id`) 
        REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 4: product_codes
-- Holds the individual box codes.
-- public_box_uid: Encoded on exterior QR code (safe, directs to claim page).
-- secret_code_hash: SHA-256 hash of concealed inner scratch/peel code.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `product_codes`;
CREATE TABLE `product_codes` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `batch_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `public_box_uid` VARCHAR(36) NOT NULL UNIQUE,
    `secret_code_hash` VARCHAR(64) NOT NULL UNIQUE,
    `secret_code_prefix` VARCHAR(4) NOT NULL,
    `points_value` INT UNSIGNED NOT NULL,
    `status` ENUM('active', 'claimed', 'revoked') NOT NULL DEFAULT 'active',
    `claimed_by_user_id` INT UNSIGNED NULL,
    `claimed_at` DATETIME NULL,
    `claim_ip` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_codes_batch` FOREIGN KEY (`batch_id`) 
        REFERENCES `code_batches` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_codes_product` FOREIGN KEY (`product_id`) 
        REFERENCES `products` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_codes_user` FOREIGN KEY (`claimed_by_user_id`) 
        REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_codes_hash_status` (`secret_code_hash`, `status`),
    INDEX `idx_codes_box_uid` (`public_box_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 5: points_ledger
-- Audit-grade points ledger. Every point earned, held, spent, or refunded
-- is recorded here as an immutable transaction.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `points_ledger`;
CREATE TABLE `points_ledger` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `transaction_type` ENUM('earned_claim', 'redeemed_hold', 'redeemed_fulfill', 'redeemed_refund', 'admin_adjustment') NOT NULL,
    `points` INT NOT NULL,
    `balance_after` INT NOT NULL,
    `reference_type` ENUM('product_codes', 'redemptions', 'audit_logs', 'system') NOT NULL,
    `reference_id` BIGINT UNSIGNED NULL,
    `description` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ledger_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) ON DELETE RESTRICT,
    INDEX `idx_ledger_user_date` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 6: rewards
-- Catalog of rewards that customers can redeem using earned points.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `rewards`;
CREATE TABLE `rewards` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `points_required` INT UNSIGNED NOT NULL,
    `stock_quantity` INT UNSIGNED NOT NULL DEFAULT 0,
    `image_url` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_rewards_active_points` (`is_active`, `points_required`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 7: redemptions
-- Tracks redemption requests submitted by customers and their lifecycle.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `redemptions`;
CREATE TABLE `redemptions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `redemption_code` VARCHAR(32) NOT NULL UNIQUE,
    `user_id` INT UNSIGNED NOT NULL,
    `reward_id` INT UNSIGNED NOT NULL,
    `points_spent` INT UNSIGNED NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected', 'fulfilled') NOT NULL DEFAULT 'pending',
    `shipping_address` TEXT NULL,
    `notes` TEXT NULL,
    `admin_notes` TEXT NULL,
    `processed_by_admin_id` INT UNSIGNED NULL,
    `processed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_redemptions_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_redemptions_reward` FOREIGN KEY (`reward_id`) 
        REFERENCES `rewards` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_redemptions_admin` FOREIGN KEY (`processed_by_admin_id`) 
        REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_redemptions_user_status` (`user_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 8: audit_logs
-- Immutable log of security and administrative actions.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(64) NOT NULL,
    `entity_type` VARCHAR(64) NOT NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `old_values` LONGTEXT NULL,
    `new_values` LONGTEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_audit_action_date` (`action`, `created_at`),
    INDEX `idx_audit_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table 9: rate_limit_logs
-- Tracks failed attempts to prevent brute-forcing of codes and passwords.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `rate_limit_logs`;
CREATE TABLE `rate_limit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `action_key` VARCHAR(64) NOT NULL,
    `identifier` VARCHAR(100) NOT NULL,
    `attempt_count` INT UNSIGNED NOT NULL DEFAULT 1,
    `first_attempt_at` DATETIME NOT NULL,
    `last_attempt_at` DATETIME NOT NULL,
    `is_blocked` TINYINT(1) NOT NULL DEFAULT 0,
    `blocked_until` DATETIME NULL,
    INDEX `idx_rate_limit_lookup` (`action_key`, `identifier`, `last_attempt_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;
