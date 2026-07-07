<?php
/**
 * admin/cron-dashboard.php — Cron Hub.
 *
 * Central control panel for every cron job declared in
 * includes/cron_registry.php. Allows:
 *   • One-click "Run now" (manual trigger)
 *   • Toggle enable / disable
 *   • Edit schedule (minutes between runs)
 *   • View last run status, duration, message
 *   • View per-run log (50 rows)
 *
 * Pair with cron/tick.php — a single OS cron line that ping s this
 * registry every 5 minutes and runs anything that's due.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cron_registry.php';

// --- Schema check (defensive) ---------------------------------------------
$schemaReady = true;
try { $pdo->query('SELECT 1 FROM cron_jobs LIMIT 1'); }
catch (Throwable $e) { $schemaReady = false; }

// --- POST actions (run before header.php so we can redirect on success) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $schemaReady) {
    // Safety net — capture any stray output (e.g. cron script echo before exit)
    // so header('Location: ...') below never breaks.
    ob_start();
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $_SESSION['cron_flash'] = ['type' => 'error', 'msg' => 'Security check failed. Please refresh and try again.'];
    } else {
        $action = (string) ($_POST['form_action'] ?? '');
        $key = (string) ($_POST['job_key'] ?? '');

        if ($action === 'run_now' && $key !== '') {
            // Stream the run so PHP doesn't time out on slow cron jobs.
            @set_time_limit(300);
            $res = cron_run_job($pdo, $key, 'admin:' . (int) ($_SESSION['admin_id'] ?? 0));
            $_SESSION['cron_flash'] = [
                'type' => $res['status'] === 'success' ? 'success' : ($res['status'] === 'skipped' ? 'info' : 'error'),
                'msg' => sprintf('%s · %s (%dms)', $key, $res['status'], (int) $res['duration_ms']),
            ];
        } elseif ($action === 'toggle' && $key !== '') {
            cron_seed_jobs($pdo);
            $stmt = $pdo->prepare("UPDATE cron_jobs SET enabled = IF(enabled=1, 0, 1) WHERE job_key = ?");
            $stmt->execute([$key]);
            $_SESSION['cron_flash'] = ['type' => 'success', 'msg' => "$key toggled."];
        } elseif ($action === 'update_schedule' && $key !== '') {
            $mins = max(1, min(60 * 24 * 30, (int) ($_POST['schedule_minutes'] ?? 60)));
            cron_seed_jobs($pdo);
            $stmt = $pdo->prepare("UPDATE cron_jobs SET schedule_minutes = ? WHERE job_key = ?");
            $stmt->execute([$mins, $key]);
            $_SESSION['cron_flash'] = ['type' => 'success', 'msg' => "$key schedule updated to every $mins min."];
        } elseif ($action === 'save_settings') {
            $php = trim((string) ($_POST['cron_hub_php_path'] ?? ''));
            $hubEnabled = isset($_POST['cron_hub_enabled']) ? '1' : '0';
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute(['cron_hub_php_path', $php]);
            $stmt->execute(['cron_hub_enabled', $hubEnabled]);
            $_SESSION['cron_flash'] = ['type' => 'success', 'msg' => 'Settings saved.'];
        } elseif ($action === 'rotate_secret') {
            $newSecret = bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute(['cron_hub_tick_secret', $newSecret]);
            $_SESSION['cron_flash'] = ['type' => 'success', 'msg' => 'Tick secret rotated. Update your cron line.'];
        }
    }
    // Discard any output the action may have leaked, then redirect cleanly.
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Location: cron-dashboard.php');
    exit;
}

$pageTitle = 'Cron Hub';
require_once __DIR__ . '/includes/header.php';

if (!$schemaReady) { ?>
    <div class="max-w-3xl mx-auto bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800">
        <h2 class="font-bold text-lg flex items-center gap-2"><i class="fas fa-database"></i> Migration needed</h2>
        <p class="mt-2 text-sm">Run <code class="px-2 py-0.5 bg-amber-100 rounded font-mono">database_cron_dashboard.sql</code> in phpMyAdmin first to create the <code>cron_jobs</code> and <code>cron_job_log</code> tables.</p>
    </div>
    <?php require_once __DIR__ . '/includes/footer.php'; return;
}

cron_seed_jobs($pdo);

$flash = $_SESSION['cron_flash'] ?? null;
unset($_SESSION['cron_flash']);

$registry = cron_registry();
$rows = $pdo->query("SELECT * FROM cron_jobs")->fetchAll(PDO::FETCH_ASSOC);
$byKey = [];
foreach ($rows as $r) $byKey[$r['job_key']] = $r;

$hubEnabled = (string) setting('cron_hub_enabled', '1') === '1';
$tickSecret = (string) setting('cron_hub_tick_secret', '');
$phpPath = (string) setting('cron_hub_php_path', '/usr/local/bin/php');
$lastTick = (string) setting('cron_hub_last_tick_at', '');

$recentLogs = [];
try {
    $recentLogs = $pdo->query("SELECT * FROM cron_job_log ORDER BY id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $recentLogs = []; }

$baseUrl = (function_exists('baseUrl') ? baseUrl() : (defined('BASE_URL') ? BASE_URL : ''));
$tickUrl = rtrim($baseUrl, '/') . '/cron/tick.php?key=' . urlencode($tickSecret);
?>

<?php if ($flash): ?>
<div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($flash['type'] === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-blue-50 text-blue-800 border border-blue-200') ?>">
    <?= htmlspecialchars((string) $flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Hub header -->
<div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 mb-5">
    <div class="flex flex-wrap items-start gap-3">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center text-xl">
            <i class="fas fa-clock-rotate-left"></i>
        </div>
        <div class="flex-1">
            <h2 class="font-bold text-gray-800 flex items-center gap-2">Cron Hub
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $hubEnabled ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' ?>">
                    <?= $hubEnabled ? 'ENABLED' : 'PAUSED' ?>
                </span>
            </h2>
            <p class="text-xs text-gray-500 mt-1">ตั้งค่า cron ทุกตัวจากหน้านี้ — ไม่ต้องเข้า DirectAdmin ทุกครั้ง · OS cron ต้อง ping endpoint ด้านล่างแค่ตัวเดียว</p>
            <div class="mt-2 text-[11px] text-gray-400">Last tick: <span class="font-mono text-gray-600"><?= $lastTick ? htmlspecialchars($lastTick) : '— never —' ?></span></div>
        </div>
    </div>

    <!-- Tick endpoint card -->
    <div class="mt-4 rounded-xl bg-gray-900 text-gray-100 p-4 text-xs font-mono leading-relaxed overflow-x-auto">
        <div class="text-emerald-300 mb-1"># DirectAdmin / cPanel cron — ตั้งครั้งเดียว แล้ว job ทั้งหมดทำงานเอง:</div>
        <div>*/5 * * * * curl -s "<?= htmlspecialchars($tickUrl) ?>" &gt;/dev/null 2&gt;&amp;1</div>
        <div class="text-gray-400 mt-2"># หรือถ้า host แนะนำให้ใช้ php CLI ตรงๆ:</div>
        <div>*/5 * * * * <?= htmlspecialchars($phpPath) ?> <?= htmlspecialchars(dirname(__DIR__) . '/cron/tick.php') ?> --key=<?= htmlspecialchars($tickSecret) ?></div>
    </div>

    <details class="mt-4 group">
        <summary class="cursor-pointer text-sm font-semibold text-gray-600 hover:text-gray-800">
            <i class="fas fa-cog text-gray-400 group-open:rotate-90 transition mr-1"></i> Hub settings
        </summary>
        <div class="mt-3 grid md:grid-cols-3 gap-3">
            <form method="POST" class="md:col-span-2 bg-gray-50 rounded-xl p-3">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="save_settings">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">PHP CLI path</label>
                <input type="text" name="cron_hub_php_path" value="<?= htmlspecialchars($phpPath) ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono">
                <label class="flex items-center gap-2 mt-3 text-sm font-bold text-gray-700">
                    <input type="checkbox" name="cron_hub_enabled" value="1" <?= $hubEnabled ? 'checked' : '' ?> class="w-4 h-4"> Hub enabled (uncheck to pause everything)
                </label>
                <button type="submit" class="mt-3 px-4 py-1.5 rounded-lg text-white text-xs font-bold" style="background:#0891b2">Save</button>
            </form>
            <form method="POST" class="bg-gray-50 rounded-xl p-3" onsubmit="return confirm('Rotating the secret will invalidate the current cron URL. Continue?');">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="rotate_secret">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Tick secret</label>
                <input type="text" value="<?= htmlspecialchars($tickSecret) ?>" readonly class="w-full border border-gray-200 rounded-lg px-3 py-2 text-xs font-mono bg-white">
                <button type="submit" class="mt-3 px-4 py-1.5 rounded-lg text-xs font-bold text-amber-700 bg-amber-100 hover:bg-amber-200">
                    <i class="fas fa-rotate mr-1"></i> Rotate secret
                </button>
            </form>
        </div>
    </details>
</div>

<!-- Job cards -->
<?php $categories = []; foreach ($registry as $k => $cfg) { $categories[$cfg['category'] ?? 'Other'][$k] = $cfg; } ?>
<?php foreach ($categories as $cat => $jobs): ?>
<h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-3 mt-5"><?= htmlspecialchars($cat) ?></h3>
<div class="grid lg:grid-cols-2 gap-4">
    <?php foreach ($jobs as $key => $cfg):
        $row = $byKey[$key] ?? ['enabled' => 0, 'schedule_minutes' => $cfg['default_schedule_min'], 'last_run_at' => null, 'last_status' => null, 'last_message' => null, 'last_duration_ms' => 0, 'is_running' => 0, 'run_count_total' => 0, 'run_count_success' => 0, 'run_count_error' => 0];
        $isOn = (int) $row['enabled'] === 1;
        $statusCls = match ((string) ($row['last_status'] ?? '')) {
            'success' => 'bg-emerald-100 text-emerald-700',
            'error'   => 'bg-red-100 text-red-700',
            'skipped' => 'bg-amber-100 text-amber-700',
            default   => 'bg-gray-100 text-gray-500',
        };
        $next = cron_next_run_at($row);
    ?>
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5 <?= (int) $row['is_running'] === 1 ? 'ring-2 ring-blue-400 ring-offset-1' : '' ?>">
        <div class="flex items-start gap-3 mb-3">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center text-white" style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">
                <i class="<?= htmlspecialchars((string) $cfg['icon']) ?>"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <h4 class="font-bold text-gray-800 text-sm truncate"><?= htmlspecialchars((string) $cfg['label']) ?></h4>
                    <?php if ((int) $row['is_running'] === 1): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 animate-pulse">RUNNING</span>
                    <?php endif; ?>
                </div>
                <p class="text-[11px] text-gray-500 mt-0.5"><?= htmlspecialchars((string) $cfg['description']) ?></p>
                <div class="text-[10px] text-gray-400 font-mono mt-1 truncate"><?= htmlspecialchars(basename((string) $cfg['script'])) ?></div>
            </div>
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="toggle">
                <input type="hidden" name="job_key" value="<?= htmlspecialchars($key) ?>">
                <button type="submit" title="<?= $isOn ? 'Disable auto run' : 'Enable auto run' ?>"
                    class="w-12 h-6 rounded-full relative transition <?= $isOn ? 'bg-emerald-500' : 'bg-gray-300' ?>">
                    <span class="absolute top-0.5 <?= $isOn ? 'left-6' : 'left-0.5' ?> w-5 h-5 bg-white rounded-full shadow transition-all"></span>
                </button>
            </form>
        </div>

        <div class="grid grid-cols-3 gap-2 mb-3 text-center">
            <div class="rounded-lg bg-gray-50 p-2">
                <div class="text-[9px] uppercase font-bold text-gray-400">Last status</div>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $statusCls ?>"><?= htmlspecialchars((string) ($row['last_status'] ?? 'never')) ?></span>
            </div>
            <div class="rounded-lg bg-gray-50 p-2">
                <div class="text-[9px] uppercase font-bold text-gray-400">Duration</div>
                <div class="text-sm font-bold text-gray-700 mt-1"><?= number_format((int) $row['last_duration_ms']) ?>ms</div>
            </div>
            <div class="rounded-lg bg-gray-50 p-2">
                <div class="text-[9px] uppercase font-bold text-gray-400">Total runs</div>
                <div class="text-sm font-bold text-gray-700 mt-1"><?= number_format((int) $row['run_count_total']) ?></div>
            </div>
        </div>

        <div class="text-[11px] text-gray-500 space-y-0.5 mb-3">
            <div><i class="fas fa-clock w-3 text-gray-400"></i> Last run: <span class="font-mono text-gray-700"><?= $row['last_run_at'] ? htmlspecialchars((string) $row['last_run_at']) : '— never —' ?></span></div>
            <div><i class="fas fa-forward w-3 text-gray-400"></i> Next run: <span class="font-mono text-gray-700"><?= $next ? htmlspecialchars($next) : ($isOn ? 'now' : '— disabled —') ?></span></div>
            <?php if (!empty($row['last_message'])): ?>
            <details class="mt-1">
                <summary class="cursor-pointer text-gray-400 hover:text-gray-600">Last message</summary>
                <pre class="mt-1 p-2 bg-gray-900 text-emerald-300 rounded text-[10px] overflow-x-auto whitespace-pre-wrap"><?= htmlspecialchars(mb_substr((string) $row['last_message'], 0, 1500)) ?></pre>
            </details>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-gray-100">
            <form method="POST" class="flex items-center gap-1">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="update_schedule">
                <input type="hidden" name="job_key" value="<?= htmlspecialchars($key) ?>">
                <label class="text-[11px] font-bold text-gray-500 uppercase">Every</label>
                <input type="number" name="schedule_minutes" value="<?= (int) $row['schedule_minutes'] ?>" min="1" max="43200" class="w-20 border border-gray-200 rounded px-2 py-1 text-xs text-center font-mono">
                <span class="text-[11px] text-gray-500">min</span>
                <button type="submit" class="px-2 py-1 rounded text-[10px] font-bold text-cyan-700 bg-cyan-50 hover:bg-cyan-100">Save</button>
            </form>
            <form method="POST" class="ml-auto" onsubmit="this.querySelector('button').innerHTML='<i class=&quot;fas fa-spinner fa-spin mr-1&quot;></i> Running...'; this.querySelector('button').disabled=true;">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="run_now">
                <input type="hidden" name="job_key" value="<?= htmlspecialchars($key) ?>">
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold text-white shadow" style="background:linear-gradient(135deg,#6366f1,#8b5cf6)">
                    <i class="fas fa-play mr-1"></i> Run now
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<!-- Recent log -->
<div class="bg-white border border-gray-100 rounded-2xl shadow-sm mt-6 overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-list text-gray-400 mr-1"></i> Run log (last 50)</h3>
        <span class="text-[11px] text-gray-400"><?= count($recentLogs) ?> entries</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-3 py-2 text-left">When</th>
                    <th class="px-3 py-2 text-left">Job</th>
                    <th class="px-3 py-2 text-left">Status</th>
                    <th class="px-3 py-2 text-right">Duration</th>
                    <th class="px-3 py-2 text-left">Trigger</th>
                    <th class="px-3 py-2 text-left">Message</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($recentLogs)): ?>
                <tr><td colspan="6" class="px-3 py-10 text-center text-gray-400">No runs yet — click "Run now" on any card.</td></tr>
                <?php else: foreach ($recentLogs as $l):
                    $cls = match ((string) $l['status']) {
                        'success' => 'bg-emerald-100 text-emerald-700',
                        'error'   => 'bg-red-100 text-red-700',
                        'skipped' => 'bg-amber-100 text-amber-700',
                        default   => 'bg-gray-100 text-gray-500',
                    };
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 font-mono text-[10px] text-gray-500 whitespace-nowrap"><?= htmlspecialchars((string) $l['created_at']) ?></td>
                    <td class="px-3 py-2 font-semibold text-gray-700"><?= htmlspecialchars((string) $l['job_key']) ?></td>
                    <td class="px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $cls ?>"><?= htmlspecialchars((string) $l['status']) ?></span></td>
                    <td class="px-3 py-2 text-right font-mono text-gray-600"><?= number_format((int) $l['duration_ms']) ?>ms</td>
                    <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars((string) ($l['triggered_by'] ?? '')) ?></td>
                    <td class="px-3 py-2 text-gray-500 max-w-md truncate" title="<?= htmlspecialchars((string) ($l['message'] ?? '')) ?>"><?= htmlspecialchars(mb_substr((string) ($l['message'] ?? ''), 0, 120)) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
