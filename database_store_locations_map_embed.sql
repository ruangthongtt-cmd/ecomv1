-- Add optional Google Maps embed (iframe src) — no JavaScript API key needed on branch page
-- Run once on existing databases that already have store_locations.

ALTER TABLE `store_locations`
ADD COLUMN `map_embed_src` TEXT NULL DEFAULT NULL COMMENT 'Google Maps embed iframe src (Share → Embed a map)' AFTER `longitude`;
