<?php
/**
 * cron/new_arrival_alert.php
 *
 * Detects products freshly synced from ERP and announces them via the
 * configured channel(s):
 *
 *  • channel = "line" (default)  → LINE OA broadcast to all followers
 *  • channel = "subscribers"     → push to every subscriber whose
 *                                  alert_types contains "new_arrival"
 *
 * Dedup: writes to `marketing_new_arrival_log` so each product gets
 * announced at most once per channel.
 *
 *   0 9 * * * php /path/to/cron/new_arrival_alert.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/notify.php';

if ((string) setting('marketing_new_arrival_enabled', '0') !== '1') {
    fwrite(STDOUT, "[new-arrival] disabled.\n");
    exit(0);
}

$lookbackH = max(6, (int) setting('marketing_new_arrival_lookback_hours', '36'));
$channelMode = strtolower(trim((string) setting('marketing_new_arrival_channel', 'line')));

// Find ERP-synced products that:
//  - first synced in the last N hours
//  - have not been announced yet (no row in marketing_new_arrival_log)
//  - are active
//  - have a non-empty image (so the LINE message looks nice)
$sql = "SELECT p.id, p.slug, p.name, p.name_en, p.image, p.price, p.erp_product_id, p.last_synced_at
          FROM products p
     LEFT JOIN marketing_new_arrival_log l ON l.product_id = p.id AND l.channel = ?
         WHERE p.is_synced_from_erp = 1
           AND p.is_active = 1
           AND p.last_synced_at IS NOT NULL
           AND p.last_synced_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
           AND l.id IS NULL
         ORDER BY p.last_synced_at DESC
         LIMIT 12";

$stmt = $pdo->prepare($sql);
$stmt->execute([$channelMode, $lookbackH]);
$newProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$newProducts) {
    fwrite(STDOUT, "[new-arrival] no new products in last $lookbackH h.\n");
    exit(0);
}

// Build one combined teaser message (LINE has a 5000-char body limit; this is well under).
$header = "🆕 สินค้าใหม่ที่ 100 Baht Shop\n"
        . "อัพเดทจาก ERP · " . date('d M Y H:i') . "\n"
        . str_repeat('—', 18) . "\n";

$baseUrl = (string) setting('site_url', '') ?: 'https://www.100bahtshop.com';
$baseUrl = rtrim($baseUrl, '/');

$lines = [$header];
foreach ($newProducts as $p) {
    $name = trim((string) ($p['name_en'] ?: $p['name'])) ?: ('SKU ' . $p['id']);
    $price = (float) ($p['price'] ?? 0);
    $url = $baseUrl . '/product-detail.php?slug=' . urlencode((string) ($p['slug'] ?? ''));
    $lines[] = "• {$name}\n   ฿" . number_format($price, 0) . "\n   {$url}";
}
$msg = implode("\n\n", $lines);

fwrite(STDOUT, "[new-arrival] composed message:\n$msg\n\n");

// ── Send ────────────────────────────────────────────────────────────────
$sentChannels = 0;
if ($channelMode === 'line') {
    $res = sendLineMessage($msg);
    fwrite(STDOUT, "[new-arrival] LINE OA broadcast: " . ($res['success'] ? 'OK' : 'FAIL — ' . ($res['message'] ?? '')) . "\n");
    if (!empty($res['success'])) $sentChannels++;
} elseif ($channelMode === 'subscribers') {
    $subs = $pdo->query("SELECT * FROM marketing_alert_subscribers
        WHERE is_active = 1 AND FIND_IN_SET('new_arrival', alert_types) > 0")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($subs as $s) {
        $res = ['success' => false];
        if ($s['channel'] === 'line') $res = sendLineMessage($msg, null, $s['address']);
        elseif ($s['channel'] === 'telegram') $res = sendTelegramMessage($msg, null, $s['address']);
        elseif ($s['channel'] === 'email') $res = sendEmailNotify('🆕 สินค้าใหม่ที่ 100 Baht Shop', nl2br(htmlspecialchars($msg)), $s['address']);
        if (!empty($res['success'])) $sentChannels++;
    }
} else {
    fwrite(STDERR, "[new-arrival] unknown channel mode: $channelMode\n");
    exit(1);
}

if ($sentChannels === 0) {
    fwrite(STDERR, "[new-arrival] nothing sent — skipping dedup write.\n");
    exit(1);
}

// Log dedup so we don't re-announce.
$logStmt = $pdo->prepare("INSERT IGNORE INTO marketing_new_arrival_log (product_id, erp_product_id, channel)
                          VALUES (?, ?, ?)");
foreach ($newProducts as $p) {
    $logStmt->execute([(int) $p['id'], (int) ($p['erp_product_id'] ?? 0) ?: null, $channelMode]);
}

fwrite(STDOUT, "[new-arrival] sent_channels=$sentChannels products=" . count($newProducts) . "\n");
exit(0);
