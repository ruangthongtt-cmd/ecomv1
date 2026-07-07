-- Philippines Campaign — TikTok video URL support for homepage featured videos
-- Safe to re-run (IF NOT EXISTS).

ALTER TABLE `philippines_videos`
    ADD COLUMN IF NOT EXISTS `tiktok_url` VARCHAR(500) NULL DEFAULT NULL COMMENT 'Full TikTok video URL for embed/link' AFTER `thumb_url`,
    ADD COLUMN IF NOT EXISTS `is_featured` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = show on campaign homepage' AFTER `sort_order`;
