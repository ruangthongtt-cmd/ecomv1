<?php
/**
 * cron/sync_products.php
 *
 * Cron entry point for syncing ChangSiam ERP products into our products table.
 * Skip silently when ERP integration is disabled in settings so the cron line
 * is safe to schedule even before the admin enables it.
 *
 * Schedule example (hourly):
 *   0 * * * *  /usr/bin/php /var/www/100bahtshop/cron/sync_products.php
 *
 * Local manual run:
 *   c:\xampp\php\php.exe cron/sync_products.php
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/erp_sync.php';

@set_time_limit(0);
ini_set('memory_limit', '512M');

$enabled = (string) setting('erp_sync_enabled', '0') === '1';
if (!$enabled) {
    echo "[skip] ERP sync disabled (settings.erp_sync_enabled = 0)\n";
    exit(0);
}

try {
    $sync = new ErpSync($pdo);
    $started = microtime(true);
    $result = $sync->syncProducts('cron');
    $elapsed = round(microtime(true) - $started, 2);
    printf(
        "[%s] products: ok=%s fetched=%d inserted=%d updated=%d skipped=%d failed=%d (%.2fs)\n",
        date('Y-m-d H:i:s'),
        $result['ok'] ? '1' : '0',
        $result['fetched'],
        $result['inserted'],
        $result['updated'],
        $result['skipped'],
        $result['failed'],
        $elapsed
    );
    if (!$result['ok']) {
        fwrite(STDERR, $result['message'] . "\n");
        exit(2);
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[fatal] ' . $e->getMessage() . "\n");
    exit(1);
}
