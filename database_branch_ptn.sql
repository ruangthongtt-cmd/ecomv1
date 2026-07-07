-- Phase 1: PTN (Pratunam) branch — run in phpMyAdmin after selecting your shop database.
-- Adds order origin + per-branch product menu for QR ordering.

ALTER TABLE `orders`
  ADD COLUMN `branch_code` VARCHAR(20) NOT NULL DEFAULT 'main' AFTER `order_number`;

CREATE TABLE IF NOT EXISTS `branch_menu_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `branch_code` VARCHAR(20) NOT NULL,
  `product_id` INT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branch_product` (`branch_code`, `product_id`),
  KEY `idx_branch_sort` (`branch_code`, `sort_order`),
  CONSTRAINT `fk_branch_menu_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
