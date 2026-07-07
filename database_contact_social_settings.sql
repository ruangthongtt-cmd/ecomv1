-- Optional: run on existing DBs to add Follow-US style social settings (safe to re-run)
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('contact_line_oa_url', ''),
('contact_wechat', ''),
('contact_lemon8', ''),
('contact_rednote', '');
