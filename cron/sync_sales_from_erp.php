<?php
/**
 * cron/sync_sales_from_erp.php
 *
 * Pulls bills from ChangSiam ERP into `sales_data` so the analytics
 * dashboard (which still reads from sales_data) stays current.
 *
 *   *\/30 * * * * php /path/to/cron/sync_sales_from_erp.php
 *
 * Manual run from admin/erp-sales-sync.php is identical (calls the
 * same `ErpSalesSync::syncRecent()`).
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/erp_sales_sync.php';

if (PHP_SAPI === 'cli') {
    set_time_limit(0);
}

if ((string) setting('erp_sales_sync_enabled', '0') !== '1') {
    fwrite(STDOUT, "[erp-sales-sync] disabled via settings.\n");
    exit(0);
}
if ((string) setting('erp_sync_enabled', '0') !== '1') {
    fwrite(STDOUT, "[erp-sales-sync] global ERP sync disabled — refusing to run.\n");
    exit(0);
}

$lookback = (int) setting('erp_sales_sync_lookback_hours', '48');
$started = microtime(true);

try {
    $sync = new ErpSalesSync($pdo);
    $result = $sync->syncRecent($lookback, 'cron');
    $secs = number_format(microtime(true) - $started, 2);
    fwrite(STDOUT, sprintf(
        "[erp-sales-sync] done in %ss · inserted=%d · skipped=%d · pages=%d · batch=%s\n",
        $secs,
        (int) $result['inserted'],
        (int) $result['skipped'],
        (int) $result['pages'],
        (string) $result['batch_id']
    ));
    if (!empty($result['errors'])) {
        foreach ($result['errors'] as $err) {
            fwrite(STDERR, "[erp-sales-sync] err: $err\n");
        }
    }
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "[erp-sales-sync] FATAL: " . $e->getMessage() . "\n");
    exit(1);
}
