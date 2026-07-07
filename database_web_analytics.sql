-- =============================================================================
-- Web Analytics (First-party)
-- Unified event store for page views + click events (add_to_cart, buy_now,
-- view_cart, begin_checkout, purchase, click_directions, ...).
--
-- Privacy: stores ip_hash (sha256) only, never the raw IP.
-- Idempotent: safe to re-run.
-- =============================================================================

CREATE TABLE IF NOT EXISTS `analytics_events` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `visitor_id` CHAR(32) NOT NULL COMMENT 'long-lived cookie (~365d) = unique visitor',
    `session_id` CHAR(32) NOT NULL COMMENT 'session cookie (30m sliding)',
    `event_type` VARCHAR(40) NOT NULL COMMENT 'pageview|add_to_cart|buy_now|view_cart|begin_checkout|purchase|click_directions|remove_from_cart|...',
    `page_path`  VARCHAR(255) NOT NULL,
    `page_type`  VARCHAR(40) NULL COMMENT 'home|product|products|cart|checkout|location|post|...',
    `ref_id`     INT NULL COMMENT 'product_id / location_id / etc.',
    `title`      VARCHAR(255) NULL,
    `referrer`   VARCHAR(255) NULL,
    `utm_source` VARCHAR(80) NULL,
    `utm_medium` VARCHAR(80) NULL,
    `utm_campaign` VARCHAR(80) NULL,
    `device`     ENUM('mobile','tablet','desktop') NULL,
    `lang`       VARCHAR(5) NULL,
    `country_code` VARCHAR(2) NULL,
    `ip_hash`    CHAR(64) NULL COMMENT 'sha256(ip + salt) — no raw IP stored',
    `user_agent` VARCHAR(255) NULL,
    `is_bot`     TINYINT(1) NOT NULL DEFAULT 0,
    `value`      DECIMAL(10,2) NULL COMMENT 'order total / product price',
    `meta_json`  JSON NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ae_type_time` (`event_type`, `created_at`),
    KEY `idx_ae_time` (`created_at`),
    KEY `idx_ae_session` (`session_id`),
    KEY `idx_ae_visitor` (`visitor_id`),
    KEY `idx_ae_path` (`page_path`),
    KEY `idx_ae_ref` (`ref_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings -------------------------------------------------------------------
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
    ('analytics_enabled', '1'),
    ('analytics_retention_days', '180')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;
