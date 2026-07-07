-- =============================================================
-- ERP Sales API Sync (Phase 3 — replaces Excel upload pipeline)
-- Safe to run multiple times (IF NOT EXISTS clauses).
-- =============================================================

-- Extend sales_data so we can track which rows came from ERP and
-- map them back when needed.
ALTER TABLE `sales_data`
    ADD COLUMN IF NOT EXISTS `erp_bill_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Source bill PK in ChangSiam ERP',
    ADD COLUMN IF NOT EXISTS `erp_branch_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Source branch id in ERP',
    ADD COLUMN IF NOT EXISTS `synced_from_erp` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `last_synced_at` DATETIME NULL DEFAULT NULL;

-- New indexes for sync filtering / debug. The KEY IF NOT EXISTS
-- syntax requires MySQL 8 / MariaDB 10.5+; if your stack is older,
-- drop them manually and re-run with the indexes added by hand.
ALTER TABLE `sales_data`
    ADD KEY IF NOT EXISTS `idx_synced` (`synced_from_erp`, `sale_date`),
    ADD KEY IF NOT EXISTS `idx_erp_bill` (`erp_bill_id`);

-- Extend upload_logs.file_type so ERP sync rows are distinguishable
-- from manual Excel uploads in the same audit timeline.
ALTER TABLE `upload_logs`
    MODIFY COLUMN `file_type` ENUM('sales','campaign','products','erp_sales_sync') NOT NULL;

-- =============================================================
-- Settings — toggle and tuning knobs for the sales sync
-- =============================================================
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
    ('erp_sales_sync_enabled', '0'),
    ('erp_sales_sync_lookback_hours', '48'),
    ('erp_sales_sync_page_size', '500'),
    ('erp_sales_sync_max_pages', '40'),
    ('erp_sales_sync_last_run_at', '')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;
