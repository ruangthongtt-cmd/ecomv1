-- E-Brochure pages (Admin → E-Brochure). Run once on production via phpMyAdmin.
CREATE TABLE IF NOT EXISTS `brochure_pages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL DEFAULT '',
    `image_url` VARCHAR(500) NOT NULL,
    `alt_text` VARCHAR(300) NOT NULL DEFAULT '',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_brochure_sort` (`sort_order`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('brochure_enabled', '1'),
('brochure_home_cta_enabled', '1'),
('brochure_home_title', 'E-Brochure'),
('brochure_home_subtitle', 'เปิดแคตตาล็อกเต็มจอ 9:16 ดูโปรและหมวดสินค้า'),
('brochure_home_cta_image', '');

-- Optional seed: default mock pages (skip if you already uploaded real images)
INSERT INTO `brochure_pages` (`title`, `image_url`, `alt_text`, `sort_order`, `is_active`)
SELECT * FROM (
    SELECT 'Cover' AS title, 'assets/brochure/cover.svg' AS image_url, '100 Baht Shop catalogue cover' AS alt_text, 1 AS sort_order, 1 AS is_active
    UNION ALL SELECT 'Deals', 'assets/brochure/deals.svg', 'Daily deals page', 2, 1
    UNION ALL SELECT 'Categories', 'assets/brochure/categories.svg', 'Shop by category', 3, 1
    UNION ALL SELECT 'How to order', 'assets/brochure/how-to-order.svg', 'How to order', 4, 1
    UNION ALL SELECT 'Shop now', 'assets/brochure/cta.svg', 'Scan and shop', 5, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `brochure_pages` LIMIT 1);
