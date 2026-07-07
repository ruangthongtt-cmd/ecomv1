-- =============================================================================
-- Payment Gateway Foundation (KBank / ttb placeholder)
-- =============================================================================
-- Run this migration before enabling Payment Gateway in Admin -> Settings.
-- It does not connect to any bank API yet; it prepares transaction/callback storage.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `payment_transactions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT NOT NULL,
    `order_number` VARCHAR(20) NOT NULL,
    `provider` VARCHAR(40) NOT NULL DEFAULT 'manual',
    `payment_method` VARCHAR(40) NOT NULL DEFAULT 'gateway',
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` CHAR(3) NOT NULL DEFAULT 'THB',
    `status` ENUM('created','pending','paid','failed','cancelled','expired') NOT NULL DEFAULT 'created',
    `gateway_reference` VARCHAR(120) DEFAULT NULL,
    `gateway_transaction_id` VARCHAR(120) DEFAULT NULL,
    `request_payload` LONGTEXT DEFAULT NULL,
    `response_payload` LONGTEXT DEFAULT NULL,
    `callback_payload` LONGTEXT DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `paid_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_pt_order` (`order_id`),
    KEY `idx_pt_order_number` (`order_number`),
    KEY `idx_pt_provider_status` (`provider`, `status`),
    CONSTRAINT `fk_payment_transactions_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_callback_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `transaction_id` INT UNSIGNED DEFAULT NULL,
    `provider` VARCHAR(40) NOT NULL DEFAULT '',
    `event_type` VARCHAR(80) DEFAULT NULL,
    `headers_json` LONGTEXT DEFAULT NULL,
    `payload` LONGTEXT DEFAULT NULL,
    `signature_valid` TINYINT(1) DEFAULT NULL,
    `processing_status` ENUM('received','ignored','processed','failed') NOT NULL DEFAULT 'received',
    `processing_message` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pcl_provider` (`provider`),
    KEY `idx_pcl_transaction` (`transaction_id`),
    CONSTRAINT `fk_payment_callback_logs_transaction`
        FOREIGN KEY (`transaction_id`) REFERENCES `payment_transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
