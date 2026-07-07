-- =============================================================================
-- Manual Order Entry — Multi-Channel
-- Adds source channel tracking, manual-order flags, per-item price overrides,
-- and an order activity log for full traceability.
--
-- Idempotent: safe to re-run (uses IF NOT EXISTS).
-- Requires: orders + order_items tables (database.sql).
-- =============================================================================

-- 1) orders: source channel + manual metadata ------------------------------
ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `source_channel` ENUM('online','line','whatsapp','facebook','instagram','tiktok','shopee','lazada','phone','walkin','other')
        NOT NULL DEFAULT 'online' COMMENT 'Order origin channel' AFTER `branch_code`,
    ADD COLUMN IF NOT EXISTS `source_reference` VARCHAR(255) NULL COMMENT 'Chat link / screenshot / external order id' AFTER `source_channel`,
    ADD COLUMN IF NOT EXISTS `is_manual` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = created by admin in back office' AFTER `source_reference`,
    ADD COLUMN IF NOT EXISTS `created_by_admin_id` INT NULL COMMENT 'admins.id that created this order' AFTER `is_manual`,
    ADD COLUMN IF NOT EXISTS `manual_discount_reason` VARCHAR(255) NULL COMMENT 'Reason for order-level discount' AFTER `discount`;

CREATE INDEX IF NOT EXISTS `idx_orders_channel` ON `orders` (`source_channel`);
CREATE INDEX IF NOT EXISTS `idx_orders_manual`  ON `orders` (`is_manual`);

-- 2) order_items: per-item price override audit ----------------------------
ALTER TABLE `order_items`
    ADD COLUMN IF NOT EXISTS `unit_price_original` DECIMAL(10,2) NULL COMMENT 'Catalog price before override' AFTER `unit_price`,
    ADD COLUMN IF NOT EXISTS `price_override_reason` VARCHAR(255) NULL COMMENT 'Why the unit price was changed' AFTER `unit_price_original`;

-- 3) order_activity_log -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_activity_log` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT NOT NULL,
    `admin_id` INT NULL,
    `action` VARCHAR(50) NOT NULL COMMENT 'created|status_change|payment_update|item_added|item_removed|price_override|note_added',
    `from_value` VARCHAR(255) NULL,
    `to_value`   VARCHAR(255) NULL,
    `note`       TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_oal_order` (`order_id`, `created_at`),
    CONSTRAINT `fk_oal_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
