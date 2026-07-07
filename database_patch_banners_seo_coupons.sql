-- Apply once on existing 100baht_shop (after import of older database.sql without these tables)
USE `100baht_shop`;

CREATE TABLE IF NOT EXISTS `banners` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL,
    `subtitle` VARCHAR(300),
    `image_url` VARCHAR(500),
    `link_url` VARCHAR(500),
    `button_text` VARCHAR(100),
    `bg_color` VARCHAR(30) DEFAULT '#dc2626',
    `text_color` VARCHAR(30) DEFAULT '#ffffff',
    `position` ENUM('hero','top','middle','bottom','promo') DEFAULT 'hero',
    `sort_order` INT DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `start_date` DATE DEFAULT NULL,
    `end_date` DATE DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seo_pages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `page_name` VARCHAR(100) UNIQUE NOT NULL,
    `meta_title` VARCHAR(200),
    `meta_description` TEXT,
    `meta_keywords` VARCHAR(500),
    `og_title` VARCHAR(200),
    `og_description` TEXT,
    `og_image` VARCHAR(500),
    `canonical_url` VARCHAR(500),
    `robots` VARCHAR(100) DEFAULT 'index, follow',
    `custom_head_code` TEXT,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coupons` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) UNIQUE NOT NULL,
    `description` VARCHAR(500),
    `discount_type` ENUM('percentage','fixed') DEFAULT 'percentage',
    `discount_value` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `min_order` DECIMAL(10,2) DEFAULT 0,
    `max_uses` INT DEFAULT NULL,
    `used_count` INT DEFAULT 0,
    `start_date` DATE DEFAULT NULL,
    `end_date` DATE DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('payment_qr_image', '/assets/images/qr-payment.png'),
('payment_bank_name', 'Bangkok Bank'),
('payment_bank_account', '123-456-7890'),
('payment_bank_holder', '100 Baht Shop Co., Ltd.'),
('payment_cod_enabled', '1'),
('payment_credit_enabled', '1'),
('payment_qr_enabled', '1'),
('payment_bank_enabled', '1'),
('contact_address_en', '123 Pratunam, Ratchathewi, Bangkok 10400, Thailand'),
('contact_address_th', '123 ประตูน้ำ ราชเทวี กรุงเทพฯ 10400'),
('contact_facebook', 'https://facebook.com/100bahtshop'),
('contact_instagram', 'https://instagram.com/100bahtshop'),
('contact_tiktok', 'https://tiktok.com/@100bahtshop'),
('contact_youtube', ''),
('contact_whatsapp', '+66812345678'),
('contact_working_hours', 'Mon-Sat 9:00-18:00 (ICT/GMT+7)'),
('contact_line_oa_url', ''),
('contact_wechat', ''),
('contact_lemon8', ''),
('contact_rednote', ''),
('site_logo_url', ''),
('site_favicon_url', ''),
('livechat_enabled', '1'),
('livechat_welcome_msg', 'Hello! Welcome to 100 Baht Shop. How can we help you today?'),
('livechat_offline_msg', 'We are currently offline. Please leave a message and we will get back to you soon.'),
('notify_customer_order_email', '1');

INSERT INTO `banners` (`title`, `subtitle`, `image_url`, `link_url`, `button_text`, `bg_color`, `position`, `sort_order`)
SELECT * FROM (
    SELECT 'MIX & MATCH 3 for ฿100' AS a, 'Choose any 3 items from our collection!' AS b, 'https://cdn.dummyjson.com/product-images/kitchen-accessories/bamboo-spatula/1.webp' AS c, '/project2/products.php?deal=3-for-100' AS d, 'SHOP NOW' AS e, '#dc2626' AS f, 'hero' AS g, 1 AS h
) AS x WHERE NOT EXISTS (SELECT 1 FROM `banners` LIMIT 1);

INSERT INTO `banners` (`title`, `subtitle`, `image_url`, `link_url`, `button_text`, `bg_color`, `position`, `sort_order`)
SELECT * FROM (
    SELECT 'WHOLESALE DEALS' AS a, 'Up to 40% off for bulk orders - Ship worldwide!' AS b, 'https://cdn.dummyjson.com/product-images/beauty/powder-canister/1.webp' AS c, '/project2/wholesale.php' AS d, 'GET QUOTE' AS e, '#991b1b' AS f, 'hero' AS g, 2 AS h
) AS x WHERE (SELECT COUNT(*) FROM `banners`) = 1;

INSERT INTO `banners` (`title`, `subtitle`, `image_url`, `link_url`, `button_text`, `bg_color`, `position`, `sort_order`)
SELECT * FROM (
    SELECT 'NEW ARRIVALS' AS a, 'Premium products from ฿100 - Quality guaranteed!' AS b, 'https://cdn.dummyjson.com/product-images/sunglasses/sunglasses/1.webp' AS c, '/project2/products.php?filter=new' AS d, 'EXPLORE' AS e, '#b91c1c' AS f, 'hero' AS g, 3 AS h
) AS x WHERE (SELECT COUNT(*) FROM `banners`) = 2;

INSERT IGNORE INTO `seo_pages` (`page_name`, `meta_title`, `meta_description`, `meta_keywords`) VALUES
('home', '100 Baht Shop Thailand - Mix & Match Quality Products', 'Shop quality products from Thailand. Mix & Match deals - 3 for 100 Baht, 5 for 100 Baht. Wholesale pricing available. Ship worldwide.', '100 baht shop, thailand shopping, mix and match, wholesale, cheap products thailand'),
('products', 'Products - 100 Baht Shop Thailand', 'Browse our wide selection of products. Kitchen, Beauty, Electronics, Fashion and more. All at amazing prices.', 'products, shopping, thailand, 100 baht'),
('wholesale', 'Wholesale - 100 Baht Shop Thailand', 'Bulk orders with up to 40% discount. Ship to over 100 countries. Quality Thai products at wholesale prices.', 'wholesale, bulk order, thailand wholesale, discount'),
('contact', 'Contact Us - 100 Baht Shop Thailand', 'Get in touch with 100 Baht Shop Thailand. Email, phone, LINE chat support available.', 'contact, support, 100 baht shop'),
('cart', 'Shopping Cart - 100 Baht Shop Thailand', 'Review your shopping cart and proceed to checkout.', 'cart, checkout, shopping');

INSERT IGNORE INTO `coupons` (`code`, `description`, `discount_type`, `discount_value`, `min_order`, `max_uses`, `start_date`, `end_date`) VALUES
('WELCOME10', 'Welcome discount 10% for new customers', 'percentage', 10.00, 200.00, 1000, '2024-01-01', '2026-12-31'),
('SAVE50', 'Flat ฿50 off on orders over ฿500', 'fixed', 50.00, 500.00, 500, '2024-01-01', '2026-12-31'),
('WHOLESALE20', '20% off wholesale orders', 'percentage', 20.00, 5000.00, 100, '2024-01-01', '2026-12-31'),
('FREESHIP', 'Free shipping discount ฿150', 'fixed', 150.00, 1000.00, NULL, '2024-01-01', '2026-12-31'),
('SUMMER15', 'Summer sale 15% off everything', 'percentage', 15.00, 300.00, 2000, '2024-06-01', '2024-08-31');
