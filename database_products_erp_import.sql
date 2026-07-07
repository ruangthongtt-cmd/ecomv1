-- ============================================
-- ERP / ไฟล์สินค้า (Code, Barcode, ชื่อสินค้า, ราคา, Category ฯลฯ)
-- phpMyAdmin: เลือกฐานข้อมูลของคุณก่อน แล้วค่อย Import (ไม่มี USE)
-- ============================================

ALTER TABLE `products` ADD COLUMN `erp_sku` VARCHAR(100) NULL COMMENT 'รหัสสินค้า ERP (Code)' AFTER `id`;
ALTER TABLE `products` ADD COLUMN `barcode` VARCHAR(100) NULL COMMENT 'บาร์โค้ด' AFTER `erp_sku`;

CREATE UNIQUE INDEX `uk_products_erp_sku` ON `products` (`erp_sku`);

-- ขยาย log อัปโหลดให้รองรับสินค้า (ถ้ายังไม่มีตาราง upload_logs ให้รัน database_analytics.sql ก่อน)
ALTER TABLE `upload_logs` MODIFY COLUMN `file_type` ENUM('sales','campaign','products') NOT NULL;
