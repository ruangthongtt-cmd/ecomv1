<?php
/**
 * cron/_bootstrap.php — shared init for every cron script.
 *
 * Goals:
 *   1. Make scripts safe to run from BOTH `php cli` AND HTTP self-call
 *      (define STDOUT/STDERR shims for web context, set time limit).
 *   2. Enforce a shared secret on HTTP requests so attackers can not
 *      trigger crons by hitting /cron/sync_products.php from the outside.
 *   3. Provide a single place to centralize bootstrapping.
 *
 * Usage at the top of every cron/<script>.php:
 *   <?php
 *   require_once __DIR__ . '/_bootstrap.php';
 *   ...
 */

declare(strict_types=1);

if (!defined('STDOUT')) {
    define('STDOUT', fopen('php://output', 'w'));
}
if (!defined('STDERR')) {
    define('STDERR', fopen('php://output', 'w'));
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (PHP_SAPI !== 'cli') {
    $providedKey = (string) ($_GET['key'] ?? $_SERVER['HTTP_X_CRON_KEY'] ?? '');
    $expected = (string) setting('cron_hub_tick_secret', '');
    if ($expected === '' || !hash_equals($expected, $providedKey)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Forbidden — cron scripts require ?key=<cron_hub_tick_secret>.\n";
        exit;
    }
    @set_time_limit(290);
    @ignore_user_abort(true);
    header('Content-Type: text/plain; charset=utf-8');
}
