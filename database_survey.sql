-- Customer Experience Survey Campaign
-- Run after the main project database has been imported.

CREATE TABLE IF NOT EXISTS `survey_campaigns` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(120) NOT NULL,
  `name_th` VARCHAR(255) NULL DEFAULT NULL,
  `name_en` VARCHAR(255) NULL DEFAULT NULL,
  `name_cn` VARCHAR(255) NULL DEFAULT NULL,
  `reward_type` ENUM('none','claim_code','coupon_code') NOT NULL DEFAULT 'claim_code',
  `reward_label_en` VARCHAR(255) NULL DEFAULT NULL,
  `reward_label_th` VARCHAR(255) NULL DEFAULT NULL,
  `reward_label_cn` VARCHAR(255) NULL DEFAULT NULL,
  `coupon_code` VARCHAR(80) NULL DEFAULT NULL,
  `claim_code_ttl_hours` INT UNSIGNED NOT NULL DEFAULT 24,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `starts_at` DATETIME NULL DEFAULT NULL,
  `ends_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_survey_campaign_slug` (`slug`),
  KEY `idx_survey_campaign_active` (`is_active`, `starts_at`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `survey_questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` INT UNSIGNED NOT NULL,
  `section_number` TINYINT UNSIGNED NOT NULL,
  `section_title_en` VARCHAR(255) NOT NULL,
  `question_number` TINYINT UNSIGNED NOT NULL,
  `question_text_en` TEXT NOT NULL,
  `question_type` ENUM('single','multi','text') NOT NULL DEFAULT 'single',
  `options_json` JSON NULL DEFAULT NULL,
  `has_followup` TINYINT(1) NOT NULL DEFAULT 0,
  `followup_question_en` TEXT NULL DEFAULT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_survey_questions_campaign` (`campaign_id`, `section_number`, `sort_order`),
  CONSTRAINT `fk_survey_questions_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `survey_campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `survey_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_token` CHAR(36) NOT NULL,
  `campaign_id` INT UNSIGNED NOT NULL,
  `staff_code` VARCHAR(80) NULL DEFAULT NULL,
  `started_at` DATETIME NOT NULL,
  `completed_at` DATETIME NULL DEFAULT NULL,
  `reward_code` VARCHAR(40) NULL DEFAULT NULL,
  `reward_claimed_at` DATETIME NULL DEFAULT NULL,
  `country_code` VARCHAR(5) NULL DEFAULT NULL,
  `ip_hash` CHAR(64) NULL DEFAULT NULL,
  `is_complete` TINYINT(1) NOT NULL DEFAULT 0,
  `current_section` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `user_agent` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_survey_session_token` (`session_token`),
  UNIQUE KEY `uniq_survey_reward_code` (`reward_code`),
  KEY `idx_survey_sessions_campaign` (`campaign_id`, `started_at`),
  KEY `idx_survey_sessions_complete` (`is_complete`, `completed_at`),
  KEY `idx_survey_sessions_country` (`country_code`),
  CONSTRAINT `fk_survey_sessions_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `survey_campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `survey_sessions`
  ADD COLUMN IF NOT EXISTS `sheet_synced_at` DATETIME NULL DEFAULT NULL AFTER `reward_claimed_at`,
  ADD COLUMN IF NOT EXISTS `sheet_sync_error` TEXT NULL DEFAULT NULL AFTER `sheet_synced_at`;

CREATE TABLE IF NOT EXISTS `survey_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `answer_json` JSON NULL DEFAULT NULL,
  `followup_text` TEXT NULL DEFAULT NULL,
  `answered_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_survey_answer` (`session_id`, `question_id`),
  KEY `idx_survey_answers_question` (`question_id`),
  CONSTRAINT `fk_survey_answers_session` FOREIGN KEY (`session_id`) REFERENCES `survey_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_survey_answers_question` FOREIGN KEY (`question_id`) REFERENCES `survey_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `survey_campaigns`
   SET `slug` = 'customer-experience-survey-2026'
 WHERE `slug` = 'flagship-store-survey-2026';

INSERT INTO `survey_campaigns`
  (`slug`, `name_th`, `name_en`, `name_cn`, `reward_type`, `reward_label_en`, `reward_label_th`, `reward_label_cn`, `claim_code_ttl_hours`, `is_active`)
VALUES
  ('customer-experience-survey-2026', 'Customer Experience Survey', 'Customer Experience Survey', '顾客体验问卷', 'claim_code', 'Complete the survey and claim your free souvenir at the counter', 'ตอบแบบสอบถามเพื่อรับของที่ระลึกฟรีที่เคาน์เตอร์', '完成问卷后到柜台领取免费纪念品', 24, 1)
ON DUPLICATE KEY UPDATE
  `name_th` = VALUES(`name_th`),
  `name_en` = VALUES(`name_en`),
  `name_cn` = VALUES(`name_cn`),
  `reward_label_en` = VALUES(`reward_label_en`);

SET @survey_campaign_id = (SELECT `id` FROM `survey_campaigns` WHERE `slug` = 'customer-experience-survey-2026' LIMIT 1);

DELETE FROM `survey_questions` WHERE `campaign_id` = @survey_campaign_id;

INSERT INTO `survey_questions`
(`campaign_id`, `section_number`, `section_title_en`, `question_number`, `question_text_en`, `question_type`, `options_json`, `has_followup`, `followup_question_en`, `sort_order`) VALUES
(@survey_campaign_id, 1, 'Customer Profile', 1, 'Where are you from?', 'single', JSON_ARRAY('Philippines','China','Thailand','Europe','Korea','Japan','Indonesia','Malaysia','Taiwan','India','Hong Kong','Spain','Vietnam','USA','Myanmar'), 0, NULL, 10),
(@survey_campaign_id, 1, 'Customer Profile', 2, 'Is this your first time visiting 100 Baht Shop Thailand?', 'single', JSON_ARRAY('First time','2-5 times','More than 5 times'), 0, NULL, 20),
(@survey_campaign_id, 1, 'Customer Profile', 3, 'Who are you traveling with in Thailand?', 'single', JSON_ARRAY('Alone','Friends','Family','Couple','Tour group'), 0, NULL, 30),

(@survey_campaign_id, 2, 'Shopping Behavior', 4, 'What do you like to buy most in our store?', 'multi', JSON_ARRAY('Thai snacks','Souvenirs','Cosmetics','Thai medicine / balms','Fashion items','Gifts','Toys','Home products','Limited Thailand items'), 0, NULL, 40),
(@survey_campaign_id, 2, 'Shopping Behavior', 5, 'What are the main reasons you like this store?', 'multi', JSON_ARRAY('Cheap price','Many products','Fun shopping','Thai unique products','Good for gifts','Good location','Promotions','Social media/TikTok','Friendly staff'), 0, NULL, 50),
(@survey_campaign_id, 2, 'Shopping Behavior', 6, 'How long do you usually spend in the store?', 'single', JSON_ARRAY('Less than 10 mins','10-20 mins','20-40 mins','More than 40 mins'), 0, NULL, 60),

(@survey_campaign_id, 3, 'Store Experience', 7, 'What would make the store more fun and interesting?', 'multi', JSON_ARRAY('More photo spots','Interactive games','Lucky draw / Gashapon','Thai cultural activities','TikTok/Reels area','Bigger souvenir zone','Exclusive products','Live activities','Food & drinks','Faster checkout','Multi-language staff'), 0, NULL, 70),
(@survey_campaign_id, 3, 'Store Experience', 8, 'What would make your shopping experience more memorable?', 'multi', JSON_ARRAY('Giant mystery box wall','Thailand-themed photo rooms','Lucky capsule machines','Thai snack tasting zone','Interactive digital screens','Secret VIP room','Gamification missions','Personalized souvenir station','AI recommendation screen','Thailand street market theme'), 0, NULL, 80),
(@survey_campaign_id, 3, 'Store Experience', 9, 'Which international store impressed you the most?', 'single', JSON_ARRAY('Donki','Miniso','Pop Mart','Disney Store','Nike Store','Apple Store','Daiso','Other'), 1, 'What made it special?', 90),

(@survey_campaign_id, 4, 'Shipping & Tourist Convenience', 10, 'If you buy many items, would you be interested in delivery service?', 'single', JSON_ARRAY('Yes','No','Maybe'), 0, NULL, 100),
(@survey_campaign_id, 4, 'Shipping & Tourist Convenience', 11, 'What delivery services would you like us to offer?', 'multi', JSON_ARRAY('Hotel delivery','Airport delivery','International shipping','Same-day delivery','Buy now, receive later','Ship directly to home country'), 0, NULL, 110),
(@survey_campaign_id, 4, 'Shipping & Tourist Convenience', 12, 'If we deliver products to your hotel, how interested are you?', 'single', JSON_ARRAY('Very interested','Interested','Maybe','Not interested'), 0, NULL, 120),
(@survey_campaign_id, 4, 'Shipping & Tourist Convenience', 13, 'What problems do you face when shopping in Thailand?', 'multi', JSON_ARRAY('Carrying too many bags','Luggage space not enough','Hard to ship internationally','Heavy products','No delivery service','Language barrier','Payment issues','Tax refund process'), 0, NULL, 130),
(@survey_campaign_id, 4, 'Shipping & Tourist Convenience', 14, 'What shipping support would you like from the store?', 'multi', JSON_ARRAY('Packing service','Airport pickup','International courier','Customs/tax guidance','Tracking system','Multi-language support','Hotel coordination'), 0, NULL, 140),

(@survey_campaign_id, 5, 'Live Streaming & Social Commerce', 15, 'Have you watched live selling while traveling?', 'single', JSON_ARRAY('Often','Sometimes','Rarely','Never'), 0, NULL, 150),
(@survey_campaign_id, 5, 'Live Streaming & Social Commerce', 16, 'Which platform do you use most for Live Shopping?', 'single', JSON_ARRAY('TikTok Live','Facebook Live','Xiaohongshu Live','Instagram Live','YouTube Live','Shopee Live','LazLive'), 0, NULL, 160),
(@survey_campaign_id, 5, 'Live Streaming & Social Commerce', 17, 'If we host live streams from inside the store, are you interested?', 'single', JSON_ARRAY('Very interested','Interested','Maybe','Not interested'), 0, NULL, 170),
(@survey_campaign_id, 5, 'Live Streaming & Social Commerce', 18, 'What live content would you like to watch?', 'multi', JSON_ARRAY('Thailand souvenirs','Thai snacks tasting','Product promotions','Lucky draw live','Store tour','Hidden products','New arrivals','Thailand culture experience','Behind the scenes','Influencer shopping'), 0, NULL, 180),
(@survey_campaign_id, 5, 'Live Streaming & Social Commerce', 19, 'If we offer live shopping with international shipping, are you interested?', 'single', JSON_ARRAY('Very interested','Interested','Maybe','Not interested'), 0, NULL, 190),

(@survey_campaign_id, 6, 'Social Media & Viral', 20, 'What would make you want to take photos or post this store on social media?', 'multi', JSON_ARRAY('Beautiful design','Funny activities','Unique Thailand experience','Free gifts','Photo spots','Challenges/games','Exclusive items','Cool packaging'), 0, NULL, 200),
(@survey_campaign_id, 6, 'Social Media & Viral', 21, 'Which social media do you use most when traveling?', 'single', JSON_ARRAY('TikTok','Instagram','Xiaohongshu','Facebook','YouTube','Lemon8'), 0, NULL, 210),

(@survey_campaign_id, 7, 'Improvement & Ideas', 22, 'What do you think Thai souvenir stores are still missing?', 'text', NULL, 0, NULL, 220),
(@survey_campaign_id, 7, 'Improvement & Ideas', 23, 'If you could design your dream shopping experience in Thailand, what would you add?', 'text', NULL, 0, NULL, 230),

(@survey_campaign_id, 8, 'Tourist Member Experience', 24, 'If 100 Baht Shop had a free Tourist Member program, would you join?', 'single', JSON_ARRAY('Yes, definitely','Maybe','No'), 0, NULL, 240),
(@survey_campaign_id, 8, 'Tourist Member Experience', 25, 'What benefits would make you want to become a member?', 'multi', JSON_ARRAY('Instant discount','Free gift','Lucky draw','Member lounge','Exclusive photo area','Birthday / travel month coupon','Hotel delivery support','International shipping support','Early access to new products','Member-only promotions','Live shopping deals'), 0, NULL, 250),
(@survey_campaign_id, 8, 'Tourist Member Experience', 26, 'How would you prefer to receive member benefits and promotions?', 'multi', JSON_ARRAY('Email','LINE','WhatsApp','WeChat','SMS','TikTok / Social inbox','I do not want messages'), 0, NULL, 260),
(@survey_campaign_id, 8, 'Tourist Member Experience', 27, 'After returning home, would you like to buy products from us online or via live shopping?', 'single', JSON_ARRAY('Very interested','Interested','Maybe','Not interested'), 0, NULL, 270);

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('survey_google_sheet_enabled', '0'),
('survey_google_sheet_webhook_url', ''),
('survey_google_sheet_secret', ''),
('survey_google_sheet_last_error', '')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;
