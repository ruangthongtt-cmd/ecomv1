<?php
/**
 * cron/daily_branch_alert.php
 *
 * Sends a one-shot digest each morning summarizing yesterday's branch
 * performance. Goes to every active subscriber in
 * `marketing_alert_subscribers` whose `alert_types` includes
 * "daily_branch". Subscribers with a `branch_filter` only receive the
 * row for their own branch.
 *
 *   0 8 * * * php /path/to/cron/daily_branch_alert.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/notify.php';
require_once __DIR__ . '/../includes/erp_widgets.php';

if ((string) setting('marketing_daily_alert_enabled', '0') !== '1') {
    fwrite(STDOUT, "[daily-alert] disabled.\n");
    exit(0);
}
if (!erp_widgets_enabled()) {
    fwrite(STDOUT, "[daily-alert] ERP disabled — skip.\n");
    exit(0);
}

$yesterday = date('Y-m-d', strtotime('-1 day'));
$prevWeek = date('Y-m-d', strtotime('-8 day'));
$rows = erp_sales_by_branch($yesterday, $yesterday);
$prevRows = erp_sales_by_branch($prevWeek, $prevWeek);

// Clean noise (demo/sticker rows).
$rows = array_values(array_filter($rows, static function ($r) {
    $sc = strtoupper(trim((string) ($r['shortcode'] ?? '')));
    return $sc !== '' && $sc !== 'STICKER PR' && (float) ($r['revenue'] ?? 0) > 0;
}));
usort($rows, static fn ($a, $b) => ($b['revenue'] ?? 0) <=> ($a['revenue'] ?? 0));

if (!$rows) {
    fwrite(STDOUT, "[daily-alert] No sales rows for $yesterday.\n");
    exit(0);
}

// Lookup prev-week by shortcode.
$prevBySc = [];
foreach ($prevRows as $r) {
    $sc = strtoupper(trim((string) ($r['shortcode'] ?? '')));
    if ($sc !== '') $prevBySc[$sc] = $r;
}

$totalRev = 0; $totalOrders = 0;
foreach ($rows as $r) { $totalRev += (float) $r['revenue']; $totalOrders += (int) $r['orders']; }
$avgRev = count($rows) > 0 ? $totalRev / count($rows) : 0;
$belowPct = (int) setting('marketing_daily_alert_below_avg_pct', '30');

$topRows = array_slice($rows, 0, 5);
$worstRows = array_values(array_filter($rows, static fn ($r) => $avgRev > 0 && ((float) $r['revenue'] < $avgRev * (1 - $belowPct / 100))));

// ── Build the global digest message ──────────────────────────────────────
$lines = [];
$lines[] = '📊 รายงานยอดขายประจำวัน · ' . $yesterday;
$lines[] = 'รวม: ฿' . number_format($totalRev, 0) . ' จาก ' . count($rows) . ' สาขา · ' . number_format($totalOrders) . ' บิล';
$lines[] = 'เฉลี่ย/สาขา: ฿' . number_format($avgRev, 0);
$lines[] = '';
$lines[] = '🏆 TOP 5';
foreach ($topRows as $idx => $r) {
    $sc = strtoupper(trim((string) ($r['shortcode'] ?? '')));
    $name = trim((string) ($r['name'] ?? $sc));
    $rev = (float) $r['revenue'];
    $orders = (int) $r['orders'];
    $prev = (float) ($prevBySc[$sc]['revenue'] ?? 0);
    $delta = $prev > 0 ? (($rev / $prev) - 1) * 100 : null;
    $deltaStr = $delta === null ? '' : ' · ' . ($delta >= 0 ? '+' : '') . number_format($delta, 0) . '% WoW';
    $lines[] = ($idx + 1) . '. ' . $name . ' · ฿' . number_format($rev, 0) . ' · ' . $orders . ' บิล' . $deltaStr;
}

if (!empty($worstRows)) {
    $lines[] = '';
    $lines[] = '⚠️ ต่ำกว่าค่าเฉลี่ย ' . $belowPct . '%+';
    foreach ($worstRows as $r) {
        $name = trim((string) ($r['name'] ?? ($r['shortcode'] ?? '')));
        $lines[] = '· ' . $name . ' · ฿' . number_format((float) $r['revenue'], 0)
            . ' (avg ฿' . number_format($avgRev, 0) . ')';
    }
}

$digest = implode("\n", $lines);
fwrite(STDOUT, "[daily-alert] digest:\n$digest\n\n");

// ── Send to each subscriber ──────────────────────────────────────────────
$subs = $pdo->query("SELECT * FROM marketing_alert_subscribers
    WHERE is_active = 1 AND FIND_IN_SET('daily_branch', alert_types) > 0")->fetchAll(PDO::FETCH_ASSOC);

$sent = 0; $failed = 0;
foreach ($subs as $s) {
    $msg = $digest;
    // If subscriber filters to a single branch, send a branch-only mini digest.
    $bf = strtoupper(trim((string) $s['branch_filter']));
    if ($bf !== '') {
        $own = null;
        foreach ($rows as $r) {
            if (strtoupper(trim((string) ($r['shortcode'] ?? ''))) === $bf) { $own = $r; break; }
        }
        if (!$own) { continue; }
        $rev = (float) $own['revenue'];
        $orders = (int) $own['orders'];
        $prev = (float) ($prevBySc[$bf]['revenue'] ?? 0);
        $delta = $prev > 0 ? (($rev / $prev) - 1) * 100 : null;
        $deltaStr = $delta === null ? '' : ($delta >= 0 ? ' (+' : ' (') . number_format($delta, 0) . '% WoW)';
        $msg = "📍 สาขา {$bf} · {$yesterday}\n"
            . "ยอด: ฿" . number_format($rev, 0) . $deltaStr . "\n"
            . "บิล: " . number_format($orders) . "\n"
            . "เฉลี่ยบิลละ ฿" . number_format($orders > 0 ? $rev / $orders : 0, 0) . "\n\n"
            . "(ยอดรวมทั้งแบรนด์: ฿" . number_format($totalRev, 0) . " · เฉลี่ย/สาขา ฿" . number_format($avgRev, 0) . ")";
    }

    $res = ['success' => false, 'message' => 'no transport'];
    try {
        if ($s['channel'] === 'line') $res = sendLineMessage($msg, null, $s['address']);
        elseif ($s['channel'] === 'telegram') $res = sendTelegramMessage($msg, null, $s['address']);
        elseif ($s['channel'] === 'email') $res = sendEmailNotify('📊 Daily branch digest · ' . $yesterday, nl2br(htmlspecialchars($msg)), $s['address']);
    } catch (Throwable $e) {
        $res = ['success' => false, 'message' => $e->getMessage()];
    }
    if (!empty($res['success'])) { $sent++; } else { $failed++; fwrite(STDERR, "[daily-alert] subscriber #{$s['id']} failed: {$res['message']}\n"); }
}

fwrite(STDOUT, "[daily-alert] sent=$sent failed=$failed total_subscribers=" . count($subs) . "\n");
exit(0);
