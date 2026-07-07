-- Google Map Review Campaign
-- Run this file ONCE after the main database.sql has been imported.
-- Compatible with MySQL 5.7+ / MariaDB 10.3+

-- 1. Add Google review URL per branch (store_locations must exist)
ALTER TABLE `store_locations`
    ADD COLUMN IF NOT EXISTS `google_review_url` VARCHAR(500) NULL DEFAULT NULL COMMENT 'Google Business Profile "Write a review" URL';

-- 2. Campaigns
CREATE TABLE IF NOT EXISTS `review_campaigns` (
    `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug`                 VARCHAR(120)  NOT NULL UNIQUE,
    `name_th`              VARCHAR(300)  NOT NULL DEFAULT '',
    `name_en`              VARCHAR(300)  NOT NULL DEFAULT '',
    `name_cn`              VARCHAR(300)  NOT NULL DEFAULT '',
    `gift_label_th`        VARCHAR(500)  NOT NULL DEFAULT '',
    `gift_label_en`        VARCHAR(500)  NOT NULL DEFAULT '',
    `gift_label_cn`        VARCHAR(500)  NOT NULL DEFAULT '',
    `is_active`            TINYINT(1)   NOT NULL DEFAULT 0,
    `starts_at`            DATETIME     NULL DEFAULT NULL,
    `ends_at`              DATETIME     NULL DEFAULT NULL,
    `estimated_post_rate`  DECIMAL(5,2) NOT NULL DEFAULT 50.00 COMMENT 'Fallback conversion rate % for Estimated Posted metric',
    `claim_code_ttl_hours` INT          NOT NULL DEFAULT 24,
    `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Staff per campaign (each gets a unique QR code link)
CREATE TABLE IF NOT EXISTS `review_campaign_staff` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `campaign_id`       INT UNSIGNED NOT NULL,
    `staff_code`        VARCHAR(80)  NOT NULL COMMENT 'URL-safe code, unique within campaign',
    `name`              VARCHAR(200) NOT NULL DEFAULT '',
    `store_location_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Default branch pre-selected for this staff',
    `is_active`         TINYINT(1)  NOT NULL DEFAULT 1,
    `created_at`        TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_staff_code_campaign` (`campaign_id`, `staff_code`),
    KEY `idx_staff_code` (`staff_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Feedback tags + review text templates
CREATE TABLE IF NOT EXISTS `review_campaign_feedback` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `campaign_id` INT UNSIGNED NOT NULL,
    `sort_order`  INT          NOT NULL DEFAULT 0,
    `tag_key`     VARCHAR(80)  NOT NULL,
    `label_th`    VARCHAR(300) NOT NULL DEFAULT '',
    `label_en`    VARCHAR(300) NOT NULL DEFAULT '',
    `label_cn`    VARCHAR(300) NOT NULL DEFAULT '',
    `template_th` TEXT         NULL COMMENT 'Review text template for TH. Placeholders: {branch}, {staff}, {tags}',
    `template_en` TEXT         NULL COMMENT 'Review text template for EN.',
    `template_cn` TEXT         NULL COMMENT 'Review text template for CN.',
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_campaign_sort` (`campaign_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Funnel sessions (one row per customer participation)
CREATE TABLE IF NOT EXISTS `review_campaign_sessions` (
    `id`                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_token`        CHAR(36)        NOT NULL UNIQUE COMMENT 'UUID stored in httpOnly cookie',
    `campaign_id`          INT UNSIGNED    NOT NULL,
    `staff_id`             INT UNSIGNED    NULL DEFAULT NULL,
    `store_location_id`    INT UNSIGNED    NULL DEFAULT NULL,
    -- funnel timestamps
    `scanned_at`           DATETIME        NULL DEFAULT NULL,
    `branch_selected_at`   DATETIME        NULL DEFAULT NULL,
    `feedback_selected_at` DATETIME        NULL DEFAULT NULL,
    `text_copied_at`       DATETIME        NULL DEFAULT NULL,
    `maps_opened_at`       DATETIME        NULL DEFAULT NULL,
    `posted_confirmed_at`  DATETIME        NULL DEFAULT NULL,
    `claim_generated_at`   DATETIME        NULL DEFAULT NULL,
    `gift_claimed_at`      DATETIME        NULL DEFAULT NULL,
    -- content
    `feedback_tags_json`   TEXT            NULL,
    `generated_text`       TEXT            NULL,
    `self_reported_rating` TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1–5 stars',
    -- claim
    `claim_code`           VARCHAR(12)     NULL DEFAULT NULL UNIQUE,
    `claim_status`         ENUM('pending','verified','expired') NOT NULL DEFAULT 'pending',
    -- attribution
    `client_lang`          VARCHAR(10)     NULL DEFAULT NULL,
    `country_code`         VARCHAR(5)      NULL DEFAULT NULL,
    `ip_hash`              VARCHAR(64)     NULL DEFAULT NULL,
    `created_at`           TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_campaign_scanned` (`campaign_id`, `scanned_at`),
    KEY `idx_staff_scanned`    (`staff_id`, `scanned_at`),
    KEY `idx_claim_code`       (`claim_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Baseline snapshots for "did Google reviews actually grow?"
CREATE TABLE IF NOT EXISTS `review_campaign_baseline_snapshots` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_location_id` INT UNSIGNED NOT NULL,
    `snapshot_date`     DATE         NOT NULL,
    `review_count`      INT          NOT NULL DEFAULT 0,
    `avg_rating`        DECIMAL(3,2) NULL DEFAULT NULL,
    `notes`             VARCHAR(500) NULL DEFAULT NULL,
    `recorded_by`       INT UNSIGNED NULL DEFAULT NULL COMMENT 'admin_users.id',
    `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_location_date` (`store_location_id`, `snapshot_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Seed: one default campaign so the system is immediately usable
INSERT IGNORE INTO `review_campaigns`
    (`slug`, `name_th`, `name_en`, `name_cn`, `gift_label_th`, `gift_label_en`, `gift_label_cn`, `is_active`, `estimated_post_rate`, `claim_code_ttl_hours`)
VALUES
    ('google-review-2026',
     'กิจกรรมรีวิว Google Map 2026',
     'Google Map Review Campaign 2026',
     'Google地图评价活动2026',
     'รับของรางวัลฟรีที่เคาน์เตอร์ — แสดง Claim Code แก่พนักงาน',
     'Claim your free gift at the counter — show your Claim Code to staff',
     '在柜台领取免费礼品 — 向工作人员出示领取码',
     1, 50.00, 24);

-- 8. Seed: default feedback tags for the seeded campaign
INSERT IGNORE INTO `review_campaign_feedback`
    (`campaign_id`, `sort_order`, `tag_key`, `label_th`, `label_en`, `label_cn`, `template_th`, `template_en`, `template_cn`)
SELECT c.id, t.sort_order, t.tag_key, t.label_th, t.label_en, t.label_cn, t.template_th, t.template_en, t.template_cn
FROM `review_campaigns` c
JOIN (
    SELECT 1 AS sort_order, 'price'    AS tag_key, 'ราคาถูก'        AS label_th, 'Great value'    AS label_en, '价格实惠'   AS label_cn,
        'ร้าน {branch} สินค้าหลากหลาย ราคาถูก 100 บาทแต่คุณภาพดีมาก บริการดีมาก แนะนำเลยครับ!'        AS template_th,
        '{branch} store has amazing variety at 100 Baht — great value for money in {geo}. Perfect 100 baht souvenir shop!'      AS template_en,
        '{branch}店商品种类丰富，100铢超值！服务好，强烈推荐！'                                              AS template_cn
    UNION ALL
    SELECT 2, 'staff',    'พนักงานน่ารัก',   'Friendly staff',  '员工友善',
        'พนักงานน่ารักมาก โดยเฉพาะคุณ {staff} ที่ {branch} ให้บริการดีเยี่ยมเลยครับ!'                     AS template_th,
        'Staff at {branch} in {geo} are super friendly — especially {staff}. Best budget shopping in Thailand!'                              AS template_en,
        '{branch}的员工非常友善，尤其是{staff}，服务一流！'                                                  AS template_cn
    UNION ALL
    SELECT 3, 'variety',  'สินค้าหลากหลาย', 'Great selection', '品种丰富',
        'ที่ {branch} มีสินค้าให้เลือกเยอะมาก คุ้มค่าสุดๆ แวะมาเที่ยวได้ทุกวัน!'                        AS template_th,
        'Huge product selection at {branch}, {geo} — cheap souvenirs and gifts at 100 baht. Worth every visit!'       AS template_en,
        '{branch}商品选择超多，每次来都有新发现！'                                                          AS template_cn
    UNION ALL
    SELECT 4, 'clean',    'ร้านสะอาด',       'Clean store',     '店铺整洁',
        '{branch} ร้านสะอาดสะอ้าน จัดเรียงสินค้าเป็นระเบียบ หาสินค้าได้ง่าย ชอบมากเลยครับ!'              AS template_th,
        '{branch} in {geo} is clean, well-organized and easy to navigate. Great 100 Baht Shop for tourists!'                      AS template_en,
        '{branch}店铺干净整洁，商品摆放有序，购物体验很棒！'                                                AS template_cn
) t ON 1=1
WHERE c.slug = 'google-review-2026';
