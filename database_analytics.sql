-- ============================================
-- Excel Analytics: sales_data, campaign_data, upload_logs
-- phpMyAdmin: select your database first, then Import (no USE — shared hosting).
-- ============================================

CREATE TABLE IF NOT EXISTS `upload_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `filename` VARCHAR(255) NOT NULL,
    `file_type` ENUM('sales','campaign','products') NOT NULL COMMENT 'sales / campaign / ERP products',
    `status` ENUM('success','error') NOT NULL DEFAULT 'success',
    `message` TEXT NULL,
    `rows_imported` INT NOT NULL DEFAULT 0,
    `import_batch_id` CHAR(36) NOT NULL,
    `uploaded_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_upload_batch` (`import_batch_id`),
    INDEX `idx_upload_created` (`created_at`),
    INDEX `idx_upload_type` (`file_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sales_data` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `import_batch_id` CHAR(36) NOT NULL,
    `bill_no` VARCHAR(100) NOT NULL,
    `cycle_code` VARCHAR(100) NULL COMMENT 'รหัสรอบ',
    `cycle_date` DATE NULL COMMENT 'รอบวันที่',
    `sale_date` DATE NOT NULL,
    `country` VARCHAR(100) NULL,
    `branch` VARCHAR(200) NULL,
    `cashier` VARCHAR(200) NULL COMMENT 'ผู้ทำรายการ',
    `customer_name` VARCHAR(255) NULL COMMENT 'ลูกค้า',
    `total_before_discount` DECIMAL(14,2) NULL COMMENT 'มูลค่าก่อนลด',
    `discount_coupon` DECIMAL(14,2) NULL COMMENT 'ส่วนลดคูปอง',
    `discount_requested` DECIMAL(14,2) NULL COMMENT 'ขอส่วนลด',
    `discount_return` DECIMAL(14,2) NULL COMMENT 'ส่วนลดคืนสินค้า',
    `discount_promo` DECIMAL(14,2) NULL COMMENT 'ส่วนลดโปรโมชั่น',
    `discount` DECIMAL(14,2) NULL COMMENT 'ส่วนลดรวม',
    `goods_value` DECIMAL(14,2) NULL COMMENT 'มูลค่าสินค้า',
    `vat_amount` DECIMAL(14,2) NULL COMMENT 'ภาษีมูลค่าเพิ่ม',
    `total_amount` DECIMAL(14,2) NULL COMMENT 'รวมทั้งสิ้น',
    `payment_method` VARCHAR(200) NULL COMMENT 'วิธีชำระ',
    `card_last_digits` VARCHAR(32) NULL COMMENT 'เลขท้ายบัตร',
    `cash_received` DECIMAL(14,2) NULL COMMENT 'รับเงินสด',
    `change_amount` DECIMAL(14,2) NULL COMMENT 'เงินทอน',
    `cash` DECIMAL(14,2) NULL COMMENT 'จ่ายเงินสด',
    `transfer` DECIMAL(14,2) NULL COMMENT 'จ่ายเงินโอน',
    `credit_card` DECIMAL(14,2) NULL COMMENT 'จ่ายบัตร',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_sales_bill_no` (`bill_no`),
    KEY `idx_sales_batch` (`import_batch_id`),
    KEY `idx_sales_date` (`sale_date`),
    KEY `idx_sales_branch` (`branch`(100)),
    KEY `idx_sales_country` (`country`(80))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `campaign_data` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `import_batch_id` CHAR(36) NOT NULL,
    `campaign_code` VARCHAR(100) NULL,
    `campaign_name` VARCHAR(255) NULL,
    `campaign_type` VARCHAR(100) NULL,
    `product` VARCHAR(255) NULL,
    `branch` VARCHAR(200) NULL,
    `customer` VARCHAR(255) NULL,
    `start_date` DATE NULL,
    `end_date` DATE NULL,
    `cost` DECIMAL(14,2) NULL,
    `total_sales` DECIMAL(14,2) NULL COMMENT 'ยอดขายรวม',
    `total_discount` DECIMAL(14,2) NULL COMMENT 'ส่วนลดรวม',
    `net_sales` DECIMAL(14,2) NULL COMMENT 'ยอดขายสุทธิ',
    `tax_amount` DECIMAL(14,2) NULL COMMENT 'ภาษี',
    `grand_total` DECIMAL(14,2) NULL COMMENT 'รวม',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_camp_batch` (`import_batch_id`),
    KEY `idx_camp_name` (`campaign_name`(100)),
    KEY `idx_camp_code` (`campaign_code`(80)),
    KEY `idx_camp_dates` (`start_date`, `end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
