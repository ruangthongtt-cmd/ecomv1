-- =============================================================
-- Cron Dashboard — admin-controlled scheduler
-- One row per cron job key (defined in includes/cron_registry.php).
-- =============================================================

CREATE TABLE IF NOT EXISTS `cron_jobs` (
    `job_key` VARCHAR(64) NOT NULL PRIMARY KEY,
    `enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `schedule_minutes` INT NOT NULL DEFAULT 60,
    `last_run_at` DATETIME NULL,
    `last_status` VARCHAR(32) NULL,
    `last_message` TEXT NULL,
    `last_duration_ms` INT NULL DEFAULT 0,
    `last_triggered_by` VARCHAR(64) NULL,
    `is_running` TINYINT(1) NOT NULL DEFAULT 0,
    `lock_acquired_at` DATETIME NULL,
    `run_count_total` INT NOT NULL DEFAULT 0,
    `run_count_success` INT NOT NULL DEFAULT 0,
    `run_count_error` INT NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_enabled` (`enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Full per-run log (rotates by created_at, keep ~30 days).
CREATE TABLE IF NOT EXISTS `cron_job_log` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `job_key` VARCHAR(64) NOT NULL,
    `status` ENUM('success','error','skipped','running') NOT NULL,
    `triggered_by` VARCHAR(64) NULL,
    `duration_ms` INT NOT NULL DEFAULT 0,
    `message` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_cron_log_job` (`job_key`, `created_at`),
    KEY `idx_cron_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings — global cron hub config.
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
    ('cron_hub_enabled', '1'),
    ('cron_hub_php_path', '/usr/local/bin/php'),
    ('cron_hub_tick_secret', SUBSTRING(MD5(RAND()) FROM 1 FOR 16)),
    ('cron_hub_lock_timeout_minutes', '30'),
    ('cron_hub_last_tick_at', '')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;
