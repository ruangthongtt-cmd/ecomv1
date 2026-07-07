<?php
/**
 * cron/sync_branches.php
 *
 * Refreshes erp_branch_map from ChangSiam ERP. Lightweight (one HTTP call),
 * safe to run daily.
 *
 * Schedule example (daily 03:10):
 *   10 3 * * *  /usr/bin/php /var/www/100bahtshop/cron/sync_branches.php
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/erp_sync.php';

@set_time_limit(120);

if ((string) setting('erp_sync_enabled', '0') !== '1') {
    echo "[skip] ERP sync disabled\n";
    exit(0);
}

try {
    $sync = new ErpSync($pdo);
    $result = $sync->syncBranches('cron');
    printf(
        "[%s] branches: ok=%s fetched=%d inserted=%d updated=%d skipped=%d\n",
        date('Y-m-d H:i:s'),
        $result['ok'] ? '1' : '0',
        $result['fetched'],
        $result['inserted'],
        $result['updated'],
        $result['skipped']
    );
    if (!$result['ok']) {
        fwrite(STDERR, $result['message'] . "\n");
        exit(2);
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[fatal] ' . $e->getMessage() . "\n");
    exit(1);
}
