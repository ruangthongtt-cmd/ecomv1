<?php
/**
 * cron/tick.php — Scheduler entrypoint.
 *
 * Designed to be hit ONCE every ~5 minutes by a single OS cron line
 * (in DirectAdmin, cPanel, cron-job.org, etc). On each invocation we:
 *   1. Auth via ?key=<cron_hub_tick_secret>  (or --key on CLI)
 *   2. Read enabled jobs from `cron_jobs`
 *   3. Run anything that's due (last_run_at + schedule_minutes <= now)
 *   4. Update settings.cron_hub_last_tick_at
 *
 * Each job is launched through cron_run_job() which acquires a row-level
 * lock — so an external cron firing twice or a manual "Run now" overlapping
 * with the tick will never double-execute the same job.
 *
 * Suggested DA cron line:
 *   *\/5 * * * * curl -s "https://example.com/cron/tick.php?key=XXXXXX" >/dev/null 2>&1
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cron_registry.php';

if (PHP_SAPI === 'cli') {
    @set_time_limit(0);
}

// --- Auth -----------------------------------------------------------------
$providedKey = '';
if (PHP_SAPI === 'cli') {
    foreach ($argv ?? [] as $arg) {
        if (strpos($arg, '--key=') === 0) {
            $providedKey = substr($arg, 6);
            break;
        }
    }
} else {
    $providedKey = (string) ($_GET['key'] ?? $_SERVER['HTTP_X_CRON_KEY'] ?? '');
}

$expectedKey = (string) setting('cron_hub_tick_secret', '');
if ($expectedKey === '' || !hash_equals($expectedKey, $providedKey)) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "[cron-tick] auth failed — set --key= or settings.cron_hub_tick_secret\n");
        exit(1);
    }
    http_response_code(403);
    echo "Forbidden";
    exit;
}

if ((string) setting('cron_hub_enabled', '1') !== '1') {
    bumpLastTick();
    echo "Hub paused\n";
    exit(0);
}

// --- Resolve due jobs and run them in order -------------------------------
try {
    $due = cron_due_jobs($pdo);
} catch (Throwable $e) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "[cron-tick] FATAL: " . $e->getMessage() . "\n");
    } else {
        http_response_code(500);
        echo "Schema not ready — run database_cron_dashboard.sql first";
    }
    exit(1);
}

$startedAll = microtime(true);
$results = [];
foreach ($due as $key) {
    $r = cron_run_job($pdo, $key, 'tick');
    $results[$key] = $r;
}
$tookSec = number_format(microtime(true) - $startedAll, 2);

bumpLastTick();

// --- Output (CLI prints, HTTP returns plain text) -------------------------
$summary = "tick · " . count($due) . " job(s) due · " . $tookSec . "s\n";
foreach ($results as $k => $r) {
    $summary .= sprintf("  %-32s %s (%dms)\n", $k, $r['status'], (int) $r['duration_ms']);
}
if (PHP_SAPI === 'cli') {
    fwrite(STDOUT, $summary);
} else {
    header('Content-Type: text/plain; charset=utf-8');
    echo $summary;
}
exit(0);

/**
 * Persist the last tick timestamp so the admin can see the heartbeat.
 */
function bumpLastTick(): void
{
    global $pdo;
    try {
        $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('cron_hub_last_tick_at', ?)
                       ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([date('Y-m-d H:i:s')]);
    } catch (Throwable $e) {
        // ignore
    }
}
