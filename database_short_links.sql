-- =============================================================================
-- Short Links + UTM Builder
-- First-party Bitly-style links with click tracking and QR-ready URLs.
-- Safe to re-run.
-- =============================================================================

CREATE TABLE IF NOT EXISTS `short_links` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(80) NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `destination_url` TEXT NOT NULL,
    `utm_source` VARCHAR(80) NULL,
    `utm_medium` VARCHAR(80) NULL,
    `utm_campaign` VARCHAR(80) NULL,
    `utm_content` VARCHAR(80) NULL,
    `utm_term` VARCHAR(80) NULL,
    `notes` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `expires_at` DATETIME NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_short_links_slug` (`slug`),
    KEY `idx_short_links_active` (`is_active`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `short_link_clicks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `short_link_id` INT UNSIGNED NOT NULL,
    `visitor_id` CHAR(32) NULL,
    `session_id` CHAR(32) NULL,
    `ip_hash` CHAR(64) NULL,
    `user_agent` VARCHAR(255) NULL,
    `device` ENUM('mobile','tablet','desktop') NULL,
    `referrer` VARCHAR(255) NULL,
    `is_bot` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_slc_link_time` (`short_link_id`, `created_at`),
    KEY `idx_slc_visitor` (`visitor_id`),
    CONSTRAINT `fk_slc_short_link` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
