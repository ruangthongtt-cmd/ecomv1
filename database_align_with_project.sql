-- =============================================================================
-- ให้ฐานข้อมูลที่มีอยู่แล้ว (เช่น restore จากโฮสต์) ตรงกับโปรเจกต์ / database.sql
-- รันครั้งเดียวใน phpMyAdmin: เลือกฐานข้อมูล → แท็บ SQL → วางทั้งไฟล์
-- ปลอดภัยรันซ้ำ: ใช้ IF NOT EXISTS / IF NOT EXISTS column ตามที่รองรับ
-- =============================================================================

-- --- PTN (branch_code, branch_menu_items) ---
ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `branch_code` VARCHAR(20) NOT NULL DEFAULT 'main' AFTER `order_number`;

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

-- --- categories.name_cn + seed สำหรับ id 1–30 ---
ALTER TABLE `categories`
    ADD COLUMN IF NOT EXISTS `name_cn` VARCHAR(100) DEFAULT NULL AFTER `name_th`;

UPDATE `categories` SET `name_cn` = '厨房餐饮' WHERE `id` = 1;
UPDATE `categories` SET `name_cn` = '美妆护肤' WHERE `id` = 2;
UPDATE `categories` SET `name_cn` = '手机配件' WHERE `id` = 3;
UPDATE `categories` SET `name_cn` = '文具' WHERE `id` = 4;
UPDATE `categories` SET `name_cn` = '玩具游戏' WHERE `id` = 5;
UPDATE `categories` SET `name_cn` = '零食食品' WHERE `id` = 6;
UPDATE `categories` SET `name_cn` = '健康养生' WHERE `id` = 7;
UPDATE `categories` SET `name_cn` = '浴室用品' WHERE `id` = 8;
UPDATE `categories` SET `name_cn` = '家居装饰' WHERE `id` = 9;
UPDATE `categories` SET `name_cn` = '箱包收纳' WHERE `id` = 10;
UPDATE `categories` SET `name_cn` = '袜子服饰' WHERE `id` = 11;
UPDATE `categories` SET `name_cn` = '发饰用品' WHERE `id` = 12;
UPDATE `categories` SET `name_cn` = '清洁用品' WHERE `id` = 13;
UPDATE `categories` SET `name_cn` = '工具五金' WHERE `id` = 14;
UPDATE `categories` SET `name_cn` = '宠物用品' WHERE `id` = 15;
UPDATE `categories` SET `name_cn` = '汽车用品' WHERE `id` = 16;
UPDATE `categories` SET `name_cn` = '园艺绿植' WHERE `id` = 17;
UPDATE `categories` SET `name_cn` = '运动健身' WHERE `id` = 18;
UPDATE `categories` SET `name_cn` = '收纳整理' WHERE `id` = 19;
UPDATE `categories` SET `name_cn` = '珠宝饰品' WHERE `id` = 20;
UPDATE `categories` SET `name_cn` = '眼镜太阳镜' WHERE `id` = 21;
UPDATE `categories` SET `name_cn` = '旅行用品' WHERE `id` = 22;
UPDATE `categories` SET `name_cn` = '派对用品' WHERE `id` = 23;
UPDATE `categories` SET `name_cn` = '手工DIY' WHERE `id` = 24;
UPDATE `categories` SET `name_cn` = '电子配件' WHERE `id` = 25;
UPDATE `categories` SET `name_cn` = '婴童用品' WHERE `id` = 26;
UPDATE `categories` SET `name_cn` = '季节性商品' WHERE `id` = 27;
UPDATE `categories` SET `name_cn` = '泰国纪念品' WHERE `id` = 28;
UPDATE `categories` SET `name_cn` = '内衣基础款' WHERE `id` = 29;
UPDATE `categories` SET `name_cn` = '办公用品' WHERE `id` = 30;

-- --- posts (news / PR / SEO articles) — see also database_posts.sql ---
CREATE TABLE IF NOT EXISTS `posts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` VARCHAR(20) NOT NULL DEFAULT 'news',
    `slug` VARCHAR(220) NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
    `published_at` DATETIME DEFAULT NULL,
    `title_en` VARCHAR(500) DEFAULT NULL,
    `title_th` VARCHAR(500) DEFAULT NULL,
    `title_cn` VARCHAR(500) DEFAULT NULL,
    `excerpt_en` TEXT,
    `excerpt_th` TEXT,
    `excerpt_cn` TEXT,
    `body_en` LONGTEXT,
    `body_th` LONGTEXT,
    `body_cn` LONGTEXT,
    `meta_title` VARCHAR(200) DEFAULT NULL,
    `meta_description` TEXT,
    `og_image` VARCHAR(500) DEFAULT NULL,
    `canonical_url` VARCHAR(500) DEFAULT NULL,
    `robots` VARCHAR(100) DEFAULT 'index, follow',
    `featured_image` VARCHAR(500) DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_posts_slug` (`slug`),
    KEY `idx_posts_type_status_pub` (`type`, `status`, `published_at`),
    KEY `idx_posts_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- store_locations (Our Stores / locations page) — see also database_store_locations.sql ---
CREATE TABLE IF NOT EXISTS `store_locations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(220) NOT NULL,
    `province_key` VARCHAR(50) NOT NULL DEFAULT 'other',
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
    `gallery_json` LONGTEXT,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_store_locations_slug` (`slug`),
    KEY `idx_store_loc_active_sort` (`is_active`, `sort_order`),
    KEY `idx_store_loc_province` (`province_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- store_location_provinces (area labels for store filter — see database_store_location_provinces.sql) ---
CREATE TABLE IF NOT EXISTS `store_location_provinces` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(64) NOT NULL,
    `name_en` VARCHAR(255) NOT NULL DEFAULT '',
    `name_th` VARCHAR(255) NOT NULL DEFAULT '',
    `name_cn` VARCHAR(255) NOT NULL DEFAULT '',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_store_loc_prov_slug` (`slug`),
    KEY `idx_store_loc_prov_sort` (`sort_order`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `store_location_provinces` (`slug`, `name_en`, `name_th`, `name_cn`, `sort_order`, `is_active`) VALUES
('bangkok', 'Bangkok', 'กรุงเทพฯ', '曼谷', 10, 1),
('chiang_mai', 'Chiang Mai', 'เชียงใหม่', '清迈', 20, 1),
('phuket', 'Phuket', 'ภูเก็ต', '普吉', 30, 1),
('pattaya', 'Pattaya', 'พัทยา', '芭提雅', 40, 1),
('hua_hin', 'Hua Hin', 'หัวหิน', '华欣', 50, 1),
('krabi', 'Krabi', 'กระบี่', '甲米', 60, 1),
('nong_khai', 'Nong Khai', 'หนองคาย', '廊开', 70, 1),
('trang', 'Trang', 'ตรัง', '董里', 80, 1),
('other', 'Other', 'อื่นๆ', '其他', 100, 1);
