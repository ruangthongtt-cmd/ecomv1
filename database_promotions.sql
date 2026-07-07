-- =============================================================
-- Promotion Engine — Buffet / GP-based promotions
-- =============================================================

CREATE TABLE IF NOT EXISTS `promotions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `promo_type` ENUM('buffet') NOT NULL DEFAULT 'buffet'
        COMMENT 'buffet = pay flat price, pick N items',
    `promo_price` DECIMAL(10,2) NOT NULL DEFAULT 100.00
        COMMENT 'Total price customer pays (e.g. 100)',
    `items_per_deal` INT NOT NULL DEFAULT 3
        COMMENT 'Number of items customer can pick',
    `min_gp_percent` DECIMAL(5,2) NOT NULL DEFAULT 20.00
        COMMENT 'Minimum GP% at promo price to qualify',
    `start_date` DATE NULL,
    `end_date` DATE NULL,
    `status` ENUM('draft','active','ended') NOT NULL DEFAULT 'draft',
    `description` TEXT NULL,
    `last_analyzed_at` DATETIME NULL
        COMMENT 'When ERP product eligibility was last refreshed',
    `eligible_count` INT NOT NULL DEFAULT 0
        COMMENT 'Cached count of confirmed+suggested eligible products',
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_promo_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `promotion_products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `promotion_id` INT UNSIGNED NOT NULL,
    `erp_product_id` INT UNSIGNED NULL,
    `local_product_id` INT UNSIGNED NULL
        COMMENT 'FK to products.id when matched',
    `erp_sku` VARCHAR(100) NULL,
    `product_name` VARCHAR(255) NOT NULL,
    `cost` DECIMAL(10,2) NULL,
    `regular_price` DECIMAL(10,2) NULL,
    `promo_price_per_item` DECIMAL(10,2) NULL
        COMMENT 'promo_price / items_per_deal at analysis time',
    `gp_percent` DECIMAL(5,2) NULL
        COMMENT 'GP% = (promo_price_per_item - cost) / promo_price_per_item * 100',
    `gp_status` ENUM('pass','border','fail') NOT NULL DEFAULT 'pass'
        COMMENT 'pass=above min, border=within 5% below min, fail=below',
    `status` ENUM('suggested','confirmed','excluded') NOT NULL DEFAULT 'suggested',
    `confirmed_by` INT NULL,
    `confirmed_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_promo_erp` (`promotion_id`, `erp_product_id`),
    KEY `idx_pp_promo` (`promotion_id`),
    KEY `idx_pp_status` (`promotion_id`, `status`),
    KEY `idx_pp_gp` (`promotion_id`, `gp_percent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
