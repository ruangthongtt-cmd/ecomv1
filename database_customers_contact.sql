-- Customer contact preferences for international order follow-up
-- Safe to re-run: PHP auto-migration in customers_ensure_contact_columns() also applies this.

-- ALTER TABLE `customers`
--     ADD COLUMN `preferred_contact` VARCHAR(20) NULL DEFAULT 'email'
--         COMMENT 'email|whatsapp|line' AFTER `phone`;
