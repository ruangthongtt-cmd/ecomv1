<?php
/**
 * admin/marketing-broadcasts.php — Marketing broadcasts (create / queue / status).
 *
 * UX flow:
 *  1. Pick a customer segment (review wizards, ERP-driven, survey).
 *  2. Pick a channel (LINE push, LINE OA broadcast, Email, Telegram).
 *  3. Compose message (subject for email).
 *  4. Preview recipient count → "Queue" or "Send now".
 *  5. Cron `cron/process_marketing_broadcasts.php` ships it out.
 */

$pageTitle = 'Marketing Broadcasts';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/marketing_segments.php';
require_once dirname(__DIR__) . '/includes/notify.php';

$registry = marketing_segments_registry();

// Ensure tables exist (otherwise show migration banner).
$tablesReady = true;
try {
    $pdo->query('SELECT 1 FROM marketing_broadcasts LIMIT 1');
} catch (Throwable $e) {
    $tablesReady = false;
}

// ── POST handlers ────────────────────────────────────────────────────────
$flash = null; $flashType = 'info';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tablesReady && !csrf_verify($_POST['csrf_token'] ?? '')) {
    $flash = 'Security check failed. Please refresh and try again.';
    $flashType = 'error';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $tablesReady) {
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'create' || $action === 'send_now') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $segmentKey = (string) ($_POST['segment_key'] ?? '');
        $channel = (string) ($_POST['channel'] ?? 'email');
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message_text'] ?? ''));
        $scheduledAt = trim((string) ($_POST['scheduled_at'] ?? ''));
        $params = [];
        if (!empty($_POST['country_code'])) $params['country_code'] = strtoupper(trim((string) $_POST['country_code']));

        if ($name === '' || $message === '' || !isset($registry[$segmentKey])) {
            $flash = 'Please fill in name, segment and message.';
            $flashType = 'error';
        } else {
            $recipients = marketing_segment_recipients($segmentKey, $channel, $params);
            $stmt = $pdo->prepare("INSERT INTO marketing_broadcasts
                (name, segment_key, segment_params_json, channel, subject, message_text, status, scheduled_at, recipients_total, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $status = $action === 'send_now' ? 'queued' : ($scheduledAt !== '' ? 'queued' : 'draft');
            $stmt->execute([
                $name, $segmentKey, json_encode($params),
                $channel, $subject !== '' ? $subject : null, $message,
                $status,
                $scheduledAt !== '' ? $scheduledAt : ($action === 'send_now' ? date('Y-m-d H:i:s') : null),
                count($recipients),
                (int) ($_SESSION['admin_id'] ?? 0) ?: null,
            ]);
            $bId = (int) $pdo->lastInsertId();

            $logStmt = $pdo->prepare("INSERT INTO marketing_broadcast_log
                (broadcast_id, recipient_label, recipient_address, channel, status) VALUES (?, ?, ?, ?, 'pending')");
            foreach ($recipients as $r) {
                $logStmt->execute([$bId, $r['label'], $r['address'], $r['channel']]);
            }
            $flash = $action === 'send_now'
                ? 'Broadcast queued for immediate send (' . count($recipients) . ' recipients). Cron will pick it up.'
                : 'Broadcast saved (' . count($recipients) . ' recipients).';
            $flashType = 'success';
        }
    } elseif ($action === 'cancel') {
        $id = (int) ($_POST['broadcast_id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("UPDATE marketing_broadcasts SET status='cancelled' WHERE id=? AND status IN ('draft','queued')")->execute([$id]);
            $flash = 'Broadcast cancelled.';
            $flashType = 'success';
        }
    } elseif ($action === 'send_test') {
        $segmentKey = (string) ($_POST['segment_key'] ?? '');
        $channel = (string) ($_POST['channel'] ?? '');
        $message = trim((string) ($_POST['message_text'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? 'Test broadcast'));
        $testAddr = trim((string) ($_POST['test_address'] ?? ''));

        if ($message === '' || $testAddr === '') {
            $flash = 'Provide a test address and message.';
            $flashType = 'error';
        } else {
            $res = ['success' => false, 'message' => 'unknown channel'];
            if ($channel === 'line') {
                $res = sendLineMessage("[TEST]\n" . $message, null, $testAddr);
            } elseif ($channel === 'telegram') {
                $res = sendTelegramMessage("[TEST]\n" . $message, null, $testAddr);
            } elseif ($channel === 'email') {
                $res = sendEmailNotify($subject ?: 'Test broadcast', nl2br(htmlspecialchars($message)), $testAddr);
            } elseif ($channel === 'line_oa_broadcast') {
                $res = sendLineMessage("[TEST]\n" . $message);
            }
            $flash = ($res['success'] ?? false) ? 'Test sent: ' . ($res['message'] ?? '') : 'Test failed: ' . ($res['message'] ?? '');
            $flashType = ($res['success'] ?? false) ? 'success' : 'error';
        }
    }
}

// ── AJAX recipient count ─────────────────────────────────────────────────
if (($_GET['action'] ?? '') === 'count' && $tablesReady) {
    header('Content-Type: application/json');
    $segmentKey = (string) ($_GET['segment_key'] ?? '');
    $channel = (string) ($_GET['channel'] ?? '');
    $params = [];
    if (!empty($_GET['country_code'])) $params['country_code'] = strtoupper(trim((string) $_GET['country_code']));
    echo json_encode([
        'segment' => $segmentKey,
        'channel' => $channel,
        'count' => marketing_segment_count($segmentKey, $channel, $params),
    ]);
    exit;
}

$recent = [];
if ($tablesReady) {
    $recent = $pdo->query("SELECT * FROM marketing_broadcasts ORDER BY id DESC LIMIT 25")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<?php if (!$tablesReady): ?>
<div class="max-w-3xl mx-auto bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800">
    <h2 class="font-bold text-lg flex items-center gap-2"><i class="fas fa-database"></i> Marketing tables missing</h2>
    <p class="mt-2 text-sm">Run <code class="px-2 py-0.5 bg-amber-100 rounded font-mono">database_marketing_phase3.sql</code> in phpMyAdmin first.</p>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; exit; ?>
<?php endif; ?>

<?php if ($flash): ?>
<div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold <?= $flashType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($flashType === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-blue-50 text-blue-800 border border-blue-200') ?>">
    <?= htmlspecialchars($flash) ?>
</div>
<?php endif; ?>

<div class="grid lg:grid-cols-3 gap-5">
    <!-- Create form -->
    <form method="POST" id="broadcast-form" class="lg:col-span-2 bg-white border border-gray-100 rounded-2xl shadow-sm p-5 space-y-4">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" id="form-action" value="create">

        <h2 class="font-bold text-gray-800 text-base"><i class="fas fa-bullhorn text-rose-500 mr-2"></i> Create broadcast</h2>

        <div>
            <label class="block text-xs font-bold text-gray-500 mb-1">Internal name</label>
            <input type="text" name="name" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="e.g. CN tourists · weekend promo">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">Segment</label>
                <select name="segment_key" id="segment-key" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" required>
                    <option value="">— Choose —</option>
                    <?php foreach ($registry as $k => $info): ?>
                    <option value="<?= htmlspecialchars($k) ?>" data-channels='<?= htmlspecialchars(json_encode($info['channels'])) ?>' data-params='<?= htmlspecialchars(json_encode($info['params'] ?? [])) ?>'>
                        <?= htmlspecialchars($info['label']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <p class="text-[11px] text-gray-400 mt-1" id="segment-desc"></p>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">Channel</label>
                <select name="channel" id="channel" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" required>
                    <option value="email">Email (SMTP)</option>
                    <option value="line">LINE push (per user/group)</option>
                    <option value="line_oa_broadcast">LINE OA broadcast (all followers)</option>
                    <option value="telegram">Telegram</option>
                </select>
                <p class="text-[11px] text-gray-400 mt-1" id="channel-hint">Email uses notify_smtp_* settings. LINE/Telegram need active channel token.</p>
            </div>
        </div>

        <div id="param-country" style="display:none">
            <label class="block text-xs font-bold text-gray-500 mb-1">Country code (ISO 2)</label>
            <input type="text" name="country_code" maxlength="2" class="w-32 border border-gray-200 rounded-lg px-3 py-2 text-sm uppercase" placeholder="CN">
        </div>

        <div id="email-subject-wrap">
            <label class="block text-xs font-bold text-gray-500 mb-1">Subject (email only)</label>
            <input type="text" name="subject" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="e.g. Special offer for our visitors">
        </div>

        <div>
            <label class="block text-xs font-bold text-gray-500 mb-1">Message body</label>
            <textarea name="message_text" rows="8" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono" placeholder="Plain text. Variables: {{name}}, {{country}}, {{shop_url}}"></textarea>
            <p class="text-[11px] text-gray-400 mt-1">Plain text only. {{name}}, {{country}} will be substituted per recipient when available.</p>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">Schedule (optional)</label>
                <input type="datetime-local" name="scheduled_at" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2 text-sm font-bold text-emerald-700">
                <i class="fas fa-users mr-1"></i> <span id="recipient-count">—</span> recipients
            </div>
        </div>

        <div class="flex flex-wrap gap-2 pt-2 border-t border-gray-100">
            <button type="submit" class="px-4 py-2 rounded-lg text-white text-sm font-bold shadow" style="background:#0891b2">
                <i class="fas fa-save mr-1"></i> Save as draft
            </button>
            <button type="submit" onclick="document.getElementById('form-action').value='send_now'" class="px-4 py-2 rounded-lg text-white text-sm font-bold shadow" style="background:#059669">
                <i class="fas fa-paper-plane mr-1"></i> Queue & send now
            </button>
            <div class="ml-auto flex items-center gap-2">
                <input type="text" name="test_address" placeholder="Test to (email / LINE id / chat id)" class="border border-gray-200 rounded-lg px-3 py-1.5 text-xs w-72">
                <button type="submit" onclick="document.getElementById('form-action').value='send_test'" class="px-3 py-1.5 rounded-lg text-xs font-bold border border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100">
                    <i class="fas fa-vial mr-1"></i> Test send
                </button>
            </div>
        </div>
    </form>

    <!-- Status panel -->
    <aside class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
        <h2 class="font-bold text-gray-800 text-base mb-3"><i class="fas fa-circle-info text-blue-500 mr-2"></i> Worker status</h2>
        <p class="text-xs text-gray-500">Set up this cron on your server:</p>
        <pre class="mt-2 text-[11px] bg-gray-900 text-emerald-300 p-3 rounded-lg overflow-x-auto">*/5 * * * * php <?= dirname(__DIR__) ?>/cron/process_marketing_broadcasts.php</pre>
        <ul class="text-xs text-gray-600 mt-3 space-y-1">
            <li>· <b>draft</b>: saved, not yet queued</li>
            <li>· <b>queued</b>: waiting for worker</li>
            <li>· <b>running</b>: worker is processing now</li>
            <li>· <b>sent / failed</b>: terminal states</li>
        </ul>
        <a href="<?= adminBaseUrl() ?>/branch-alerts.php" class="mt-4 block text-center w-full px-3 py-2 rounded-lg text-xs font-bold bg-gray-100 hover:bg-gray-200 text-gray-700">
            <i class="fas fa-bell mr-1"></i> Manage alert subscribers →
        </a>
    </aside>
</div>

<!-- Recent broadcasts -->
<div class="mt-6 bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-gray-800 text-sm">Recent broadcasts</h3>
        <span class="text-xs text-gray-400"><?= count($recent) ?> rows</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-3 py-2 text-left">Name</th>
                    <th class="px-3 py-2 text-left">Segment</th>
                    <th class="px-3 py-2 text-left">Channel</th>
                    <th class="px-3 py-2 text-right">Total</th>
                    <th class="px-3 py-2 text-right">Sent</th>
                    <th class="px-3 py-2 text-right">Failed</th>
                    <th class="px-3 py-2 text-left">Status</th>
                    <th class="px-3 py-2 text-left">Scheduled</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($recent)): ?>
                <tr><td colspan="9" class="px-3 py-8 text-center text-gray-400">No broadcasts yet.</td></tr>
                <?php else: foreach ($recent as $b):
                    $statusBadge = [
                        'draft' => 'bg-gray-100 text-gray-700',
                        'queued' => 'bg-amber-100 text-amber-800',
                        'running' => 'bg-blue-100 text-blue-800 animate-pulse',
                        'sent' => 'bg-emerald-100 text-emerald-800',
                        'failed' => 'bg-red-100 text-red-800',
                        'cancelled' => 'bg-gray-100 text-gray-500',
                    ][$b['status']] ?? 'bg-gray-100 text-gray-700';
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 font-bold text-gray-800"><?= htmlspecialchars($b['name']) ?></td>
                    <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars($registry[$b['segment_key']]['label'] ?? $b['segment_key']) ?></td>
                    <td class="px-3 py-2 font-mono uppercase text-[10px]"><?= htmlspecialchars($b['channel']) ?></td>
                    <td class="px-3 py-2 text-right text-gray-700"><?= number_format((int) $b['recipients_total']) ?></td>
                    <td class="px-3 py-2 text-right text-emerald-700 font-bold"><?= number_format((int) $b['recipients_sent']) ?></td>
                    <td class="px-3 py-2 text-right <?= $b['recipients_failed'] > 0 ? 'text-red-600 font-bold' : 'text-gray-400' ?>"><?= number_format((int) $b['recipients_failed']) ?></td>
                    <td class="px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $statusBadge ?>"><?= htmlspecialchars($b['status']) ?></span></td>
                    <td class="px-3 py-2 text-gray-400 font-mono"><?= $b['scheduled_at'] ? htmlspecialchars($b['scheduled_at']) : '—' ?></td>
                    <td class="px-3 py-2 text-right">
                        <?php if (in_array($b['status'], ['draft','queued'], true)): ?>
                        <form method="POST" class="inline" onsubmit="return confirm('Cancel this broadcast?');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="cancel">
                            <input type="hidden" name="broadcast_id" value="<?= (int) $b['id'] ?>">
                            <button type="submit" class="text-red-500 hover:text-red-700 text-xs"><i class="fas fa-times"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const segments = <?= json_encode($registry) ?>;
    const segSel = document.getElementById('segment-key');
    const chSel = document.getElementById('channel');
    const desc = document.getElementById('segment-desc');
    const paramCountry = document.getElementById('param-country');
    const emailWrap = document.getElementById('email-subject-wrap');
    const countEl = document.getElementById('recipient-count');

    function refresh() {
        const key = segSel.value;
        if (!key || !segments[key]) {
            desc.textContent = '';
            paramCountry.style.display = 'none';
            countEl.textContent = '—';
            return;
        }
        desc.textContent = segments[key].description || '';
        const params = segments[key].params || [];
        paramCountry.style.display = params.includes('country_code') ? '' : 'none';

        // Restrict channel options to those supported by the segment.
        const allowed = segments[key].channels || [];
        Array.from(chSel.options).forEach(o => {
            o.disabled = allowed.length && !allowed.includes(o.value);
            if (o.disabled && o.selected) o.selected = false;
        });
        if (!chSel.value) chSel.value = allowed[0] || 'email';

        emailWrap.style.display = chSel.value === 'email' ? '' : 'none';

        const cc = (document.querySelector('[name=country_code]')?.value || '').trim();
        fetch('marketing-broadcasts.php?action=count&segment_key=' + encodeURIComponent(key) + '&channel=' + encodeURIComponent(chSel.value) + (cc ? '&country_code=' + encodeURIComponent(cc) : ''))
            .then(r => r.json()).then(j => { countEl.textContent = j.count != null ? j.count : '—'; })
            .catch(() => { countEl.textContent = '?'; });
    }
    segSel.addEventListener('change', refresh);
    chSel.addEventListener('change', refresh);
    document.querySelector('[name=country_code]')?.addEventListener('input', refresh);
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
