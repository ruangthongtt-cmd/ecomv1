<?php
/**
 * admin/branch-alerts.php — Manage who receives the daily branch
 * digest, new-arrival pings, and low-stock alerts.
 *
 * Subscribers are stored in `marketing_alert_subscribers`. Each row
 * picks a channel (LINE / Telegram / Email), an address, alert types
 * to subscribe to (CSV), and optionally a single branch shortcode.
 */

$pageTitle = 'Branch & Marketing Alerts';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/notify.php';

$tablesReady = true;
try { $pdo->query('SELECT 1 FROM marketing_alert_subscribers LIMIT 1'); }
catch (Throwable $e) { $tablesReady = false; }

$flash = null; $flashType = 'info';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tablesReady && !csrf_verify($_POST['csrf_token'] ?? '')) {
    $flash = 'Security check failed. Please refresh and try again.';
    $flashType = 'error';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $tablesReady) {
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $label = trim((string) ($_POST['label'] ?? ''));
        $channel = (string) ($_POST['channel'] ?? 'line');
        $address = trim((string) ($_POST['address'] ?? ''));
        $branchFilter = strtoupper(trim((string) ($_POST['branch_filter'] ?? ''))) ?: null;
        $types = isset($_POST['alert_types']) && is_array($_POST['alert_types'])
            ? implode(',', array_map('strval', $_POST['alert_types']))
            : 'daily_branch';
        $active = isset($_POST['is_active']) ? 1 : 0;

        if ($label === '' || $address === '') {
            $flash = 'Label and address are required.'; $flashType = 'error';
        } else {
            if ($action === 'create') {
                $pdo->prepare("INSERT INTO marketing_alert_subscribers (label, channel, address, alert_types, branch_filter, is_active) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$label, $channel, $address, $types, $branchFilter, $active]);
                $flash = 'Subscriber added.';
            } else {
                $pdo->prepare("UPDATE marketing_alert_subscribers SET label=?, channel=?, address=?, alert_types=?, branch_filter=?, is_active=? WHERE id=?")
                    ->execute([$label, $channel, $address, $types, $branchFilter, $active, $id]);
                $flash = 'Subscriber updated.';
            }
            $flashType = 'success';
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM marketing_alert_subscribers WHERE id=?")->execute([$id]);
            $flash = 'Subscriber removed.'; $flashType = 'success';
        }
    } elseif ($action === 'test_send') {
        $id = (int) ($_POST['id'] ?? 0);
        $sub = $pdo->prepare("SELECT * FROM marketing_alert_subscribers WHERE id=?");
        $sub->execute([$id]);
        $row = $sub->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $msg = "🧪 Test alert from 100 Baht Shop\n"
                . "Label: {$row['label']}\n"
                . "Channel: {$row['channel']}\n"
                . "Types: {$row['alert_types']}\n"
                . "Time: " . date('Y-m-d H:i:s');
            if ($row['channel'] === 'line') $res = sendLineMessage($msg, null, $row['address']);
            elseif ($row['channel'] === 'telegram') $res = sendTelegramMessage($msg, null, $row['address']);
            elseif ($row['channel'] === 'email') $res = sendEmailNotify('Test alert', nl2br(htmlspecialchars($msg)), $row['address']);
            else $res = ['success' => false, 'message' => 'unknown channel'];
            $flash = ($res['success'] ?? false) ? 'Test sent.' : 'Test failed: ' . ($res['message'] ?? '');
            $flashType = ($res['success'] ?? false) ? 'success' : 'error';
        }
    }
}

$subs = [];
if ($tablesReady) {
    $subs = $pdo->query("SELECT * FROM marketing_alert_subscribers ORDER BY is_active DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
}

$dailyEnabled = (string) setting('marketing_daily_alert_enabled', '0') === '1';
$newArrivalEnabled = (string) setting('marketing_new_arrival_enabled', '0') === '1';
$seoEnabled = (string) setting('marketing_seo_booster_enabled', '0') === '1';
?>

<?php if (!$tablesReady): ?>
<div class="max-w-3xl mx-auto bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800">
    <h2 class="font-bold text-lg flex items-center gap-2"><i class="fas fa-database"></i> Marketing tables missing</h2>
    <p class="mt-2 text-sm">Run <code class="px-2 py-0.5 bg-amber-100 rounded font-mono">database_marketing_phase3.sql</code> first.</p>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; exit; ?>
<?php endif; ?>

<?php if ($flash): ?>
<div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold <?= $flashType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($flashType === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-blue-50 text-blue-800 border border-blue-200') ?>">
    <?= htmlspecialchars($flash) ?>
</div>
<?php endif; ?>

<!-- Toggles -->
<form method="POST" action="settings.php" class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 mb-5">
    <?php csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_marketing_toggles">
    <h2 class="font-bold text-gray-800 text-base mb-3"><i class="fas fa-toggle-on text-cyan-500 mr-2"></i> Automation toggles</h2>
    <p class="text-xs text-gray-400 mb-3">Each toggle controls the matching cron. Wire crons on your server (see bottom of page).</p>
    <div class="grid md:grid-cols-3 gap-3">
        <label class="flex items-center gap-3 p-3 rounded-xl border <?= $dailyEnabled ? 'border-emerald-300 bg-emerald-50' : 'border-gray-200' ?>">
            <input type="checkbox" name="marketing_daily_alert_enabled" value="1" <?= $dailyEnabled ? 'checked' : '' ?> disabled class="w-5 h-5">
            <div>
                <div class="text-sm font-bold text-gray-800">Daily branch digest</div>
                <div class="text-[11px] text-gray-500">Edit in Settings page · runs cron/daily_branch_alert.php</div>
            </div>
        </label>
        <label class="flex items-center gap-3 p-3 rounded-xl border <?= $newArrivalEnabled ? 'border-emerald-300 bg-emerald-50' : 'border-gray-200' ?>">
            <input type="checkbox" disabled <?= $newArrivalEnabled ? 'checked' : '' ?> class="w-5 h-5">
            <div>
                <div class="text-sm font-bold text-gray-800">New arrival alerts (LINE OA)</div>
                <div class="text-[11px] text-gray-500">Pings followers when ERP sync adds products</div>
            </div>
        </label>
        <label class="flex items-center gap-3 p-3 rounded-xl border <?= $seoEnabled ? 'border-emerald-300 bg-emerald-50' : 'border-gray-200' ?>">
            <input type="checkbox" disabled <?= $seoEnabled ? 'checked' : '' ?> class="w-5 h-5">
            <div>
                <div class="text-sm font-bold text-gray-800">SEO booster</div>
                <div class="text-[11px] text-gray-500">Auto-fills meta_title/description from top sellers</div>
            </div>
        </label>
    </div>
    <p class="text-[11px] text-gray-400 mt-3"><i class="fas fa-circle-info mr-1"></i> Toggle these in <a href="settings.php" class="text-cyan-600 hover:underline">Settings</a> (search "marketing_").</p>
</form>

<!-- Add subscriber form -->
<form method="POST" class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 mb-5">
    <?php csrf_field(); ?>
    <input type="hidden" name="form_action" value="create">
    <h2 class="font-bold text-gray-800 text-base mb-3"><i class="fas fa-user-plus text-rose-500 mr-2"></i> Add alert subscriber</h2>
    <div class="grid md:grid-cols-4 gap-3">
        <div>
            <label class="block text-xs font-bold text-gray-500 mb-1">Label</label>
            <input type="text" name="label" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="e.g. Boss Telegram">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-500 mb-1">Channel</label>
            <select name="channel" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                <option value="line">LINE (push to userId/groupId)</option>
                <option value="telegram">Telegram (chat id)</option>
                <option value="email">Email</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-500 mb-1">Address</label>
            <input type="text" name="address" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono" placeholder="U... / C... / 123456789 / name@email.com">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-500 mb-1">Branch filter (optional)</label>
            <input type="text" name="branch_filter" maxlength="20" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm uppercase" placeholder="PTN, BKK, …">
        </div>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-4">
        <span class="text-xs font-bold text-gray-500">Alert types:</span>
        <?php foreach (['daily_branch' => 'Daily digest', 'new_arrival' => 'New arrivals', 'low_stock' => 'Low stock', 'broadcast_summary' => 'Broadcast summary'] as $key => $lbl): ?>
        <label class="inline-flex items-center gap-1 text-xs text-gray-700">
            <input type="checkbox" name="alert_types[]" value="<?= $key ?>" <?= $key === 'daily_branch' ? 'checked' : '' ?> class="w-4 h-4"> <?= $lbl ?>
        </label>
        <?php endforeach; ?>
        <label class="inline-flex items-center gap-1 text-xs text-emerald-700 ml-auto">
            <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4"> Active
        </label>
        <button type="submit" class="px-4 py-2 rounded-lg text-white text-sm font-bold shadow" style="background:#059669"><i class="fas fa-save mr-1"></i> Add</button>
    </div>
</form>

<!-- Subscribers list -->
<div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-gray-800 text-sm">Subscribers</h3>
        <span class="text-xs text-gray-400"><?= count($subs) ?> rows</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-3 py-2 text-left">Label</th>
                    <th class="px-3 py-2 text-left">Channel</th>
                    <th class="px-3 py-2 text-left">Address</th>
                    <th class="px-3 py-2 text-left">Alert types</th>
                    <th class="px-3 py-2 text-left">Branch</th>
                    <th class="px-3 py-2 text-center">Active</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($subs)): ?>
                <tr><td colspan="7" class="px-3 py-8 text-center text-gray-400">No subscribers yet.</td></tr>
                <?php else: foreach ($subs as $s): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 font-bold text-gray-800"><?= htmlspecialchars($s['label']) ?></td>
                    <td class="px-3 py-2 font-mono uppercase text-[10px]"><?= htmlspecialchars($s['channel']) ?></td>
                    <td class="px-3 py-2 font-mono text-[10px] max-w-xs truncate" title="<?= htmlspecialchars($s['address']) ?>"><?= htmlspecialchars($s['address']) ?></td>
                    <td class="px-3 py-2 text-gray-500">
                        <?php foreach (explode(',', (string) $s['alert_types']) as $t): if (trim($t) === '') continue; ?>
                        <span class="inline-block bg-gray-100 px-1.5 py-0.5 rounded text-[10px] mr-1"><?= htmlspecialchars(trim($t)) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td class="px-3 py-2 text-gray-600 font-mono"><?= htmlspecialchars((string) $s['branch_filter']) ?: '—' ?></td>
                    <td class="px-3 py-2 text-center"><?= $s['is_active'] ? '<span class="text-emerald-600">●</span>' : '<span class="text-gray-300">●</span>' ?></td>
                    <td class="px-3 py-2 text-right whitespace-nowrap">
                        <form method="POST" class="inline">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="test_send">
                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <button class="text-amber-600 hover:text-amber-800 text-xs px-2" title="Send test"><i class="fas fa-vial"></i></button>
                        </form>
                        <form method="POST" class="inline" onsubmit="return confirm('Delete subscriber?');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <button class="text-red-500 hover:text-red-700 text-xs px-2" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="mt-6 bg-gray-900 text-emerald-300 text-[11px] font-mono p-4 rounded-2xl">
# Suggested crontab (add on your hosting):<br>
0 8 * * *    php <?= dirname(__DIR__) ?>/cron/daily_branch_alert.php<br>
*/5 * * * *  php <?= dirname(__DIR__) ?>/cron/process_marketing_broadcasts.php<br>
0 9 * * *    php <?= dirname(__DIR__) ?>/cron/new_arrival_alert.php<br>
0 3 * * 1    php <?= dirname(__DIR__) ?>/cron/seo_booster.php
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
