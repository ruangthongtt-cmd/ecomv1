<?php
/**
 * admin/erp-sales-sync.php — Manual control for the ERP Sales sync.
 *
 *  • "Sync recent now"  → ErpSalesSync::syncRecent(lookback hours)
 *  • "Backfill range"   → ErpSalesSync::backfill(from, to)
 *  • Status panel + scrollable upload_logs table (file_type='erp_sales_sync')
 *  • Inline toggle for `erp_sales_sync_enabled` + lookback hours
 */

$pageTitle = 'ERP Sales Sync';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/erp_sales_sync.php';

$tablesReady = true;
try { $pdo->query('SELECT synced_from_erp FROM sales_data LIMIT 1'); }
catch (Throwable $e) { $tablesReady = false; }

$flash = null; $flashType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tablesReady && !csrf_verify($_POST['csrf_token'] ?? '')) {
    $flash = 'Security check failed. Please refresh and try again.';
    $flashType = 'error';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $tablesReady) {
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'save_settings') {
        $enabled = isset($_POST['erp_sales_sync_enabled']) ? '1' : '0';
        $lookback = max(1, min(720, (int) ($_POST['erp_sales_sync_lookback_hours'] ?? 48)));
        $pageSize = max(50, min(1000, (int) ($_POST['erp_sales_sync_page_size'] ?? 500)));
        foreach ([
            'erp_sales_sync_enabled' => $enabled,
            'erp_sales_sync_lookback_hours' => (string) $lookback,
            'erp_sales_sync_page_size' => (string) $pageSize,
        ] as $k => $v) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([$k, $v]);
        }
        $flash = 'Settings saved.'; $flashType = 'success';
    } elseif ($action === 'sync_recent') {
        try {
            $hours = max(1, min(720, (int) ($_POST['lookback_hours'] ?? setting('erp_sales_sync_lookback_hours', '48'))));
            $sync = new ErpSalesSync($pdo);
            $r = $sync->syncRecent($hours, 'admin');
            $flash = "Sync done — inserted {$r['inserted']}, skipped {$r['skipped']}, pages {$r['pages']}.";
            $flashType = 'success';
        } catch (Throwable $e) {
            $flash = 'Sync failed: ' . $e->getMessage(); $flashType = 'error';
        }
    } elseif ($action === 'backfill') {
        try {
            $from = (string) ($_POST['from'] ?? '');
            $to = (string) ($_POST['to'] ?? '');
            $sync = new ErpSalesSync($pdo);
            $r = $sync->backfill($from, $to, 'admin');
            $flash = "Backfill {$from} → {$to} done — inserted {$r['inserted']}, skipped {$r['skipped']}, pages {$r['pages']}.";
            $flashType = 'success';
        } catch (Throwable $e) {
            $flash = 'Backfill failed: ' . $e->getMessage(); $flashType = 'error';
        }
    }
}

$enabled = (string) setting('erp_sales_sync_enabled', '0') === '1';
$lookbackH = (int) setting('erp_sales_sync_lookback_hours', '48');
$pageSize = (int) setting('erp_sales_sync_page_size', '500');
$lastRunAt = (string) setting('erp_sales_sync_last_run_at', '');
$apiConfigured = trim((string) setting('erp_api_base_url', '')) !== '';

$logs = [];
$kpis = ['total' => 0, 'synced' => 0, 'max_date' => null, 'min_date' => null];
if ($tablesReady) {
    try {
        $logs = $pdo->query("SELECT * FROM upload_logs WHERE file_type = 'erp_sales_sync' ORDER BY id DESC LIMIT 25")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $logs = [];
    }
    try {
        $r = $pdo->query("SELECT COUNT(*) AS total,
                                 SUM(synced_from_erp = 1) AS synced,
                                 MAX(sale_date) AS max_date,
                                 MIN(sale_date) AS min_date
                            FROM sales_data")->fetch(PDO::FETCH_ASSOC);
        if ($r) {
            $kpis['total'] = (int) $r['total'];
            $kpis['synced'] = (int) $r['synced'];
            $kpis['max_date'] = $r['max_date'];
            $kpis['min_date'] = $r['min_date'];
        }
    } catch (Throwable $e) { /* ignore */ }
}
?>

<?php if (!$tablesReady): ?>
<div class="max-w-3xl mx-auto bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800">
    <h2 class="font-bold text-lg flex items-center gap-2"><i class="fas fa-database"></i> Migration needed</h2>
    <p class="mt-2 text-sm">Run <code class="px-2 py-0.5 bg-amber-100 rounded font-mono">database_erp_sales_sync.sql</code> first to add the ERP sync columns to <code>sales_data</code>.</p>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; exit; ?>
<?php endif; ?>

<?php if ($flash): ?>
<div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold <?= $flashType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($flashType === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-blue-50 text-blue-800 border border-blue-200') ?>">
    <?= htmlspecialchars($flash) ?>
</div>
<?php endif; ?>

<!-- Status strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="text-[10px] uppercase font-bold tracking-wider text-gray-400">ERP integration</div>
        <div class="mt-1 flex items-center gap-2">
            <?php if ($apiConfigured): ?>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Configured</span>
            <?php else: ?>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-100 text-red-700">Not configured</span>
            <?php endif; ?>
            <a href="erp-status.php" class="text-[11px] text-cyan-600 hover:underline">Edit →</a>
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="text-[10px] uppercase font-bold tracking-wider text-gray-400">Auto sync</div>
        <div class="mt-1 text-lg font-black <?= $enabled ? 'text-emerald-600' : 'text-gray-400' ?>"><?= $enabled ? 'ENABLED' : 'OFF' ?></div>
        <div class="text-[11px] text-gray-400">cron every 30 min</div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="text-[10px] uppercase font-bold tracking-wider text-gray-400">Last sync</div>
        <div class="mt-1 text-base font-bold text-gray-800"><?= $lastRunAt ? htmlspecialchars($lastRunAt) : '—' ?></div>
        <div class="text-[11px] text-gray-400">lookback <?= (int) $lookbackH ?> hours</div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="text-[10px] uppercase font-bold tracking-wider text-gray-400">sales_data</div>
        <div class="mt-1 text-base font-bold text-gray-800"><?= number_format($kpis['total']) ?> rows · <?= number_format($kpis['synced']) ?> ERP</div>
        <div class="text-[11px] text-gray-400"><?= $kpis['min_date'] ? htmlspecialchars((string) $kpis['min_date']) : '—' ?> → <?= $kpis['max_date'] ? htmlspecialchars((string) $kpis['max_date']) : '—' ?></div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-5">
    <!-- Sync recent -->
    <form method="POST" class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="sync_recent">
        <h2 class="font-bold text-gray-800 text-base mb-3"><i class="fas fa-rotate text-emerald-500 mr-2"></i> Sync recent</h2>
        <p class="text-xs text-gray-500 mb-3">ดึงบิลล่าสุดจาก ERP <code>sales/recent</code> มาใส่ <code>sales_data</code> ทันที (INSERT IGNORE on <code>bill_no</code>)</p>
        <label class="block text-xs font-bold text-gray-500 mb-1">Lookback hours</label>
        <input type="number" name="lookback_hours" value="<?= (int) $lookbackH ?>" min="1" max="720" class="w-32 border border-gray-200 rounded-lg px-3 py-2 text-sm">
        <button type="submit" class="mt-3 w-full px-4 py-2 rounded-lg text-white text-sm font-bold shadow" style="background:#059669">
            <i class="fas fa-bolt mr-1"></i> Sync now
        </button>
    </form>

    <!-- Backfill -->
    <form method="POST" class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="backfill">
        <h2 class="font-bold text-gray-800 text-base mb-3"><i class="fas fa-clock-rotate-left text-blue-500 mr-2"></i> Backfill range</h2>
        <p class="text-xs text-gray-500 mb-3">โหลด history ครั้งเดียวจากช่วงวันที่ระบุ (ใช้สำหรับ initial load)</p>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">From</label>
                <input type="date" name="from" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">To</label>
                <input type="date" name="to" value="<?= date('Y-m-d') ?>" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>
        <button type="submit" onclick="return confirm('Backfill อาจใช้เวลาหลายนาที — ยืนยัน?');" class="mt-3 w-full px-4 py-2 rounded-lg text-white text-sm font-bold shadow" style="background:#2563eb">
            <i class="fas fa-download mr-1"></i> Run backfill
        </button>
    </form>

    <!-- Settings -->
    <form method="POST" class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_settings">
        <h2 class="font-bold text-gray-800 text-base mb-3"><i class="fas fa-cog text-gray-500 mr-2"></i> Settings</h2>
        <label class="flex items-center gap-2 mb-3 text-sm font-bold text-gray-700">
            <input type="checkbox" name="erp_sales_sync_enabled" value="1" <?= $enabled ? 'checked' : '' ?> class="w-5 h-5"> Enable automatic sync (cron)
        </label>
        <label class="block text-xs font-bold text-gray-500 mb-1">Default lookback hours</label>
        <input type="number" name="erp_sales_sync_lookback_hours" value="<?= (int) $lookbackH ?>" min="1" max="720" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm mb-3">
        <label class="block text-xs font-bold text-gray-500 mb-1">Page size</label>
        <input type="number" name="erp_sales_sync_page_size" value="<?= (int) $pageSize ?>" min="50" max="1000" step="50" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm mb-3">
        <button type="submit" class="w-full px-4 py-2 rounded-lg text-white text-sm font-bold shadow" style="background:#0891b2">
            <i class="fas fa-save mr-1"></i> Save settings
        </button>
    </form>
</div>

<!-- Recent sync log -->
<div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden mb-6">
    <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-list text-gray-500 mr-1"></i> Recent syncs</h3>
        <span class="text-xs text-gray-400"><?= count($logs) ?> rows</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-3 py-2 text-left">When</th>
                    <th class="px-3 py-2 text-left">Label</th>
                    <th class="px-3 py-2 text-left">Status</th>
                    <th class="px-3 py-2 text-right">Inserted</th>
                    <th class="px-3 py-2 text-left">Message</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($logs)): ?>
                <tr><td colspan="5" class="px-3 py-8 text-center text-gray-400">No syncs yet. Run "Sync now" or trigger the cron.</td></tr>
                <?php else: foreach ($logs as $l):
                    $cls = $l['status'] === 'success' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700';
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 font-mono text-[10px] text-gray-500"><?= htmlspecialchars((string) $l['created_at']) ?></td>
                    <td class="px-3 py-2 text-gray-700"><?= htmlspecialchars((string) $l['filename']) ?></td>
                    <td class="px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $cls ?>"><?= htmlspecialchars((string) $l['status']) ?></span></td>
                    <td class="px-3 py-2 text-right font-bold text-gray-800"><?= number_format((int) $l['rows_imported']) ?></td>
                    <td class="px-3 py-2 text-gray-500 text-[11px] max-w-md truncate" title="<?= htmlspecialchars((string) $l['message']) ?>"><?= htmlspecialchars((string) $l['message']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="bg-gray-900 text-emerald-300 text-[11px] font-mono p-4 rounded-2xl">
# Suggested crontab:<br>
*/30 * * * *  php <?= dirname(__DIR__) ?>/cron/sync_sales_from_erp.php
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
