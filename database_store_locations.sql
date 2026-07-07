-- =============================================================================
-- Store locations (Our Stores) — run once on existing DB
-- Safe to re-run: CREATE TABLE IF NOT EXISTS
-- =============================================================================

CREATE TABLE IF NOT EXISTS `store_locations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(220) NOT NULL,
    `province_key` VARCHAR(50) NOT NULL DEFAULT 'other' COMMENT 'bangkok, chiang_mai, ...',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `name_en` VARCHAR(500) DEFAULT NULL,
    `name_th` VARCHAR(500) DEFAULT NULL,
    `name_cn` VARCHAR(500) DEFAULT NULL,
    `address_en` TEXT,
    `address_th` TEXT,
    `address_cn` TEXT,
    `directions_en` TEXT,
    `directions_th` TEXT,
    `directions_cn` TEXT,
    `body_en` LONGTEXT,
    `body_th` LONGTEXT,
    `body_cn` LONGTEXT,
    `meta_description` TEXT,
    `phone` VARCHAR(100) DEFAULT NULL,
    `line_id` VARCHAR(200) DEFAULT NULL,
    `opening_hours` TEXT,
    `latitude` DECIMAL(10, 7) NOT NULL DEFAULT 0,
    `longitude` DECIMAL(10, 7) NOT NULL DEFAULT 0,
    `map_embed_src` TEXT NULL COMMENT 'Google Maps embed iframe src (Share → Embed a map)',
    `featured_image` VARCHAR(500) DEFAULT NULL,
    `gallery_json` LONGTEXT COMMENT 'JSON array of image URL/path strings',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_store_locations_slug` (`slug`),
    KEY `idx_store_loc_active_sort` (`is_active`, `sort_order`),
    KEY `idx_store_loc_province` (`province_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
