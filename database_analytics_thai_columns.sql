-- ============================================
-- อัปเกรดตาราง sales_data ให้รองรับหัวคอลัมน์ภาษาไทยจาก POS (ไฟล์เดิมที่สร้างจาก database_analytics.sql รุ่นเก่า)
-- รันทีละบล็อก; ถ้าเจอ Duplicate column name ให้ข้ามบล็อกนั้น
-- phpMyAdmin: เลือกฐานข้อมูลของคุณก่อน แล้วค่อย Import
-- ============================================

ALTER TABLE `sales_data` ADD COLUMN `cycle_code` VARCHAR(100) NULL COMMENT 'รหัสรอบ' AFTER `bill_no`;
ALTER TABLE `sales_data` ADD COLUMN `cycle_date` DATE NULL COMMENT 'รอบวันที่' AFTER `cycle_code`;
ALTER TABLE `sales_data` ADD COLUMN `customer_name` VARCHAR(255) NULL COMMENT 'ลูกค้า' AFTER `cashier`;
ALTER TABLE `sales_data` ADD COLUMN `discount_coupon` DECIMAL(14,2) NULL COMMENT 'ส่วนลดคูปอง' AFTER `total_before_discount`;
ALTER TABLE `sales_data` ADD COLUMN `discount_requested` DECIMAL(14,2) NULL COMMENT 'ขอส่วนลด' AFTER `discount_coupon`;
ALTER TABLE `sales_data` ADD COLUMN `discount_return` DECIMAL(14,2) NULL COMMENT 'ส่วนลดคืนสินค้า' AFTER `discount_requested`;
ALTER TABLE `sales_data` ADD COLUMN `discount_promo` DECIMAL(14,2) NULL COMMENT 'ส่วนลดโปรโมชั่น' AFTER `discount_return`;
ALTER TABLE `sales_data` ADD COLUMN `goods_value` DECIMAL(14,2) NULL COMMENT 'มูลค่าสินค้า' AFTER `discount`;
ALTER TABLE `sales_data` ADD COLUMN `vat_amount` DECIMAL(14,2) NULL COMMENT 'ภาษีมูลค่าเพิ่ม' AFTER `goods_value`;
ALTER TABLE `sales_data` MODIFY COLUMN `payment_method` VARCHAR(200) NULL;
ALTER TABLE `sales_data` ADD COLUMN `card_last_digits` VARCHAR(32) NULL COMMENT 'เลขท้ายบัตร' AFTER `payment_method`;
ALTER TABLE `sales_data` ADD COLUMN `cash_received` DECIMAL(14,2) NULL COMMENT 'รับเงินสด' AFTER `card_last_digits`;
ALTER TABLE `sales_data` ADD COLUMN `change_amount` DECIMAL(14,2) NULL COMMENT 'เงินทอน' AFTER `cash_received`;
