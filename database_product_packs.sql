-- =========================================================================
-- Product Packs / Selling Units (e.g. single, 6-piece strip, 60-piece box)
--
-- Design:
--   * Stock is always stored in BASE UNITS on `products.stock` (or per
--     `product_variants.stock` when the product has size/color variants).
--   * A pack simply declares a multiplier (`pack_size`) and its own price.
--   * Buying "1 box" of a pack with `pack_size = 60` deducts 60 base units.
--   * Packs are independent of variants. A product may have:
--       - variants only            (e.g. red / blue)
--       - packs only               (e.g. single / strip / box)
--       - both variants AND packs  (each combination is a valid selection)
--       - neither                  (legacy behavior preserved)
--
-- Safe to run multiple times: uses IF NOT EXISTS / information_schema guards.
-- =========================================================================

CREATE TABLE IF NOT EXISTS `product_packs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `label` VARCHAR(120) NOT NULL COMMENT 'Display label e.g. "แผง 6 ซอง"',
    `pack_size` INT NOT NULL DEFAULT 1 COMMENT 'Base-unit multiplier (1, 6, 60, ...)',
    `pack_unit` VARCHAR(40) NOT NULL DEFAULT '' COMMENT 'ชิ้น / แผง / กล่อง / ลัง ...',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `wholesale_price` DECIMAL(10,2) NULL DEFAULT NULL,
    `wholesale_min_qty` INT NULL DEFAULT NULL,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pp_product` (`product_id`),
    INDEX `idx_pp_active` (`product_id`, `is_active`, `sort_order`),
    CONSTRAINT `fk_pp_product` FOREIGN KEY (`product_id`)
        REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- order_items: remember which pack was sold (for reports/history) ------

SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'pack_id'
);
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE `order_items` ADD COLUMN `pack_id` INT NULL DEFAULT NULL AFTER `sku`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'pack_label'
);
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE `order_items` ADD COLUMN `pack_label` VARCHAR(160) NULL DEFAULT NULL AFTER `pack_id`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'pack_size'
);
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE `order_items` ADD COLUMN `pack_size` INT NOT NULL DEFAULT 1 AFTER `pack_label`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
