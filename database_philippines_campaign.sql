-- Philippines Ambassador Program — Phase 2 Database
-- Run after the main project database has been imported.

CREATE TABLE IF NOT EXISTS `philippines_campaigns` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`            VARCHAR(120) NOT NULL DEFAULT 'philippines-ambassador',
  `is_active`       TINYINT(1) NOT NULL DEFAULT 1,
  `starts_at`       DATETIME NULL DEFAULT NULL,
  `ends_at`         DATETIME NULL DEFAULT NULL,
  -- Community stats displayed on landing page
  `stat_creators`   VARCHAR(20) NOT NULL DEFAULT '157',
  `stat_videos`     VARCHAR(20) NOT NULL DEFAULT '1,294',
  `stat_views`      VARCHAR(20) NOT NULL DEFAULT '12.8M',
  `stat_likes`      VARCHAR(20) NOT NULL DEFAULT '1.4M',
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ph_campaign_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `philippines_passport_locations` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120) NOT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ph_passport_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `philippines_creators` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `handle`      VARCHAR(100) NOT NULL,
  `name`        VARCHAR(255) NOT NULL,
  `city`        VARCHAR(100) NOT NULL DEFAULT '',
  `avatar`      TEXT NULL DEFAULT NULL,
  `bio`         TEXT NULL DEFAULT NULL,
  `rank`        INT UNSIGNED NOT NULL DEFAULT 99,
  `badge`       ENUM('','bronze','silver','gold') NOT NULL DEFAULT '',
  `views`       INT UNSIGNED NOT NULL DEFAULT 0,
  `likes`       INT UNSIGNED NOT NULL DEFAULT 0,
  `shares`      INT UNSIGNED NOT NULL DEFAULT 0,
  `video_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_views` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_likes` INT UNSIGNED NOT NULL DEFAULT 0,
  `hof_views`   INT UNSIGNED NOT NULL DEFAULT 0,
  `followers`   INT UNSIGNED NOT NULL DEFAULT 0,
  `is_hof`      TINYINT(1) NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ph_creator_handle` (`handle`),
  KEY `idx_ph_creator_rank` (`rank`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `philippines_videos` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `creator_id` INT UNSIGNED NOT NULL,
  `title`      VARCHAR(255) NOT NULL,
  `thumb_url`  TEXT NULL DEFAULT NULL,
  `tiktok_url` VARCHAR(500) NULL DEFAULT NULL COMMENT 'Full TikTok video URL for embed/link',
  `views`      INT UNSIGNED NOT NULL DEFAULT 0,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = show on campaign homepage',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ph_videos_creator` (`creator_id`, `sort_order`),
  CONSTRAINT `fk_ph_videos_creator` FOREIGN KEY (`creator_id`) REFERENCES `philippines_creators` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `philippines_passport_stamps` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `creator_id`  INT UNSIGNED NOT NULL,
  `location_id` INT UNSIGNED NOT NULL,
  `stamped_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ph_stamp` (`creator_id`, `location_id`),
  CONSTRAINT `fk_ph_stamp_creator`  FOREIGN KEY (`creator_id`)  REFERENCES `philippines_creators` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ph_stamp_location` FOREIGN KEY (`location_id`) REFERENCES `philippines_passport_locations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `philippines_applications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `handle`     VARCHAR(100) NOT NULL,
  `name`       VARCHAR(255) NOT NULL,
  `city`       VARCHAR(100) NOT NULL DEFAULT '',
  `phone`      VARCHAR(30) NULL DEFAULT NULL,
  `email`      VARCHAR(255) NULL DEFAULT NULL,
  `source`     VARCHAR(100) NULL DEFAULT NULL,
  `message`    TEXT NULL DEFAULT NULL,
  `status`     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` TEXT NULL DEFAULT NULL,
  `reviewed_by` INT NULL DEFAULT NULL,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  `ip_hash`    VARCHAR(64) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ph_app_status` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Seed Data ────────────────────────────────────────────────────────────────

INSERT IGNORE INTO `philippines_campaigns` (`slug`, `is_active`, `stat_creators`, `stat_videos`, `stat_views`, `stat_likes`)
VALUES ('philippines-ambassador', 1, '157', '1,294', '12.8M', '1.4M');

INSERT IGNORE INTO `philippines_passport_locations` (`name`, `sort_order`) VALUES
('Pratunam',   1), ('Chatuchak', 2), ('Central W.', 3), ('Pattaya',    4),
('Chiang Mai', 5), ('Krabi',     6), ('Phuket',     7), ('Ayutthaya',  8);

INSERT IGNORE INTO `philippines_creators`
  (`handle`, `name`, `city`, `avatar`, `bio`, `rank`, `badge`, `views`, `likes`, `shares`, `video_count`, `total_views`, `total_likes`, `hof_views`, `followers`, `is_hof`) VALUES
('mariasantos_',    'Maria Santos',      'Manila',   'https://lh3.googleusercontent.com/aida-public/AB6AXuCSi0HAKgR8lQFj7QsltZ6c-CPFXtd34ZBcoxxrO1d8QDv-2mbYJhnq2RkDxvuOAmEBFclgH_JPKfsu4K_Q1GUHGRizw4xq1IjXk-hJlT-7GxINZ7Tjo0c9LzgsdhwgZg10e3PCGwhdu_kPu0HG63zmYtnw2sxDC1te4BewIaiuFAYrvRfP6ZI7VCI4W2beF_wItkO5TvEStgk0JCZ9V3Rck-3wpqI5U1qs0A510U_YBTyen4jD5VncFX04X1nlUPtkt05m-7yx9jc', "I love shopping and exploring Thailand! Let''s discover amazing finds at 100 Baht Shop together! ❤️🇹🇭", 1, 'gold',   125000, 3200, 95, 18, 540000, 60000, 2100000, 48500, 1),
('cebutravels',     'Cebuana Wanderer',  'Cebu',     'https://lh3.googleusercontent.com/aida-public/AB6AXuC8zkyUMesLlQnNMhFBmg9xKbN1mOZe7DpiNKsJCy0h3cdMIdqvULUAnlLPKwkQPfCaGt8S6KPrrFhrdUhDqtIHZgSRsyijjWe1NzpL8_Yv0UTdGNKF8YNvO2SvFL75ESvTv7oYamnhD_iWVRaQxoFIYd57qIl0eyo87994y9oefbDiiW2FfPsxZHqR09s1XKcFINZCAj2_yhD_INMlfehc7jwq47E19i7KZeg-hkQVf0Ua6QB_psbNr749ZfEPV8nqJYAotxLQ880', 'Sharing the best of Thailand 100 Baht Shop from Cebu! Every peso goes a long way here 🛍️', 2, 'silver',  89000, 2100, 64, 14, 310000, 38000, 1800000, 32000, 1),
('davaogirl',       'Davao Dreamer',     'Davao',    'https://lh3.googleusercontent.com/aida-public/AB6AXuAxIddlTPPt2no4-MmtgxAp30HlYdKPbx7FLSKoFy3WnOAgZI5_6oGpp-EMQ9uuT6MVuGfAcfdp7lNlEToQyVGaQPa8qB4UDmGHDP8i15RDjNX5rf8u3gYTXgRMGNjknHW70dXhbi8sf8meJx1VcnXtqmVQaw75b69Vn-xElrhTNDFRvuoK0RvjElnMVob5MSDx0kF_i7LiHfGCuExdwvSfaz7wJO9NoBnTCtQkefw_A2Ir2PLWtVu-m05Z60K7GYcXx5K37pjSg', 'From Davao to Bangkok — Thailand 100 is my happy place! Watch my hauls every week 🌺', 3, 'bronze',  77000, 1850, 52, 11, 225000, 27000, 1500000, 21000, 1),
('iloilowanderer',  'Iloilo Wanderer',   'Iloilo',   'https://lh3.googleusercontent.com/aida-public/AB6AXuB78h3pYI4UFzGSd4ACErNKlJwIteJqp9Tjl5u88mVgufnJlL6AkuFK12Ic2UBws23QQXidQvOW7KEHYD0BmZlx32p-5IN0RtPuzCZnBI2WgqCzS-SSGAQAyv03loJbeyPBxOlvfyA49AIFagdRCzr48SHvWCd7TaSVRkT70LO66JpcgnGCP-MAq1Fgd2E8yBYD-KOdv820DuG1HhVdamFYxhN6KL9h_E70FGuUe-g4MdBPLJ2_BLTTXARNwmUbaXivvzXucwE5_8g', 'Iloilo girl, Thailand obsessed! Sharing budget finds from Thailand 100 Baht Shop 🛒',    4, '',        62000, 1400, 40,  9, 182000, 19500,  982000, 15000, 0),
('baguio.diaries',  'Baguio Diaries',    'Baguio',   'https://lh3.googleusercontent.com/aida-public/AB6AXuBijOJITzuxZS8kDWzwmR-UgPOmw5EuF5AfAH3S4t9RBS_njPjLKX9P6YTQ06R-G8iTUUgZM5voaS2KeizNEljFJL2zwrh8Ax43dgJmytOdv5kON1OzDlMVVeQ3MaY8MMNIyt1bTn9gplbgd1UeNgBDOB4UhTYQb0SkcagNzVoP9BwZoSo65gIXnFBu_KadAkYiXUMcitVsrK5270ePOjwnwCayF6v8DKGJUru8nfTFogIc-5q_n_54MS8Q2ab224Z-1MbYyCDI0e4', 'Cool breezes, warm hearts. Bringing Baguio vibes to Thailand 100 shopping! 🌸🛍️',       5, '',        58000, 1200, 35,  8, 152000, 15000,  845000, 12000, 0),
('pampang.explorer','Pampanga Explorer', 'Pampanga', 'https://lh3.googleusercontent.com/aida-public/AB6AXuA9UAc0LHRjRpDBfentgOJYQcG8XQiXNvEWTmlqoVFa9_psNGw8J-91rGYUWzP3d6mkqnrqyJ05hNT_16HQ24lKR32c0Pkng_g_Q9YN9-sorRGwR8MAMgYhyTucDV4Se1hTFRXg5J_UKvG1rj9OrlU5wnahRqoYgofMUvvT6OkOhGJxi9nDm7OhzHijJpYMT6BGr9na1YkVmMjssEq1e8tsD8qnfxg525IY0p_6ykp8tvuoEmu_xR6eX0qEkSyJUP20cgXM5kHNUIE', 'Kapampangan foodie turned Thailand 100 shopping addict. Sharing it all here! 🍜',       6, '',        51000, 1050, 28,  7, 128000, 12000,  790000,  9500, 0),
('lagunatic',       'Laguna Tic',        'Laguna',   'https://lh3.googleusercontent.com/aida-public/AB6AXuAQT7_lXRP4xfBkmGcFeUPlf0JbgQPtLYa0fbWNcEho47q6bnBsrpNaX7aamBlbnRUEVd3OjaPGu0I2p5MWygiEx6t-sxT49Wbm3UeL5JE3DGTW2-BCBQa737kyOTIvuIBuUUpx3JddomVAtWrDriwzqN_v9fQuRrra_Ifr-yH_TIFgsKK8psOrLpI1A1OhIX7ishMEiDHVFk1SYoiFOZ4kTPwlEyU_0ROji7pGMnuFt1I8o5M-cjPXO5NXPxrtH6eeoCqxtZ3Pl5o', 'Simple life, big dreams. Thailand 100 is where I find joy every visit! 🌟',              7, '',        48000,  980, 22,  6, 105000,  9800,       0,  7200, 0),
('tagaytaytrip',    'Tagaytay Tripper',  'Tagaytay', 'https://lh3.googleusercontent.com/aida-public/AB6AXuBokvdxSTdI-qI-uadbTeIkL77lQJM0Zh_PDheu9ptW6plQiMWTdvPQoq9D4steq1COtV786Wb1JDeQOiNwnQUOWRCUMRkT70LO66JpcgnGCP-MAq1Fgd2E8yBYD-KOdv820DuG1HhVdamFYxhN6KL9h_E70FGuUe-g4MdBPLJ2_BLTTXARNwmUbaXivvzXucwE5_8g', 'Cold weather lover, warm shopping heart. Tagaytay to Thailand 100! 🌋',                  8, '',        45000,  870, 18,  5,  89000,  8200,       0,  6100, 0);

-- Videos for mariasantos_
INSERT IGNORE INTO `philippines_videos` (`creator_id`, `title`, `thumb_url`, `views`, `sort_order`) SELECT id, 'Bangkok Haul!',   'https://lh3.googleusercontent.com/aida-public/AB6AXuDfFhzombvbrfWDa1hEGjk0KMgTAsY39bwlCu32YhJAPJcXjKYxqFGyaXCYdIGoxkdeMjEwTNig1B2lbgoprXDhFzRnypN_ZemRnlSTB_L2MRK6_dTOOKWMsI4ffxOFxEjVT2nrnuZVlGxWW89V0LN5aKzlPeMJLcGEOKQHukLSR6cxF3eDmOMGWtSgW54TUt61EDcwxa2H2X11P62fRiS2i6SPG7cga2znvR2gO8Jj0UtwC9bys77paGWFu5DahRac9GyhpKT9sc', 125000, 1 FROM philippines_creators WHERE handle='mariasantos_';
INSERT IGNORE INTO `philippines_videos` (`creator_id`, `title`, `thumb_url`, `views`, `sort_order`) SELECT id, '100 Baht Finds',  'https://lh3.googleusercontent.com/aida-public/AB6AXuDnzIDwb01AO9MIpFRHGGOhVPnmgM0NF1pK-J36nCFwnimHnLgklKqrk7DkM2ys3dK20cT1VZjxC1xzp1dO0D5JxwJ8SYqo4e7A1Z7bOt18J1u2HBWEj1oHBp3CpYcBbXnYV8OgibCEFHJ8fcjG0vYK_nPBJp9w8vCfOa2WBw0N0t1R0-fF9cEVmXk4t9o7UXJV_E5jgzGRhVs03JI87g7Oq8I7Sl8MoPjxzDJUdx0p7_JDPFK6ZCNOy_RHn1C89Iw5BVzOhY',  98000, 2 FROM philippines_creators WHERE handle='mariasantos_';
INSERT IGNORE INTO `philippines_videos` (`creator_id`, `title`, `thumb_url`, `views`, `sort_order`) SELECT id, 'Souvenir Guide',  'https://lh3.googleusercontent.com/aida-public/AB6AXuAhKEH7lbQ34c35JM8WCmC0z7V5cGHFSvriME13F1T7L-rRHFNh4v1eqksFcjH8I0JDTsG8gUAYHJbhCdvEFe67qMfWOKaQ5tlOQgv_7JJJxV6zHCVKD1VTiHULTfWpb1tlTW6OqxAkK7z4RhvJQHjG1kRPG3Z2Ue81kSlfRhpHQfnDflFUFKqGBPAz3mP8oPBiUkyBrNq4S6TXwH5mFz4nHsJZ68xpajQ9sTnQE0RNPDLtqcx2PtfLK9zZxXUKIQ2XzjVkJF',  76000, 3 FROM philippines_creators WHERE handle='mariasantos_';
INSERT IGNORE INTO `philippines_videos` (`creator_id`, `title`, `thumb_url`, `views`, `sort_order`) SELECT id, 'Temple Tour',     'https://lh3.googleusercontent.com/aida-public/AB6AXuA6EI3fqEdzXrI4zBB1cEzcc6l43Mwt0EblMW6qncQ0I81JywywD-4kV0mRAtdiLIC7ZpujtCrgbsFklnAYSdJxY_j539Jwv41RMEXsRfcq8XGDOQ2m7b9Ayskp9jd3RkFYJVZ4SGsqoKjOhCj-3hwm_QWeGATylNCnUN1vP4jqX-UUdbd_6sOUY_uQau2aSKWRkbSBiesmRQm0Pq2cdHecwaQQEb4IqT4tup4YECNpgZVWmQDAlVi3ONSbMqEFS_z5aG0CjZPKSA', 112000, 4 FROM philippines_creators WHERE handle='mariasantos_';

-- Passport stamps for mariasantos_ (6 unlocked)
INSERT IGNORE INTO `philippines_passport_stamps` (`creator_id`, `location_id`) SELECT c.id, l.id FROM philippines_creators c, philippines_passport_locations l WHERE c.handle='mariasantos_' AND l.name IN ('Pratunam','Chatuchak','Central W.','Pattaya','Chiang Mai','Krabi');
-- cebutravels (4 unlocked)
INSERT IGNORE INTO `philippines_passport_stamps` (`creator_id`, `location_id`) SELECT c.id, l.id FROM philippines_creators c, philippines_passport_locations l WHERE c.handle='cebutravels' AND l.name IN ('Pratunam','Chatuchak','Central W.','Pattaya');
-- davaogirl (3 unlocked)
INSERT IGNORE INTO `philippines_passport_stamps` (`creator_id`, `location_id`) SELECT c.id, l.id FROM philippines_creators c, philippines_passport_locations l WHERE c.handle='davaogirl' AND l.name IN ('Pratunam','Chatuchak','Central W.');
-- iloilowanderer (2 unlocked)
INSERT IGNORE INTO `philippines_passport_stamps` (`creator_id`, `location_id`) SELECT c.id, l.id FROM philippines_creators c, philippines_passport_locations l WHERE c.handle='iloilowanderer' AND l.name IN ('Pratunam','Chatuchak');
-- baguio.diaries (1 unlocked)
INSERT IGNORE INTO `philippines_passport_stamps` (`creator_id`, `location_id`) SELECT c.id, l.id FROM philippines_creators c, philippines_passport_locations l WHERE c.handle='baguio.diaries' AND l.name IN ('Pratunam');
-- pampang.explorer (1 unlocked)
INSERT IGNORE INTO `philippines_passport_stamps` (`creator_id`, `location_id`) SELECT c.id, l.id FROM philippines_creators c, philippines_passport_locations l WHERE c.handle='pampang.explorer' AND l.name IN ('Pratunam');
