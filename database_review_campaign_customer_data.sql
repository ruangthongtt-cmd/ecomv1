-- Google Review Campaign: Customer Data & Notifications
-- Run after database_review_campaign.sql.

ALTER TABLE `review_campaigns`
    ADD COLUMN IF NOT EXISTS `data_capture_mode` ENUM('anonymous','optional_contact','both') NOT NULL DEFAULT 'both' AFTER `claim_code_ttl_hours`,
    ADD COLUMN IF NOT EXISTS `customer_questions_enabled` TINYINT(1) NOT NULL DEFAULT 1 AFTER `data_capture_mode`,
    ADD COLUMN IF NOT EXISTS `notify_on_claim` TINYINT(1) NOT NULL DEFAULT 1 AFTER `customer_questions_enabled`,
    ADD COLUMN IF NOT EXISTS `notify_telegram_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `notify_on_claim`;

ALTER TABLE `review_campaign_sessions`
    ADD COLUMN IF NOT EXISTS `customer_country` VARCHAR(80) NULL DEFAULT NULL AFTER `country_code`,
    ADD COLUMN IF NOT EXISTS `customer_country_code` VARCHAR(5) NULL DEFAULT NULL AFTER `customer_country`,
    ADD COLUMN IF NOT EXISTS `thailand_visit_count` VARCHAR(40) NULL DEFAULT NULL AFTER `customer_country_code`,
    ADD COLUMN IF NOT EXISTS `shop_visit_count` VARCHAR(40) NULL DEFAULT NULL AFTER `thailand_visit_count`,
    ADD COLUMN IF NOT EXISTS `shopping_for` VARCHAR(80) NULL DEFAULT NULL AFTER `shop_visit_count`,
    ADD COLUMN IF NOT EXISTS `discovery_source` VARCHAR(80) NULL DEFAULT NULL AFTER `shopping_for`,
    ADD COLUMN IF NOT EXISTS `customer_name` VARCHAR(160) NULL DEFAULT NULL AFTER `discovery_source`,
    ADD COLUMN IF NOT EXISTS `customer_contact` VARCHAR(160) NULL DEFAULT NULL AFTER `customer_name`,
    ADD COLUMN IF NOT EXISTS `customer_email` VARCHAR(160) NULL DEFAULT NULL AFTER `customer_contact`,
    ADD COLUMN IF NOT EXISTS `customer_answers_json` TEXT NULL DEFAULT NULL AFTER `customer_email`,
    ADD COLUMN IF NOT EXISTS `customer_answers_at` DATETIME NULL DEFAULT NULL AFTER `customer_answers_json`,
    ADD COLUMN IF NOT EXISTS `notification_sent_at` DATETIME NULL DEFAULT NULL AFTER `customer_answers_at`,
    ADD COLUMN IF NOT EXISTS `notification_channels_json` TEXT NULL DEFAULT NULL AFTER `notification_sent_at`,
    ADD KEY IF NOT EXISTS `idx_customer_country` (`customer_country_code`),
    ADD KEY IF NOT EXISTS `idx_discovery_source` (`discovery_source`);

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
    ('notify_telegram_enabled', '0'),
    ('notify_telegram_bot_token', ''),
    ('notify_telegram_chat_id', ''),
    ('notify_on_review_claim', '1')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;
