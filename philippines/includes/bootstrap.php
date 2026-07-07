<?php
/**
 * Philippines campaign bootstrap — must run before any HTML output.
 * Loads functions.php (triggers session_start), then helpers.
 * Falls back to mock data if the DB tables don't exist yet.
 */
if (!function_exists('storefront_logo_url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}
require_once __DIR__ . '/../../includes/philippines_helpers.php';
require_once __DIR__ . '/helpers.php';

if (ph_tables_exist()) {
    $phCreators          = ph_load_creators();
    $phStats             = ph_load_stats();
    $phPassportLocations = ph_load_passport_locations();
    $phHomeVideos        = ph_load_home_videos(8);
} else {
    require_once __DIR__ . '/../data/mock_creators.php';
    $phHomeVideos        = ph_home_videos_from_creators($phCreators, 8);
}
