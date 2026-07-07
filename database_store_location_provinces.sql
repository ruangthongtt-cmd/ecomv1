-- =============================================================================
-- Store location provinces / areas (filter labels — manageable in admin)
-- Run after store_locations exists (optional FK-free; province_key string match)
-- Safe: CREATE TABLE IF NOT EXISTS + seed INSERT IGNORE
-- =============================================================================

CREATE TABLE IF NOT EXISTS `store_location_provinces` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(64) NOT NULL COMMENT 'URL key; e.g. bangkok, other',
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
