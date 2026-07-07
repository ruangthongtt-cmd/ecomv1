-- ============================================
-- เพิ่มคอลัมน์ ภาษี / รวม ใน campaign_data (รันครั้งเดียวถ้าเคยสร้างตารางจากสคริปต์เก่า)
-- phpMyAdmin: เลือกฐานข้อมูลของคุณก่อน แล้วค่อย Import
-- ============================================

ALTER TABLE `campaign_data` ADD COLUMN `tax_amount` DECIMAL(14,2) NULL COMMENT 'ภาษี' AFTER `net_sales`;
ALTER TABLE `campaign_data` ADD COLUMN `grand_total` DECIMAL(14,2) NULL COMMENT 'รวม' AFTER `tax_amount`;
