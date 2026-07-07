<?php
/**
 * admin/erp-status.php — ChangSiam ERP API health, settings, and manual sync.
 *
 * Sections:
 *   1. Health pill (live ERP ping + last sync stats)
 *   2. Settings form (base URL, key, toggles, fallback category)
 *   3. Manual triggers (Sync Products / Sync Branches now)
 *   4. Recent sync log
 */

$pageTitle = 'ERP Sync';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin_lang.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once dirname(__DIR__) . '/includes/erp_sync.php';
require_once dirname(__DIR__) . '/includes/erp_price_markup.php';

$flash = '';
$flashType = 'success';
if (!empty($_SESSION['erp_status_flash'])) {
    $flash = (string) $_SESSION['erp_status_flash'];
    $flashType = (string) ($_SESSION['erp_status_flash_type'] ?? 'success');
    unset($_SESSION['erp_status_flash'], $_SESSION['erp_status_flash_type']);
}

function erp_status_redirect(string $message, string $type = 'success'): void
{
    $_SESSION['erp_status_flash'] = $message;
    $_SESSION['erp_status_flash_type'] = $type;
    header('Location: erp-status.php');
    exit;
}

// --- POST handlers (before any HTML output) -------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        erp_status_redirect('Security check failed. Please refresh and try again.', 'error');
    }

    $action = $_POST['form_action'] ?? '';

    if ($action === 'save_settings') {
        $keys = [
            'erp_api_base_url', 'erp_api_key', 'erp_sync_default_category_id',
            'erp_sync_default_stock', 'erp_sync_page_size', 'erp_sync_timeout_seconds',
            'erp_sync_dashboard_cache_seconds',
            'erp_price_markup_mode', 'erp_price_markup_percent', 'erp_price_markup_fixed',
            'erp_price_markup_round',
        ];
        $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($keys as $k) {
            $stmt->execute([$k, trim((string) ($_POST['settings'][$k] ?? ''))]);
        }
        $checkboxes = ['erp_sync_enabled', 'erp_sync_only_sell_online'];
        foreach ($checkboxes as $cb) {
            $val = isset($_POST['settings'][$cb]) ? '1' : '0';
            $stmt->execute([$cb, $val]);
        }
        try {
            $recalc = erp_recalculate_product_prices();
            $message = 'ERP settings saved. Updated ' . number_format($recalc['updated']) . ' product price(s).';
            if ($recalc['skipped_no_base'] > 0) {
                $message .= ' Skipped ' . number_format($recalc['skipped_no_base']) . ' with no ERP price.';
            }
            erp_status_redirect($message, 'success');
        } catch (Throwable $e) {
            erp_status_redirect('Settings saved, but price update failed: ' . $e->getMessage(), 'error');
        }
    } elseif ($action === 'recalculate_prices') {
        try {
            $recalc = erp_recalculate_product_prices();
            $message = 'Recalculated ' . number_format($recalc['updated']) . ' product price(s).';
            if ($recalc['skipped_no_base'] > 0) {
                $message .= ' Skipped ' . number_format($recalc['skipped_no_base']) . ' with no ERP price.';
            }
            erp_status_redirect($message, $recalc['updated'] > 0 ? 'success' : 'error');
        } catch (Throwable $e) {
            erp_status_redirect('Price recalculation failed: ' . $e->getMessage(), 'error');
        }
    } elseif ($action === 'sync_products') {
        try {
            $sync = new ErpSync($pdo);
            $res = $sync->syncProducts('manual:' . (int) ($_SESSION['admin_id'] ?? 0));
            erp_status_redirect($res['message'], $res['ok'] ? 'success' : 'error');
        } catch (Throwable $e) {
            erp_status_redirect($e->getMessage(), 'error');
        }
    } elseif ($action === 'sync_branches') {
        try {
            $sync = new ErpSync($pdo);
            $res = $sync->syncBranches('manual:' . (int) ($_SESSION['admin_id'] ?? 0));
            erp_status_redirect($res['message'], $res['ok'] ? 'success' : 'error');
        } catch (Throwable $e) {
            erp_status_redirect($e->getMessage(), 'error');
        }
    } elseif ($action === 'ping') {
        try {
            $client = new ErpClient();
            $resp = $client->get('meta', 'health');
            $message = 'ERP responded OK · ' . ($resp['data']['service'] ?? '?')
                . ' · DB ' . ((($resp['data']['db']['ok'] ?? false) ? 'up' : 'down'));
            erp_status_redirect($message, 'success');
        } catch (Throwable $e) {
            erp_status_redirect('Ping failed: ' . $e->getMessage(), 'error');
        }
    }
}

require_once __DIR__ . '/includes/header.php';

// Detect missing Phase-1 schema so we never render a blank page.
$migrationMissing = [];
try { $pdo->query('SELECT 1 FROM erp_sync_log LIMIT 1'); }
catch (Throwable $e) { $migrationMissing[] = 'erp_sync_log table'; }
try { $pdo->query('SELECT 1 FROM erp_branch_map LIMIT 1'); }
catch (Throwable $e) { $migrationMissing[] = 'erp_branch_map table'; }
try { $pdo->query('SELECT 1 FROM erp_category_map LIMIT 1'); }
catch (Throwable $e) { $migrationMissing[] = 'erp_category_map table'; }
try { $pdo->query('SELECT is_synced_from_erp FROM products LIMIT 1'); }
catch (Throwable $e) { $migrationMissing[] = 'products.is_synced_from_erp column'; }

if (!empty($migrationMissing)) {
    ?>
    <div class="max-w-3xl mx-auto bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800">
        <h2 class="font-bold text-lg flex items-center gap-2"><i class="fas fa-database"></i> ERP migration not run yet</h2>
        <p class="mt-2 text-sm">เปิด phpMyAdmin บน host แล้ว Import ไฟล์ <code class="px-2 py-0.5 bg-amber-100 rounded font-mono">database_erp_sync.sql</code> ก่อน เพื่อสร้าง:</p>
        <ul class="list-disc ml-6 mt-2 text-sm">
            <?php foreach ($migrationMissing as $m): ?>
            <li><code class="px-1 py-0.5 bg-amber-100 rounded font-mono"><?= htmlspecialchars($m) ?></code></li>
            <?php endforeach; ?>
        </ul>
        <p class="mt-3 text-xs">หลัง import เสร็จ → refresh หน้านี้</p>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    return;
}

// --- Page data (each query defensive — never blank-page on host) ----------
$allSettings = [];
$pageError = '';
try {
    foreach ($pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'erp_%'")->fetchAll() as $r) {
        $allSettings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Throwable $e) {
    $pageError = 'Could not load settings: ' . $e->getMessage();
}
$s = static function (string $k, string $d = '') use ($allSettings): string {
    return htmlspecialchars((string) ($allSettings[$k] ?? $d));
};
$on = static function (string $k) use ($allSettings): bool {
    return (string) ($allSettings[$k] ?? '0') === '1';
};

$categories = [];
try { $categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll(); }
catch (Throwable $e) {
    try { $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(); }
    catch (Throwable $e2) { $categories = []; }
}

$recentLogs = [];
try { $recentLogs = $pdo->query('SELECT * FROM erp_sync_log ORDER BY id DESC LIMIT 20')->fetchAll(); }
catch (Throwable $e) { $recentLogs = []; }

$productCount = 0;
try { $productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(); }
catch (Throwable $e) { /* products table missing — leave 0 */ }

$syncedCount = 0;
try { $syncedCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_synced_from_erp = 1')->fetchColumn(); }
catch (Throwable $e) { /* column missing */ }

$overrideCount = 0;
try { $overrideCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE name_override = 1 OR price_override = 1')->fetchColumn(); }
catch (Throwable $e) {
    try { $overrideCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE name_override = 1 OR image_override = 1')->fetchColumn(); }
    catch (Throwable $e2) { /* columns missing */ }
}

$noImageCount = 0;
try { $noImageCount = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE is_synced_from_erp = 1 AND (image IS NULL OR TRIM(image) = '')")->fetchColumn(); }
catch (Throwable $e) { /* ignore */ }

$markupModes = erp_price_markup_modes();
$roundModes = erp_price_round_modes();
$previewRules = erp_global_price_markup_rules();
$previewErp = 100.0;
$previewWeb = erp_apply_price_markup($previewErp, (int) ($allSettings['erp_sync_default_category_id'] ?? 0));
?>

<?php if ($pageError): ?>
<div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold bg-amber-50 text-amber-800 border border-amber-200">
    <i class="fas fa-triangle-exclamation mr-1"></i> <?= htmlspecialchars($pageError) ?>
</div>
<?php endif; ?>

<?php if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($flash) ?>, <?= json_encode($flashType) ?>));</script>
<?php endif; ?>

<div class="max-w-6xl mx-auto space-y-5">
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white" style="background:#0891b2"><i class="fas fa-plug"></i></div>
            <div class="flex-1">
                <h2 class="font-bold text-gray-800">ChangSiam ERP — Sync Control</h2>
                <p class="text-xs text-gray-500 mt-0.5">Replaces the Excel upload flow with a live, scheduled pull from the ERP API.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $on('erp_sync_enabled') ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' ?>">
                <?= $on('erp_sync_enabled') ? 'Sync enabled' : 'Sync disabled' ?>
            </span>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-5">
            <div class="rounded-xl border border-gray-100 p-3">
                <div class="text-[11px] text-gray-400 font-bold uppercase">Total products on web</div>
                <div class="text-2xl font-black text-gray-800"><?= number_format($productCount) ?></div>
            </div>
            <div class="rounded-xl border border-gray-100 p-3">
                <div class="text-[11px] text-gray-400 font-bold uppercase">From ERP sync</div>
                <div class="text-2xl font-black text-gray-800"><?= number_format($syncedCount) ?></div>
            </div>
            <div class="rounded-xl border border-gray-100 p-3">
                <div class="text-[11px] text-gray-400 font-bold uppercase">Locked / Overridden</div>
                <div class="text-2xl font-black text-gray-800"><?= number_format($overrideCount) ?></div>
                <div class="text-[11px] text-gray-400">Name/price edits won't be overwritten</div>
            </div>
            <div class="rounded-xl border border-gray-100 p-3">
                <div class="text-[11px] text-gray-400 font-bold uppercase">ERP products without image</div>
                <div class="text-2xl font-black text-gray-800"><?= number_format($noImageCount) ?></div>
                <div class="text-[11px] text-gray-400">Upload in Products — images not synced</div>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <!-- Settings -->
        <div class="lg:col-span-2 bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
            <h3 class="font-bold text-gray-800 text-sm mb-4 flex items-center gap-2"><i class="fas fa-sliders text-cyan-600"></i> ERP API Settings</h3>
            <form method="POST" class="space-y-4">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="save_settings">

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">Base URL</label>
                    <input type="url" name="settings[erp_api_base_url]" value="<?= $s('erp_api_base_url') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm font-mono"
                        placeholder="https://dev.changsiamthailand.com/webservice/api.php">
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">API Key (optional)</label>
                        <input type="text" name="settings[erp_api_key]" value="<?= $s('erp_api_key') ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm font-mono"
                            placeholder="Set if ERP requires X-API-Key">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">Fallback category</label>
                        <select name="settings[erp_sync_default_category_id]" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                            <option value="">— pick one —</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((int) ($allSettings['erp_sync_default_category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1">Used when ERP cat_id has no mapping yet.</p>
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">Default stock (new)</label>
                        <input type="number" name="settings[erp_sync_default_stock]" value="<?= $s('erp_sync_default_stock', '999') ?>" min="0" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">Page size</label>
                        <input type="number" name="settings[erp_sync_page_size]" value="<?= $s('erp_sync_page_size', '200') ?>" min="50" max="500" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">HTTP timeout (s)</label>
                        <input type="number" name="settings[erp_sync_timeout_seconds]" value="<?= $s('erp_sync_timeout_seconds', '30') ?>" min="5" max="120" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="flex items-start gap-2 cursor-pointer text-sm">
                        <input type="hidden" name="checkboxes[]" value="erp_sync_enabled">
                        <input type="checkbox" name="settings[erp_sync_enabled]" value="1" <?= $on('erp_sync_enabled') ? 'checked' : '' ?> class="mt-0.5 rounded text-cyan-600 focus:ring-cyan-500">
                        <span><strong>Enable ERP sync (cron + manual)</strong><br><span class="text-xs text-gray-500">Cron scripts are no-ops until this is on.</span></span>
                    </label>
                    <label class="flex items-start gap-2 cursor-pointer text-sm">
                        <input type="hidden" name="checkboxes[]" value="erp_sync_only_sell_online">
                        <input type="checkbox" name="settings[erp_sync_only_sell_online]" value="1" <?= $on('erp_sync_only_sell_online') ? 'checked' : '' ?> class="mt-0.5 rounded text-cyan-600 focus:ring-cyan-500">
                        <span><strong>Only auto-publish ERP rows with <code>sell_online = Y</code></strong><br><span class="text-xs text-gray-500">Recommended. Keeps test/in-store-only SKUs out of the storefront.</span></span>
                    </label>
                    <p class="text-sm text-gray-600 bg-gray-50 border border-gray-100 rounded-lg px-3 py-2">
                        <i class="fas fa-image text-gray-400 mr-1"></i>
                        <strong>รูปสินค้าไม่ sync จาก ERP</strong> — อัปโหลดหรือเลือกจาก Media Library ใน Products เท่านั้น
                    </p>
                </div>

                <div class="border-t border-gray-100 pt-4 mt-2">
                    <h4 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2">
                        <i class="fas fa-percent text-amber-500"></i> Default price markup (global)
                    </h4>
                    <p class="text-xs text-gray-500 mb-3">ราคาเว็บ = ราคา ERP + markup ด้านล่าง (หมวดสินค้าสามารถ override ได้ใน Categories). กด <strong>Save settings</strong> แล้วระบบจะคำนวณราคาใหม่ทันที — ไม่ต้อง Sync จาก ERP</p>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">Markup mode</label>
                            <select name="settings[erp_price_markup_mode]" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                                <?php foreach ($markupModes as $mk => $ml): ?>
                                <option value="<?= htmlspecialchars($mk) ?>" <?= ($allSettings['erp_price_markup_mode'] ?? 'both') === $mk ? 'selected' : '' ?>><?= htmlspecialchars($ml) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">Rounding</label>
                            <select name="settings[erp_price_markup_round]" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                                <?php foreach ($roundModes as $rk => $rl): ?>
                                <option value="<?= htmlspecialchars($rk) ?>" <?= ($allSettings['erp_price_markup_round'] ?? 'nearest') === $rk ? 'selected' : '' ?>><?= htmlspecialchars($rl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">+ Percent (%)</label>
                            <input type="number" name="settings[erp_price_markup_percent]" value="<?= $s('erp_price_markup_percent', '0') ?>" min="0" step="0.01" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1.5 uppercase">+ Fixed (฿)</label>
                            <input type="number" name="settings[erp_price_markup_fixed]" value="<?= $s('erp_price_markup_fixed', '0') ?>" min="0" step="1" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                        </div>
                    </div>
                    <p class="text-xs text-cyan-700 bg-cyan-50 border border-cyan-100 rounded-lg px-3 py-2 mt-3">
                        Preview: ERP ฿<?= number_format($previewErp, 0) ?> → Web ฿<?= number_format($previewWeb, 0) ?>
                        (<?= htmlspecialchars(erp_price_markup_summary($previewRules)) ?>)
                    </p>
                </div>

                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-lg text-white text-sm font-bold shadow" style="background:#0891b2">
                    <i class="fas fa-save mr-1"></i> Save settings &amp; update prices
                </button>
            </form>
        </div>

        <!-- Actions + last status -->
        <div class="space-y-4">
            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
                <h3 class="font-bold text-gray-800 text-sm mb-3"><i class="fas fa-bolt text-amber-500 mr-1"></i> Manual actions</h3>
                <form method="POST" class="space-y-2 mb-2">
                    <?php csrf_field(); ?>
                    <button type="submit" name="form_action" value="recalculate_prices" class="w-full px-4 py-2.5 rounded-lg text-sm font-semibold bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition">
                        <i class="fas fa-calculator mr-1"></i> Recalculate all prices (markup only)
                    </button>
                    <p class="text-[11px] text-gray-500 px-1">ปรับเฉพาะราคา — <strong>รูปสินค้าไม่เปลี่ยน</strong> (รวมสินค้าที่แก้รูปแล้ว)</p>
                </form>
                <form method="POST" class="space-y-2">
                    <?php csrf_field(); ?>
                    <button type="submit" name="form_action" value="ping" class="w-full px-4 py-2.5 rounded-lg text-sm font-semibold bg-gray-100 hover:bg-gray-200 transition">
                        <i class="fas fa-stethoscope mr-1"></i> Ping ERP (health check)
                    </button>
                </form>
                <form method="POST" class="space-y-2 mt-2">
                    <?php csrf_field(); ?>
                    <button type="submit" name="form_action" value="sync_branches" class="w-full px-4 py-2.5 rounded-lg text-sm font-semibold bg-cyan-50 text-cyan-700 hover:bg-cyan-100 transition">
                        <i class="fas fa-store mr-1"></i> Sync branches now
                    </button>
                </form>
                <form method="POST" class="space-y-2 mt-2" onsubmit="return confirm('Pull every ERP product? This can take 1–5 minutes.');">
                    <?php csrf_field(); ?>
                    <button type="submit" name="form_action" value="sync_products" class="w-full px-4 py-2.5 rounded-lg text-sm font-bold text-white shadow" style="background:#0891b2">
                        <i class="fas fa-cloud-arrow-down mr-1"></i> Sync products now
                    </button>
                </form>
                <p class="text-[11px] text-gray-400 mt-2">For nightly automation point your host's cron at <code>cron/sync_products.php</code> and <code>cron/sync_branches.php</code>.</p>
            </div>

            <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
                <h3 class="font-bold text-gray-800 text-sm mb-3"><i class="fas fa-clock-rotate-left text-gray-400 mr-1"></i> Last runs</h3>
                <div class="text-xs space-y-2">
                    <?php foreach (['products' => 'Products', 'branches' => 'Branches'] as $jobKey => $jobLabel):
                        $statusKey = 'erp_sync_' . $jobKey . '_last_status';
                        $atKey = 'erp_sync_' . $jobKey . '_last_run_at';
                        $msgKey = 'erp_sync_' . $jobKey . '_last_message';
                        $status = $allSettings[$statusKey] ?? '';
                        $at = $allSettings[$atKey] ?? '';
                        $statusColor = match ($status) {
                            'success' => 'text-emerald-600',
                            'partial' => 'text-amber-600',
                            'error'   => 'text-red-600',
                            default   => 'text-gray-400',
                        };
                    ?>
                    <div class="border border-gray-100 rounded-lg p-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-gray-700"><?= htmlspecialchars($jobLabel) ?></span>
                            <span class="<?= $statusColor ?> font-semibold uppercase text-[10px]"><?= htmlspecialchars($status ?: 'never run') ?></span>
                        </div>
                        <div class="text-gray-500 mt-0.5"><?= $at !== '' ? htmlspecialchars($at) : '—' ?></div>
                        <?php if (!empty($allSettings[$msgKey])): ?>
                        <div class="text-gray-400 mt-1 break-words"><?= htmlspecialchars(mb_substr((string) $allSettings[$msgKey], 0, 220)) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent log -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-list-ul text-gray-400 mr-1"></i> Recent sync runs</h3>
            <a href="erp-category-map.php" class="text-xs text-cyan-700 hover:underline"><i class="fas fa-link mr-1"></i> Manage category mapping</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2 text-left">Started</th>
                        <th class="px-4 py-2 text-left">Job</th>
                        <th class="px-4 py-2 text-center">Status</th>
                        <th class="px-4 py-2 text-right">Fetched</th>
                        <th class="px-4 py-2 text-right">Inserted</th>
                        <th class="px-4 py-2 text-right">Updated</th>
                        <th class="px-4 py-2 text-right">Skipped</th>
                        <th class="px-4 py-2 text-right">Failed</th>
                        <th class="px-4 py-2 text-left">Trigger</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($recentLogs)): ?>
                    <tr><td colspan="9" class="px-4 py-10 text-center text-gray-400">No syncs yet — hit a button on the right to start one.</td></tr>
                    <?php else: foreach ($recentLogs as $lg):
                        $sc = match ($lg['status']) {
                            'success' => 'bg-emerald-100 text-emerald-700',
                            'partial' => 'bg-amber-100 text-amber-700',
                            'error' => 'bg-red-100 text-red-700',
                            'running' => 'bg-blue-100 text-blue-700',
                            default => 'bg-gray-100 text-gray-500',
                        };
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 text-gray-500 whitespace-nowrap"><?= htmlspecialchars($lg['started_at']) ?></td>
                        <td class="px-4 py-2 font-semibold"><?= htmlspecialchars($lg['job_type']) ?></td>
                        <td class="px-4 py-2 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $sc ?>"><?= htmlspecialchars($lg['status']) ?></span></td>
                        <td class="px-4 py-2 text-right font-mono"><?= number_format((int) $lg['items_fetched']) ?></td>
                        <td class="px-4 py-2 text-right font-mono text-emerald-700"><?= number_format((int) $lg['items_inserted']) ?></td>
                        <td class="px-4 py-2 text-right font-mono text-blue-700"><?= number_format((int) $lg['items_updated']) ?></td>
                        <td class="px-4 py-2 text-right font-mono text-gray-500"><?= number_format((int) $lg['items_skipped']) ?></td>
                        <td class="px-4 py-2 text-right font-mono <?= ((int) $lg['items_failed']) > 0 ? 'text-red-700 font-bold' : 'text-gray-400' ?>"><?= number_format((int) $lg['items_failed']) ?></td>
                        <td class="px-4 py-2 text-xs text-gray-500"><?= htmlspecialchars((string) $lg['triggered_by']) ?></td>
                    </tr>
                    <?php if (!empty($lg['error_message'])): ?>
                    <tr><td colspan="9" class="px-4 pb-3 text-xs text-red-600"><?= nl2br(htmlspecialchars(mb_substr((string) $lg['error_message'], 0, 800))) ?></td></tr>
                    <?php endif; ?>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
