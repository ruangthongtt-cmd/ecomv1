<?php
/**
 * cron/prune_analytics.php
 *
 * Deletes analytics_events rows older than `analytics_retention_days`
 * (default 180) to keep the table lean. Runs daily.
 *
 *   0 4 * * * php /path/to/cron/prune_analytics.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if (!analytics_table_exists()) {
    fwrite(STDOUT, "[prune-analytics] table missing — nothing to do.\n");
    exit(0);
}

$days = max(7, (int) setting('analytics_retention_days', '180'));

try {
    $st = $pdo->prepare('DELETE FROM analytics_events WHERE created_at < (NOW() - INTERVAL ? DAY)');
    $st->execute([$days]);
    $deleted = $st->rowCount();
    fwrite(STDOUT, "[prune-analytics] retention={$days}d, deleted={$deleted} rows.\n");
} catch (Throwable $e) {
    fwrite(STDERR, "[prune-analytics] error: " . $e->getMessage() . "\n");
    exit(1);
}

exit(0);
