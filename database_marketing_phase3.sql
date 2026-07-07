-- =============================================================
-- Marketing Automation (Phase 3C)
--   Smart broadcasts, daily branch alerts, new-arrival pings,
--   SEO booster — all driven by data already in ERP + review
--   campaigns. Safe to run multiple times (IF NOT EXISTS).
-- =============================================================

-- Subscribers for automated alerts (daily branch summary, new arrival, etc.)
CREATE TABLE IF NOT EXISTS `marketing_alert_subscribers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `label` VARCHAR(120) NOT NULL,
    `channel` ENUM('line','telegram','email') NOT NULL DEFAULT 'line',
    `address` VARCHAR(255) NOT NULL COMMENT 'LINE userId/groupId, telegram chat id, or email',
    `alert_types` VARCHAR(255) NOT NULL DEFAULT 'daily_branch'
        COMMENT 'CSV of: daily_branch,new_arrival,low_stock,broadcast_summary',
    `branch_filter` VARCHAR(120) NULL DEFAULT NULL
        COMMENT 'Optional: only this branch shortcode (e.g. PTN). Empty = all.',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_channel` (`channel`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Broadcasts (campaign-level container)
CREATE TABLE IF NOT EXISTS `marketing_broadcasts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(180) NOT NULL,
    `segment_key` VARCHAR(60) NOT NULL COMMENT 'Key into marketing_segments registry',
    `segment_params_json` TEXT NULL DEFAULT NULL COMMENT 'JSON parameters for the segment',
    `channel` ENUM('line','email','telegram','line_oa_broadcast') NOT NULL DEFAULT 'email',
    `subject` VARCHAR(200) NULL DEFAULT NULL,
    `message_text` MEDIUMTEXT NOT NULL,
    `status` ENUM('draft','queued','running','sent','failed','cancelled') NOT NULL DEFAULT 'draft',
    `scheduled_at` DATETIME NULL DEFAULT NULL,
    `started_at` DATETIME NULL DEFAULT NULL,
    `finished_at` DATETIME NULL DEFAULT NULL,
    `recipients_total` INT UNSIGNED NOT NULL DEFAULT 0,
    `recipients_sent` INT UNSIGNED NOT NULL DEFAULT 0,
    `recipients_failed` INT UNSIGNED NOT NULL DEFAULT 0,
    `error_message` TEXT NULL DEFAULT NULL,
    `created_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_status` (`status`, `scheduled_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Per-recipient log for each broadcast
CREATE TABLE IF NOT EXISTS `marketing_broadcast_log` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `broadcast_id` INT UNSIGNED NOT NULL,
    `recipient_label` VARCHAR(200) NULL DEFAULT NULL,
    `recipient_address` VARCHAR(255) NOT NULL,
    `channel` ENUM('line','email','telegram','line_oa_broadcast') NOT NULL,
    `status` ENUM('pending','sent','failed','skipped') NOT NULL DEFAULT 'pending',
    `error_message` TEXT NULL DEFAULT NULL,
    `sent_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_broadcast_status` (`broadcast_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SEO booster log — tracks any automated meta-title/description rewrites
CREATE TABLE IF NOT EXISTS `marketing_seo_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `field` ENUM('meta_title','meta_description','meta_keywords') NOT NULL,
    `old_value` TEXT NULL DEFAULT NULL,
    `new_value` TEXT NULL DEFAULT NULL,
    `reason` VARCHAR(200) NOT NULL DEFAULT 'top_seller',
    `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_product` (`product_id`, `field`),
    KEY `idx_applied` (`applied_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dedup table so a product only gets a "new arrival" ping once
CREATE TABLE IF NOT EXISTS `marketing_new_arrival_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `erp_product_id` INT UNSIGNED NULL DEFAULT NULL,
    `channel` VARCHAR(40) NOT NULL DEFAULT 'line',
    `alerted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_product_channel` (`product_id`, `channel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================================
-- SEO meta columns on products (used by SEO booster + product page)
-- =============================================================
ALTER TABLE `products`
    ADD COLUMN IF NOT EXISTS `meta_title` VARCHAR(200) NULL DEFAULT NULL AFTER `description`,
    ADD COLUMN IF NOT EXISTS `meta_description` VARCHAR(320) NULL DEFAULT NULL AFTER `meta_title`,
    ADD COLUMN IF NOT EXISTS `meta_keywords` VARCHAR(500) NULL DEFAULT NULL AFTER `meta_description`,
    ADD COLUMN IF NOT EXISTS `meta_auto_generated` TINYINT(1) NOT NULL DEFAULT 0
        COMMENT '1 = filled by SEO booster (safe to overwrite); 0 = human-edited (do not touch)'
        AFTER `meta_keywords`;

-- =============================================================
-- Settings — switches for each automation
-- =============================================================
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
    ('marketing_daily_alert_enabled', '0'),
    ('marketing_daily_alert_time', '08:30'),
    ('marketing_daily_alert_below_avg_pct', '30'),
    ('marketing_new_arrival_enabled', '0'),
    ('marketing_new_arrival_lookback_hours', '36'),
    ('marketing_new_arrival_channel', 'line'),
    ('marketing_seo_booster_enabled', '0'),
    ('marketing_seo_booster_top_n', '20'),
    ('marketing_seo_booster_period_days', '14'),
    ('marketing_broadcasts_enabled', '1'),
    ('marketing_broadcasts_batch_size', '40'),
    ('marketing_broadcasts_throttle_ms', '500')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;
