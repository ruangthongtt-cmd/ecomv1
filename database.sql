-- ============================================
-- 100 Baht Shop Thailand - E-Commerce Database
-- ============================================
--
-- Includes: banners, seo_pages, coupons (+ extra settings) — same as former database_update.sql.
-- Older / restored DBs: run database_align_with_project.sql once so schema matches (PTN + categories.name_cn).
-- Local (XAMPP): import as-is.
-- Shared hosting: in phpMyAdmin select YOUR database (e.g. ruangth1_phum), then either
--   (A) Import after deleting the next 2 lines (CREATE DATABASE + USE), or
--   (B) Import full file only if your host allows CREATE DATABASE (rare).
--

CREATE DATABASE IF NOT EXISTS `100baht_shop` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `100baht_shop`;

-- Categories
CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `name_th` VARCHAR(100),
    `name_cn` VARCHAR(100) DEFAULT NULL,
    `slug` VARCHAR(100) UNIQUE NOT NULL,
    `icon` VARCHAR(50) DEFAULT 'fa-tag',
    `description` TEXT,
    `sort_order` INT DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Deal Groups (Mix & Match pricing rules)
CREATE TABLE `deal_groups` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `name_th` VARCHAR(100),
    `quantity` INT NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `badge_text` VARCHAR(50),
    `badge_color` VARCHAR(30) DEFAULT 'bg-red-600',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Products
CREATE TABLE `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `erp_sku` VARCHAR(100) NULL COMMENT 'ERP product code',
    `barcode` VARCHAR(100) NULL,
    `category_id` INT NOT NULL,
    `deal_group_id` INT DEFAULT NULL,
    `name` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(200) UNIQUE NOT NULL,
    `description` TEXT,
    `price` DECIMAL(10,2) NOT NULL,
    `wholesale_price` DECIMAL(10,2) DEFAULT NULL,
    `wholesale_min_qty` INT DEFAULT 50,
    `stock` INT DEFAULT 999,
    `image` VARCHAR(500),
    `weight_grams` INT DEFAULT 100,
    `is_featured` TINYINT(1) DEFAULT 0,
    `is_new` TINYINT(1) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `views` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_products_erp_sku` (`erp_sku`),
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`),
    FOREIGN KEY (`deal_group_id`) REFERENCES `deal_groups`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `product_images` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `image` VARCHAR(500) NOT NULL,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pi_product` (`product_id`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_variants` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `sku` VARCHAR(80) DEFAULT NULL,
    `label` VARCHAR(200) NOT NULL,
    `price_adjust` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `stock` INT NOT NULL DEFAULT 0,
    `sort_order` INT DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pv_product` (`product_id`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product packs / selling units (single / strip / box / case ...).
-- Stock is tracked in base units only; pack_size multiplies deductions.
CREATE TABLE `product_packs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `label` VARCHAR(120) NOT NULL,
    `pack_size` INT NOT NULL DEFAULT 1,
    `pack_unit` VARCHAR(40) NOT NULL DEFAULT '',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `wholesale_price` DECIMAL(10,2) NULL DEFAULT NULL,
    `wholesale_min_qty` INT NULL DEFAULT NULL,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pp_product` (`product_id`),
    INDEX `idx_pp_active` (`product_id`, `is_active`, `sort_order`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customers
CREATE TABLE `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30),
    `country` VARCHAR(100),
    `address` TEXT,
    `city` VARCHAR(100),
    `postal_code` VARCHAR(20),
    `customer_type` ENUM('retail','wholesale') DEFAULT 'retail',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Orders (branch_code = storefront vs PTN QR branch; see branch_menu_items)
CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(20) UNIQUE NOT NULL,
    `branch_code` VARCHAR(20) NOT NULL DEFAULT 'main',
    `customer_id` INT DEFAULT NULL,
    `customer_name` VARCHAR(200) NOT NULL,
    `customer_email` VARCHAR(150) NOT NULL,
    `customer_phone` VARCHAR(30),
    `shipping_address` TEXT NOT NULL,
    `shipping_country` VARCHAR(100) NOT NULL,
    `shipping_method` VARCHAR(50) DEFAULT 'standard',
    `shipping_cost` DECIMAL(10,2) DEFAULT 0,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `discount` DECIMAL(10,2) DEFAULT 0,
    `total` DECIMAL(10,2) NOT NULL,
    `status` ENUM('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    `payment_method` VARCHAR(50),
    `payment_status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    `notes` TEXT,
    `is_wholesale` TINYINT(1) DEFAULT 0,
    `tracking_number` VARCHAR(120) DEFAULT NULL,
    `stock_returned` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`)
) ENGINE=InnoDB;

-- Order Items
CREATE TABLE `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `product_name` VARCHAR(200) NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `deal_applied` VARCHAR(100) DEFAULT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `variant_id` INT DEFAULT NULL,
    `variant_label` VARCHAR(200) DEFAULT NULL,
    `sku` VARCHAR(80) DEFAULT NULL,
    `pack_id` INT DEFAULT NULL,
    `pack_label` VARCHAR(160) DEFAULT NULL,
    `pack_size` INT NOT NULL DEFAULT 1,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB;

-- PTN / per-branch QR menu (admin/branch-menu.php, ptn/*)
CREATE TABLE `branch_menu_items` (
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

-- Shipping Zones
CREATE TABLE `shipping_zones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `zone_name` VARCHAR(100) NOT NULL,
    `countries` TEXT NOT NULL,
    `base_rate` DECIMAL(10,2) NOT NULL,
    `per_kg_rate` DECIMAL(10,2) NOT NULL,
    `free_shipping_min` DECIMAL(10,2) DEFAULT NULL,
    `estimated_days` VARCHAR(30),
    `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- Wholesale Inquiries
CREATE TABLE `wholesale_inquiries` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `company_name` VARCHAR(200),
    `contact_name` VARCHAR(200) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30),
    `country` VARCHAR(100),
    `message` TEXT,
    `product_interests` TEXT,
    `estimated_quantity` VARCHAR(100),
    `status` ENUM('new','contacted','negotiating','closed') DEFAULT 'new',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Settings
CREATE TABLE `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(100) UNIQUE NOT NULL,
    `setting_value` TEXT,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Admin Users
CREATE TABLE `admin_users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150),
    `role` ENUM('admin','manager','staff') DEFAULT 'staff',
    `is_active` TINYINT(1) DEFAULT 1,
    `last_login` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Live chat (storefront widget + admin)
CREATE TABLE `chat_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `session_id` VARCHAR(100) NOT NULL,
    `customer_id` INT DEFAULT NULL,
    `customer_name` VARCHAR(200),
    `customer_email` VARCHAR(200),
    `message` TEXT NOT NULL,
    `sender` ENUM('customer','admin','bot') DEFAULT 'customer',
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_session` (`session_id`),
    INDEX `idx_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hero / promo banners (storefront + admin/banners.php)
CREATE TABLE `banners` (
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

-- SEO meta (admin/seo.php)
CREATE TABLE `seo_pages` (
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

-- Discount codes (checkout + admin/coupons.php)
CREATE TABLE `coupons` (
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

-- =====================
-- SEED DATA
-- =====================

-- Deal Groups
INSERT INTO `deal_groups` (`id`, `name`, `name_th`, `quantity`, `price`, `badge_text`, `badge_color`) VALUES
(1, '3 for 100', '3 ชิ้น 100 ฿', 3, 100.00, '3 for ฿100', 'bg-red-600'),
(2, '5 for 100', '5 ชิ้น 100 ฿', 5, 100.00, '5 for ฿100', 'bg-red-700'),
(3, '2 for 100', '2 ชิ้น 100 ฿', 2, 100.00, '2 for ฿100', 'bg-red-500'),
(4, '1 for 100', '1 ชิ้น 100 ฿', 1, 100.00, '฿100', 'bg-red-800'),
(5, 'Premium', 'พรีเมียม', 1, 0.00, 'Premium', 'bg-yellow-600'),
(6, '4 for 100', '4 ชิ้น 100 ฿', 4, 100.00, '4 for ฿100', 'bg-amber-600');

-- Categories (30)
INSERT INTO `categories` (`id`, `name`, `name_th`, `name_cn`, `slug`, `icon`, `description`, `sort_order`) VALUES
(1, 'Kitchen & Dining', 'ห้องครัว', '厨房餐饮', 'kitchen-dining', 'fa-utensils', 'Cooking tools, utensils, and dining accessories', 1),
(2, 'Beauty & Skincare', 'ความสวยความงาม', '美妆护肤', 'beauty-skincare', 'fa-spa', 'Skincare, makeup tools, and beauty accessories', 2),
(3, 'Phone Accessories', 'อุปกรณ์โทรศัพท์', '手机配件', 'phone-accessories', 'fa-mobile-screen', 'Cases, cables, and phone gadgets', 3),
(4, 'Stationery', 'เครื่องเขียน', '文具', 'stationery', 'fa-pen', 'Pens, notebooks, and writing supplies', 4),
(5, 'Toys & Games', 'ของเล่น', '玩具游戏', 'toys-games', 'fa-puzzle-piece', 'Fun toys, puzzles, and games for all ages', 5),
(6, 'Snacks & Food', 'ขนม & อาหาร', '零食食品', 'snacks-food', 'fa-cookie-bite', 'Thai snacks, dried fruits, and treats', 6),
(7, 'Health & Wellness', 'สุขภาพ', '健康养生', 'health-wellness', 'fa-heart-pulse', 'Health essentials and wellness products', 7),
(8, 'Bathroom Accessories', 'ห้องน้ำ', '浴室用品', 'bathroom', 'fa-bath', 'Bathroom essentials and accessories', 8),
(9, 'Home Decor', 'ตกแต่งบ้าน', '家居装饰', 'home-decor', 'fa-house', 'Decorative items for your home', 9),
(10, 'Bags & Pouches', 'กระเป๋า', '箱包收纳', 'bags-pouches', 'fa-bag-shopping', 'Tote bags, pouches, and organizers', 10),
(11, 'Socks & Apparel', 'ถุงเท้า & เสื้อผ้า', '袜子服饰', 'socks-apparel', 'fa-socks', 'Socks, bandanas, and basic apparel', 11),
(12, 'Hair Accessories', 'เครื่องประดับผม', '发饰用品', 'hair-accessories', 'fa-wand-magic-sparkles', 'Hair clips, ties, and headbands', 12),
(13, 'Cleaning Supplies', 'อุปกรณ์ทำความสะอาด', '清洁用品', 'cleaning-supplies', 'fa-broom', 'Cleaning cloths, sponges, and tools', 13),
(14, 'Tools & Hardware', 'เครื่องมือ', '工具五金', 'tools-hardware', 'fa-screwdriver-wrench', 'Mini tools and hardware essentials', 14),
(15, 'Pet Supplies', 'สัตว์เลี้ยง', '宠物用品', 'pet-supplies', 'fa-paw', 'Pet bowls, toys, and accessories', 15),
(16, 'Car Accessories', 'อุปกรณ์รถยนต์', '汽车用品', 'car-accessories', 'fa-car', 'Car fresheners, mounts, and gadgets', 16),
(17, 'Garden & Plant', 'สวน & ต้นไม้', '园艺绿植', 'garden-plant', 'fa-leaf', 'Pots, tools, and garden accessories', 17),
(18, 'Sports & Fitness', 'กีฬา', '运动健身', 'sports-fitness', 'fa-dumbbell', 'Fitness bands, bottles, and gear', 18),
(19, 'Storage & Organization', 'จัดเก็บ', '收纳整理', 'storage-organization', 'fa-box', 'Containers, dividers, and organizers', 19),
(20, 'Jewelry & Watches', 'เครื่องประดับ', '珠宝饰品', 'jewelry-watches', 'fa-gem', 'Bracelets, earrings, and necklaces', 20),
(21, 'Sunglasses & Eyewear', 'แว่นตา', '眼镜太阳镜', 'sunglasses-eyewear', 'fa-glasses', 'Fashion sunglasses and accessories', 21),
(22, 'Travel Accessories', 'อุปกรณ์เดินทาง', '旅行用品', 'travel-accessories', 'fa-plane', 'Luggage tags, covers, and travel kits', 22),
(23, 'Party Supplies', 'อุปกรณ์ปาร์ตี้', '派对用品', 'party-supplies', 'fa-champagne-glasses', 'Balloons, banners, and party items', 23),
(24, 'Craft & DIY', 'งานฝีมือ', '手工DIY', 'craft-diy', 'fa-scissors', 'Tapes, beads, and crafting supplies', 24),
(25, 'Electronics Accessories', 'อุปกรณ์อิเล็กทรอนิกส์', '电子配件', 'electronics-accessories', 'fa-plug', 'USB gadgets, mouse pads, and lights', 25),
(26, 'Baby & Kids', 'เด็ก & ทารก', '婴童用品', 'baby-kids', 'fa-baby', 'Bibs, cups, and kids essentials', 26),
(27, 'Seasonal Items', 'สินค้าตามฤดูกาล', '季节性商品', 'seasonal-items', 'fa-sun', 'Fans, towels, and seasonal goods', 27),
(28, 'Thai Souvenirs', 'ของที่ระลึกไทย', '泰国纪念品', 'thai-souvenirs', 'fa-landmark', 'Authentic Thai keychains and gifts', 28),
(29, 'Underwear & Basics', 'ชุดชั้นใน', '内衣基础款', 'underwear-basics', 'fa-shirt', 'Basic innerwear and essentials', 29),
(30, 'Office Supplies', 'อุปกรณ์สำนักงาน', '办公用品', 'office-supplies', 'fa-briefcase', 'Staplers, clips, and desk items', 30);

-- Products (90 items - 3 per category)
INSERT INTO `products` (`category_id`, `deal_group_id`, `name`, `slug`, `description`, `price`, `wholesale_price`, `wholesale_min_qty`, `stock`, `image`, `weight_grams`, `is_featured`, `is_new`) VALUES
-- Cat 1: Kitchen & Dining (3 for 100)
(1, 1, 'Silicone Spatula', 'silicone-spatula', 'Heat-resistant silicone spatula, perfect for non-stick cookware. BPA-free and easy to clean.', 39.00, 20.00, 50, 500, 'kitchen-spatula.jpg', 80, 1, 1),
(1, 1, 'Bamboo Cutting Board Mini', 'bamboo-cutting-board', 'Compact bamboo cutting board ideal for fruits and small prep work. Eco-friendly material.', 39.00, 20.00, 50, 400, 'kitchen-board.jpg', 200, 0, 0),
(1, 1, 'Ceramic Bowl Set', 'ceramic-bowl-set', 'Set of 2 elegant ceramic bowls. Microwave and dishwasher safe. Perfect for rice or soup.', 39.00, 20.00, 50, 350, 'kitchen-bowl.jpg', 300, 1, 0),
-- Cat 2: Beauty & Skincare (3 for 100)
(2, 1, 'Sheet Face Mask', 'sheet-face-mask', 'Hydrating sheet face mask with natural extracts. Brightens and moisturizes skin instantly.', 39.00, 20.00, 100, 1000, 'beauty-mask.jpg', 30, 1, 1),
(2, 1, 'Lip Balm Stick', 'lip-balm-stick', 'Moisturizing lip balm with SPF protection. Available in multiple fruity flavors.', 39.00, 20.00, 100, 800, 'beauty-lipbalm.jpg', 15, 0, 1),
(2, 1, 'Makeup Sponge Set', 'makeup-sponge-set', 'Set of 3 beauty blenders for flawless foundation application. Soft and latex-free.', 39.00, 20.00, 100, 600, 'beauty-sponge.jpg', 40, 1, 0),
-- Cat 3: Phone Accessories (1 for 100)
(3, 4, 'Clear Phone Case', 'clear-phone-case', 'Universal clear phone case with shock-absorbing corners. Fits most phone models.', 100.00, 55.00, 50, 500, 'phone-case.jpg', 50, 1, 0),
(3, 4, 'USB-C Charging Cable', 'usb-c-charging-cable', 'Durable 1-meter USB-C fast charging cable. Braided nylon for extra strength.', 100.00, 55.00, 50, 700, 'phone-cable.jpg', 40, 0, 1),
(3, 4, 'Adjustable Phone Stand', 'adjustable-phone-stand', 'Foldable phone stand for desk use. Adjustable angle, compatible with all phones.', 100.00, 55.00, 50, 400, 'phone-stand.jpg', 120, 1, 1),
-- Cat 4: Stationery (5 for 100)
(4, 2, 'Gel Pen Set 3pcs', 'gel-pen-set', 'Set of 3 smooth-writing gel pens in black, blue, and red. 0.5mm fine tip.', 25.00, 12.00, 100, 900, 'stationery-pen.jpg', 30, 0, 1),
(4, 2, 'Mini Pocket Notebook', 'mini-notebook', 'Compact A6 notebook with 80 lined pages. Ideal for notes and journaling.', 25.00, 12.00, 100, 800, 'stationery-notebook.jpg', 60, 1, 0),
(4, 2, 'Sticky Notes Neon Pack', 'sticky-notes-pack', 'Pack of 100 sticky notes in 5 neon colors. Strong adhesive, easy to peel.', 25.00, 12.00, 100, 700, 'stationery-sticky.jpg', 50, 0, 0),
-- Cat 5: Toys & Games (3 for 100)
(5, 1, 'Mini Jigsaw Puzzle', 'mini-jigsaw-puzzle', '50-piece mini jigsaw puzzle featuring Thai landmarks. Fun for all ages.', 39.00, 20.00, 50, 400, 'toys-puzzle.jpg', 100, 1, 0),
(5, 1, 'Fidget Spinner', 'fidget-spinner', 'High-speed fidget spinner with smooth bearings. Stress relief and focus toy.', 39.00, 20.00, 50, 600, 'toys-spinner.jpg', 45, 0, 1),
(5, 1, 'Balloon Animals Kit', 'balloon-animals-kit', 'Pack of 20 long balloons with pump. Create fun animal shapes easily.', 39.00, 20.00, 50, 500, 'toys-balloon.jpg', 80, 0, 0),
-- Cat 6: Snacks & Food (5 for 100)
(6, 2, 'Dried Mango Pack', 'dried-mango-pack', 'Premium Thai dried mango slices. Sweet, chewy, and naturally delicious.', 25.00, 12.00, 200, 2000, 'snack-mango.jpg', 40, 1, 1),
(6, 2, 'Coconut Chips', 'coconut-chips', 'Crispy toasted coconut chips. Lightly salted, all natural ingredients.', 25.00, 12.00, 200, 1500, 'snack-coconut.jpg', 35, 1, 0),
(6, 2, 'Thai Rice Crackers', 'thai-rice-crackers', 'Traditional Thai rice crackers with seaweed flavor. Crunchy and savory.', 25.00, 12.00, 200, 1800, 'snack-crackers.jpg', 50, 0, 0),
-- Cat 7: Health & Wellness (2 for 100)
(7, 3, 'Hand Sanitizer Gel 50ml', 'hand-sanitizer-gel', 'Antibacterial hand sanitizer gel with aloe vera. 70% alcohol, pocket-sized.', 59.00, 30.00, 100, 1000, 'health-sanitizer.jpg', 60, 0, 0),
(7, 3, 'Essential Oil Roll-On', 'essential-oil-roller', 'Lavender essential oil roll-on for relaxation and stress relief. 10ml bottle.', 59.00, 30.00, 100, 500, 'health-oil.jpg', 25, 1, 1),
(7, 3, 'Cooling Patches 4pcs', 'cooling-patches', 'Instant cooling gel patches for headaches and fever. Pack of 4 adhesive patches.', 59.00, 30.00, 100, 800, 'health-patches.jpg', 50, 0, 0),
-- Cat 8: Bathroom (3 for 100)
(8, 1, 'Bamboo Toothbrush', 'bamboo-toothbrush', 'Eco-friendly bamboo toothbrush with soft bristles. Biodegradable handle.', 39.00, 20.00, 100, 600, 'bath-toothbrush.jpg', 20, 1, 1),
(8, 1, 'Ceramic Soap Dish', 'ceramic-soap-dish', 'Minimalist ceramic soap dish with drainage holes. Keeps soap dry and clean.', 39.00, 20.00, 50, 400, 'bath-soapdish.jpg', 150, 0, 0),
(8, 1, 'Shower Cap Set 3pcs', 'shower-cap-set', 'Set of 3 reusable waterproof shower caps. Elastic fit, cute patterns.', 39.00, 20.00, 100, 500, 'bath-showercap.jpg', 30, 0, 0),
-- Cat 9: Home Decor (1 for 100)
(9, 4, 'LED Candle Set', 'led-candle-set', 'Set of 2 flameless LED candles with realistic flickering. Battery operated.', 100.00, 55.00, 50, 300, 'decor-candle.jpg', 100, 1, 1),
(9, 4, 'Mini Photo Frame', 'mini-photo-frame', 'Elegant 4x6 inch photo frame with gold accent trim. Desktop or wall mount.', 100.00, 55.00, 50, 350, 'decor-frame.jpg', 150, 0, 0),
(9, 4, 'Artificial Succulent Pot', 'artificial-succulent', 'Realistic faux succulent in a mini ceramic pot. Zero maintenance decor.', 100.00, 55.00, 50, 250, 'decor-succulent.jpg', 120, 1, 0),
-- Cat 10: Bags & Pouches (1 for 100)
(10, 4, 'Canvas Tote Bag', 'canvas-tote-bag', 'Sturdy cotton canvas tote bag with Thai print design. Reusable and eco-friendly.', 100.00, 55.00, 50, 400, 'bag-tote.jpg', 150, 1, 1),
(10, 4, 'Cosmetic Pouch', 'cosmetic-pouch', 'Waterproof cosmetic pouch with zipper. Perfect for travel makeup storage.', 100.00, 55.00, 50, 350, 'bag-cosmetic.jpg', 60, 0, 0),
(10, 4, 'Mini Coin Purse', 'mini-coin-purse', 'Cute mini coin purse with clasp closure. Thai elephant print design.', 100.00, 55.00, 50, 500, 'bag-coinpurse.jpg', 30, 0, 1),
-- Cat 11: Socks & Apparel (5 for 100)
(11, 2, 'Cotton Ankle Socks', 'cotton-ankle-socks', 'Comfortable cotton ankle socks. Breathable and moisture-wicking. One size fits most.', 25.00, 12.00, 200, 2000, 'socks-ankle.jpg', 30, 0, 0),
(11, 2, 'Paisley Bandana', 'paisley-bandana', 'Classic paisley print bandana. 100% cotton, multi-purpose use.', 25.00, 12.00, 200, 800, 'socks-bandana.jpg', 25, 1, 0),
(11, 2, 'Velvet Hair Scrunchie', 'velvet-scrunchie', 'Soft velvet hair scrunchie. Gentle on hair, stylish accessory.', 25.00, 12.00, 200, 1200, 'socks-scrunchie.jpg', 10, 0, 1),
-- Cat 12: Hair Accessories (5 for 100)
(12, 2, 'Pearl Hair Clip Set', 'pearl-hair-clip-set', 'Set of 4 elegant pearl hair clips. Gold-tone metal, versatile styling.', 25.00, 12.00, 200, 900, 'hair-clips.jpg', 20, 1, 1),
(12, 2, 'Elastic Hair Ties 10pcs', 'elastic-hair-ties', 'Pack of 10 elastic hair ties in assorted colors. Strong hold, no damage.', 25.00, 12.00, 200, 1500, 'hair-ties.jpg', 15, 0, 0),
(12, 2, 'Satin Headband', 'satin-headband', 'Elegant satin-wrapped headband. Comfortable fit, chic look.', 25.00, 12.00, 200, 700, 'hair-headband.jpg', 25, 0, 0),
-- Cat 13: Cleaning Supplies (3 for 100)
(13, 1, 'Microfiber Cloth 3pcs', 'microfiber-cloth', 'Pack of 3 ultra-absorbent microfiber cleaning cloths. Lint-free, reusable.', 39.00, 20.00, 100, 600, 'clean-cloth.jpg', 60, 0, 0),
(13, 1, 'Scrub Sponge Set', 'scrub-sponge-set', 'Set of 5 dual-sided scrub sponges. Non-scratch and heavy-duty sides.', 39.00, 20.00, 100, 800, 'clean-sponge.jpg', 80, 1, 0),
(13, 1, 'Lint Roller', 'lint-roller', 'Sticky lint roller with 30 peelable sheets. Removes pet hair and lint.', 39.00, 20.00, 100, 500, 'clean-lint.jpg', 70, 0, 1),
-- Cat 14: Tools & Hardware (2 for 100)
(14, 3, 'Mini Screwdriver Set', 'mini-screwdriver-set', '6-in-1 precision screwdriver set. Phillips and flathead bits included.', 59.00, 30.00, 50, 400, 'tool-screwdriver.jpg', 80, 1, 0),
(14, 3, 'Retractable Tape Measure', 'tape-measure', '3-meter retractable tape measure with lock. Compact and portable.', 59.00, 30.00, 50, 350, 'tool-tape.jpg', 90, 0, 0),
(14, 3, 'Cable Ties Pack 50pcs', 'cable-ties-pack', 'Pack of 50 nylon cable ties in assorted sizes. Strong and reusable.', 59.00, 30.00, 100, 700, 'tool-cableties.jpg', 60, 0, 1),
-- Cat 15: Pet Supplies (2 for 100)
(15, 3, 'Stainless Pet Bowl', 'stainless-pet-bowl', 'Non-slip stainless steel pet bowl. Suitable for cats and small dogs.', 59.00, 30.00, 50, 400, 'pet-bowl.jpg', 120, 1, 0),
(15, 3, 'Cat Toy Mouse', 'cat-toy-mouse', 'Plush mouse toy with catnip inside. Stimulates play and exercise.', 59.00, 30.00, 50, 500, 'pet-mouse.jpg', 20, 0, 1),
(15, 3, 'Pet Grooming Brush', 'pet-grooming-brush', 'Gentle pet grooming brush for removing loose fur. Ergonomic handle.', 59.00, 30.00, 50, 350, 'pet-brush.jpg', 60, 0, 0),
-- Cat 16: Car Accessories (1 for 100)
(16, 4, 'Car Air Freshener', 'car-air-freshener', 'Long-lasting car air freshener clip. Refreshing ocean breeze scent.', 100.00, 55.00, 50, 600, 'car-freshener.jpg', 30, 1, 0),
(16, 4, 'Magnetic Phone Car Mount', 'phone-car-mount', 'Strong magnetic car phone mount. 360° rotation, easy one-hand operation.', 100.00, 55.00, 50, 400, 'car-mount.jpg', 80, 0, 1),
(16, 4, 'Car Tissue Box Holder', 'car-tissue-holder', 'Sun visor tissue box holder. Saves space, easy to refill.', 100.00, 55.00, 50, 350, 'car-tissue.jpg', 50, 0, 0),
-- Cat 17: Garden & Plant (2 for 100)
(17, 3, 'Ceramic Plant Pot Mini', 'ceramic-plant-pot', 'Cute mini ceramic pot with drainage hole. Perfect for succulents.', 59.00, 30.00, 50, 300, 'garden-pot.jpg', 200, 1, 1),
(17, 3, 'Spray Bottle 200ml', 'spray-bottle', 'Fine mist spray bottle for plants and cleaning. Trigger pump, refillable.', 59.00, 30.00, 100, 500, 'garden-spray.jpg', 60, 0, 0),
(17, 3, 'Gardening Gloves', 'gardening-gloves', 'Lightweight gardening gloves with grip coating. Protects hands from thorns.', 59.00, 30.00, 100, 400, 'garden-gloves.jpg', 50, 0, 0),
-- Cat 18: Sports & Fitness (1 for 100)
(18, 4, 'Resistance Band', 'resistance-band', 'Latex resistance band for home workouts. Medium resistance level.', 100.00, 55.00, 50, 400, 'sport-band.jpg', 60, 1, 0),
(18, 4, 'Water Bottle 500ml', 'water-bottle-500ml', 'BPA-free water bottle with flip-top lid. Leak-proof, great for gym.', 100.00, 55.00, 50, 500, 'sport-bottle.jpg', 80, 0, 1),
(18, 4, 'Speed Jump Rope', 'speed-jump-rope', 'Adjustable speed jump rope with comfortable handles. Great cardio tool.', 100.00, 55.00, 50, 350, 'sport-rope.jpg', 100, 0, 0),
-- Cat 19: Storage & Organization (2 for 100)
(19, 3, 'Plastic Container 3pcs', 'plastic-container-set', 'Set of 3 stackable food containers with snap lids. Microwave safe.', 59.00, 30.00, 50, 500, 'storage-container.jpg', 150, 1, 0),
(19, 3, 'Drawer Divider Set', 'drawer-divider-set', 'Adjustable drawer dividers for organizing clothes and accessories.', 59.00, 30.00, 50, 300, 'storage-divider.jpg', 80, 0, 1),
(19, 3, 'Vacuum Storage Bag', 'vacuum-storage-bag', 'Space-saving vacuum storage bag. Compress clothes and bedding by 75%.', 59.00, 30.00, 50, 400, 'storage-vacuum.jpg', 40, 0, 0),
-- Cat 20: Jewelry & Watches (5 for 100)
(20, 2, 'Beaded Bracelet', 'beaded-bracelet', 'Natural stone beaded bracelet. Elastic stretch fit, unisex design.', 25.00, 12.00, 200, 800, 'jewelry-bracelet.jpg', 15, 1, 1),
(20, 2, 'Crystal Stud Earrings', 'crystal-stud-earrings', 'Sparkling crystal stud earrings. Hypoallergenic, surgical steel posts.', 25.00, 12.00, 200, 600, 'jewelry-earrings.jpg', 5, 0, 0),
(20, 2, 'Thin Chain Necklace', 'thin-chain-necklace', 'Delicate thin chain necklace in gold tone. 45cm length with extender.', 25.00, 12.00, 200, 500, 'jewelry-necklace.jpg', 10, 0, 0),
-- Cat 21: Sunglasses & Eyewear (Premium)
(21, 5, 'Classic Aviator Sunglasses', 'classic-aviator', 'Classic aviator sunglasses with UV400 protection. Metal frame, unisex.', 199.00, 99.00, 50, 300, 'sun-aviator.jpg', 30, 1, 1),
(21, 5, 'Polarized Sport Shades', 'polarized-sport-shades', 'Polarized sport sunglasses for outdoor activities. Lightweight frame.', 199.00, 99.00, 50, 250, 'sun-sport.jpg', 35, 0, 0),
(21, 5, 'Retro Round Glasses', 'retro-round-glasses', 'Vintage retro round sunglasses. Trendy style with UV protection.', 179.00, 89.00, 50, 200, 'sun-retro.jpg', 25, 1, 0),
-- Cat 22: Travel Accessories (1 for 100)
(22, 4, 'Luggage Tag Set 2pcs', 'luggage-tag-set', 'Set of 2 colorful PVC luggage tags. Write-on address card included.', 100.00, 55.00, 50, 500, 'travel-tag.jpg', 30, 0, 1),
(22, 4, 'Passport Cover', 'passport-cover', 'PU leather passport cover with card slots. Protects and organizes.', 100.00, 55.00, 50, 400, 'travel-passport.jpg', 40, 1, 0),
(22, 4, 'Travel Bottle Kit 4pcs', 'travel-bottle-kit', 'Set of 4 refillable travel bottles in clear pouch. TSA approved sizes.', 100.00, 55.00, 50, 350, 'travel-bottles.jpg', 80, 0, 0),
-- Cat 23: Party Supplies (5 for 100)
(23, 2, 'Balloon Pack 10pcs', 'balloon-pack', 'Assorted color latex balloons. Pack of 10 for parties and celebrations.', 25.00, 12.00, 200, 1000, 'party-balloon.jpg', 30, 0, 0),
(23, 2, 'Paper Cup Set 10pcs', 'paper-cup-set', 'Pack of 10 paper cups with fun patterns. Suitable for hot and cold drinks.', 25.00, 12.00, 200, 800, 'party-cups.jpg', 40, 1, 0),
(23, 2, 'Happy Birthday Banner', 'birthday-banner', 'Glitter gold "Happy Birthday" letter banner. 2 meters, reusable.', 25.00, 12.00, 200, 600, 'party-banner.jpg', 25, 0, 1),
-- Cat 24: Craft & DIY (5 for 100)
(24, 2, 'Washi Tape Roll', 'washi-tape-roll', 'Decorative washi masking tape. 15mm x 5m, assorted patterns available.', 25.00, 12.00, 200, 700, 'craft-tape.jpg', 20, 0, 1),
(24, 2, 'Bead Jewelry Kit', 'bead-jewelry-kit', 'DIY bead kit with elastic string. Create your own bracelets and necklaces.', 25.00, 12.00, 200, 500, 'craft-beads.jpg', 50, 1, 0),
(24, 2, 'Sticker Sheet Pack 5pcs', 'sticker-sheet-pack', 'Pack of 5 decorative sticker sheets. Cute designs for journaling and planners.', 25.00, 12.00, 200, 900, 'craft-stickers.jpg', 15, 0, 0),
-- Cat 25: Electronics Accessories (1 for 100)
(25, 4, 'USB LED Strip Light', 'usb-led-light', 'USB powered LED strip light. 1 meter, warm white. Desk and room ambiance.', 100.00, 55.00, 50, 400, 'elec-led.jpg', 50, 1, 1),
(25, 4, 'Ergonomic Mouse Pad', 'ergonomic-mouse-pad', 'Mouse pad with wrist rest support. Non-slip rubber base, smooth surface.', 100.00, 55.00, 50, 350, 'elec-mousepad.jpg', 120, 0, 0),
(25, 4, 'Cable Organizer Clips', 'cable-organizer-clips', 'Set of 5 adhesive cable management clips. Keeps desk cords tidy.', 100.00, 55.00, 50, 500, 'elec-cable.jpg', 30, 0, 0),
-- Cat 26: Baby & Kids (2 for 100)
(26, 3, 'Cotton Baby Bib', 'cotton-baby-bib', 'Soft cotton baby bib with snap closure. Absorbent, cute animal prints.', 59.00, 30.00, 100, 400, 'baby-bib.jpg', 30, 0, 1),
(26, 3, 'Kids Sippy Cup', 'kids-sippy-cup', 'Spill-proof sippy cup with handles. BPA-free, 250ml capacity.', 59.00, 30.00, 50, 350, 'baby-cup.jpg', 80, 1, 0),
(26, 3, 'Baby Socks Set 3pcs', 'baby-socks-set', 'Pack of 3 soft cotton baby socks. Anti-slip sole, 0-12 months.', 59.00, 30.00, 100, 600, 'baby-socks.jpg', 25, 0, 0),
-- Cat 27: Seasonal Items (1 for 100)
(27, 4, 'Mini Handheld Fan', 'mini-handheld-fan', 'Portable mini fan with folding design. Battery powered, 3 speed settings.', 100.00, 55.00, 50, 400, 'season-fan.jpg', 80, 1, 1),
(27, 4, 'Cooling Towel', 'cooling-towel', 'Instant cooling towel for sports and outdoor. Soak, wring, snap to activate.', 100.00, 55.00, 50, 500, 'season-towel.jpg', 50, 0, 0),
(27, 4, 'Silicone Ice Cube Tray', 'ice-cube-tray', 'Flexible silicone ice tray with lid. Makes 15 cubes, easy release.', 100.00, 55.00, 50, 350, 'season-ice.jpg', 100, 0, 0),
-- Cat 28: Thai Souvenirs (1 for 100)
(28, 4, 'Elephant Keychain', 'elephant-keychain', 'Hand-painted wooden elephant keychain. Authentic Thai craftsmanship.', 100.00, 55.00, 100, 800, 'thai-keychain.jpg', 20, 1, 1),
(28, 4, 'Thai Silk Pouch', 'thai-silk-pouch', 'Beautiful Thai silk coin pouch with elephant pattern. Handmade in Thailand.', 100.00, 55.00, 100, 500, 'thai-silk.jpg', 25, 1, 0),
(28, 4, 'Temple Fridge Magnet', 'temple-fridge-magnet', 'Resin fridge magnet featuring famous Thai temples. Detailed 3D design.', 100.00, 55.00, 100, 600, 'thai-magnet.jpg', 30, 0, 0),
-- Cat 29: Underwear & Basics (3 for 100)
(29, 1, 'Cotton Briefs', 'cotton-briefs', 'Comfortable cotton briefs with elastic waistband. Breathable fabric.', 39.00, 20.00, 100, 1000, 'basic-briefs.jpg', 30, 0, 0),
(29, 1, 'Basic Tank Top', 'basic-tank-top', 'Lightweight cotton tank top. Available in white and black. Casual fit.', 39.00, 20.00, 100, 800, 'basic-tank.jpg', 60, 1, 1),
(29, 1, 'Comfort Socks 2-Pack', 'comfort-socks-pack', 'Pack of 2 mid-calf cotton socks. Cushioned sole, ribbed cuff.', 39.00, 20.00, 100, 900, 'basic-socks.jpg', 40, 0, 0),
-- Cat 30: Office Supplies (3 for 100)
(30, 1, 'Mini Stapler', 'mini-stapler', 'Compact mini stapler with 1000 staples included. Fits in pocket or drawer.', 39.00, 20.00, 100, 500, 'office-stapler.jpg', 50, 0, 1),
(30, 1, 'Paper Clip Box 100pcs', 'paper-clip-box', 'Box of 100 colorful paper clips. Vinyl coated, rust-resistant.', 39.00, 20.00, 100, 700, 'office-clips.jpg', 80, 1, 0),
(30, 1, 'Sticky Index Tabs', 'sticky-index-tabs', 'Set of 200 sticky index tabs in 5 colors. Mark and organize documents.', 39.00, 20.00, 100, 600, 'office-tabs.jpg', 20, 0, 0);

-- Shipping Zones
INSERT INTO `shipping_zones` (`zone_name`, `countries`, `base_rate`, `per_kg_rate`, `free_shipping_min`, `estimated_days`) VALUES
('Thailand (Domestic)', 'Thailand', 50.00, 15.00, 500.00, '1-3 days'),
('Southeast Asia', 'Malaysia,Singapore,Indonesia,Philippines,Vietnam,Cambodia,Laos,Myanmar', 150.00, 60.00, 3000.00, '5-10 days'),
('East Asia', 'Japan,South Korea,Taiwan,Hong Kong,China', 200.00, 80.00, 5000.00, '7-14 days'),
('South Asia', 'India,Bangladesh,Sri Lanka,Pakistan,Nepal', 250.00, 90.00, 5000.00, '10-18 days'),
('Oceania', 'Australia,New Zealand', 300.00, 100.00, 8000.00, '10-18 days'),
('Europe', 'United Kingdom,France,Germany,Italy,Spain,Netherlands,Sweden,Switzerland,Poland,Belgium', 350.00, 120.00, 10000.00, '14-25 days'),
('North America', 'United States,Canada,Mexico', 350.00, 120.00, 10000.00, '14-25 days'),
('Middle East', 'UAE,Saudi Arabia,Qatar,Kuwait,Bahrain,Oman', 300.00, 100.00, 8000.00, '10-20 days'),
('Africa', 'South Africa,Nigeria,Kenya,Egypt,Morocco', 400.00, 150.00, 15000.00, '18-30 days'),
('South America', 'Brazil,Argentina,Chile,Colombia,Peru', 400.00, 150.00, 15000.00, '18-30 days');

-- Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', '100 Baht Shop Thailand'),
('site_tagline', 'Mix & Match Quality Products from Thailand'),
('currency', 'THB'),
('currency_symbol', '฿'),
('contact_email', 'info@100bahtshop.com'),
('contact_phone', '+66-2-XXX-XXXX'),
('contact_line', '@100bahtshop'),
('address', 'Bangkok, Thailand'),
('min_wholesale_qty', '50'),
('wholesale_discount_tier1', '10'),
('wholesale_discount_tier2', '20'),
('wholesale_discount_tier3', '30'),
('wholesale_discount_tier4', '40');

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

INSERT INTO `banners` (`title`, `subtitle`, `image_url`, `link_url`, `button_text`, `bg_color`, `position`, `sort_order`) VALUES
('MIX & MATCH 3 for ฿100', 'Choose any 3 items from our collection!', 'https://cdn.dummyjson.com/product-images/kitchen-accessories/bamboo-spatula/1.webp', '/project2/products.php?deal=3-for-100', 'SHOP NOW', '#dc2626', 'hero', 1),
('WHOLESALE DEALS', 'Up to 40% off for bulk orders - Ship worldwide!', 'https://cdn.dummyjson.com/product-images/beauty/powder-canister/1.webp', '/project2/wholesale.php', 'GET QUOTE', '#991b1b', 'hero', 2),
('NEW ARRIVALS', 'Premium products from ฿100 - Quality guaranteed!', 'https://cdn.dummyjson.com/product-images/sunglasses/sunglasses/1.webp', '/project2/products.php?filter=new', 'EXPLORE', '#b91c1c', 'hero', 3);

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

-- Admin User (default password: password — change after first login)
INSERT INTO `admin_users` (`username`, `password`, `name`, `email`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@100bahtshop.com', 'admin');
