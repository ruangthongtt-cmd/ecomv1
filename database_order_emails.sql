-- Order email log (admin → customer replies from order detail)
-- Table is also auto-created by order_emails_ensure_table() on first use.

CREATE TABLE IF NOT EXISTS `order_email_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `admin_id` INT UNSIGNED NULL DEFAULT NULL,
    `template_key` VARCHAR(50) NULL DEFAULT NULL,
    `recipient_email` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body_html` MEDIUMTEXT NOT NULL,
    `status` ENUM('sent','failed') NOT NULL DEFAULT 'sent',
    `error_message` VARCHAR(500) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_email_log_order` (`order_id`),
    KEY `idx_order_email_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
