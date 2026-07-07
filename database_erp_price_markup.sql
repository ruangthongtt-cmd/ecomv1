-- ERP price markup + per-category rules (run once on production if auto-migrate fails)
ALTER TABLE `products`
  ADD COLUMN `erp_price` DECIMAL(10,2) NULL COMMENT 'Last ERP retail price' AFTER `price`,
  ADD COLUMN `price_override` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=do not overwrite price on sync';

ALTER TABLE `categories`
  ADD COLUMN `erp_markup_use_global` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_active`,
  ADD COLUMN `erp_markup_mode` VARCHAR(20) NULL AFTER `erp_markup_use_global`,
  ADD COLUMN `erp_markup_percent` DECIMAL(6,2) NULL AFTER `erp_markup_mode`,
  ADD COLUMN `erp_markup_fixed` DECIMAL(10,2) NULL AFTER `erp_markup_percent`,
  ADD COLUMN `erp_markup_round` VARCHAR(20) NULL AFTER `erp_markup_fixed`;
