<?php
declare(strict_types=1);

/**
 * Cron Hub — centralized registry + runner for every cron script in cron/.
 *
 * The admin/cron-dashboard.php UI lists every job here, lets the user
 * enable/disable and change the schedule, and offers a one-click "Run now".
 * cron/tick.php (called by a single OS cron every 5 min) reads the same
 * registry, picks jobs whose schedule_minutes elapsed since last_run_at,
 * and executes them — sequentially, with row-level locks so a slow job
 * never gets started twice.
 *
 * Each job runs via shell_exec() of the underlying CLI script when
 * available, otherwise via HTTP self-call (for hosts that disable exec).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Full registry. Each entry:
 *  - label / description / category / icon
 *  - script: absolute path to the CLI script (relative to includes/)
 *  - default_schedule_min: minutes between auto runs
 *  - skipDuringQuietHours (optional): if true, don't auto-run 22:00-06:00
 *
 * @return array<string, array<string, mixed>>
 */
function cron_registry(): array
{
    static $base = null;
    if ($base === null) {
        $base = dirname(__DIR__);
    }
    return [
        'sync_products' => [
            'label' => 'Sync Products from ERP',
            'description' => 'Pull every product (price/stock/active/category) from ChangSiam ERP into local products table.',
            'category' => 'ERP',
            'icon' => 'fas fa-cube',
            'script' => $base . '/cron/sync_products.php',
            'default_schedule_min' => 1440,
        ],
        'sync_branches' => [
            'label' => 'Sync Branches from ERP',
            'description' => 'Pull all ERP branches into erp_branch_map and store_locations.',
            'category' => 'ERP',
            'icon' => 'fas fa-store',
            'script' => $base . '/cron/sync_branches.php',
            'default_schedule_min' => 1440,
        ],
        'sync_sales_from_erp' => [
            'label' => 'Sync Sales (Analytics)',
            'description' => 'Pull recent bills from ERP into sales_data so analytics dashboard stays current.',
            'category' => 'ERP',
            'icon' => 'fas fa-tower-cell',
            'script' => $base . '/cron/sync_sales_from_erp.php',
            'default_schedule_min' => 30,
        ],
        'process_marketing_broadcasts' => [
            'label' => 'Process Marketing Broadcasts',
            'description' => 'Send queued LINE / Email / Telegram broadcasts in batches.',
            'category' => 'Marketing',
            'icon' => 'fas fa-bullhorn',
            'script' => $base . '/cron/process_marketing_broadcasts.php',
            'default_schedule_min' => 5,
        ],
        'daily_branch_alert' => [
            'label' => 'Daily Branch Performance Digest',
            'description' => 'Yesterday vs. previous-week sales digest to subscribed managers.',
            'category' => 'Marketing',
            'icon' => 'fas fa-chart-line',
            'script' => $base . '/cron/daily_branch_alert.php',
            'default_schedule_min' => 1440,
            'skipDuringQuietHours' => true,
        ],
        'new_arrival_alert' => [
            'label' => 'New Arrival Alert',
            'description' => 'Notify LINE OA / subscribers about new ERP products synced today.',
            'category' => 'Marketing',
            'icon' => 'fas fa-sparkles',
            'script' => $base . '/cron/new_arrival_alert.php',
            'default_schedule_min' => 60,
            'skipDuringQuietHours' => true,
        ],
        'seo_booster' => [
            'label' => 'SEO Meta Auto-Generator',
            'description' => 'Auto-generate meta_title / description / keywords for top sellers.',
            'category' => 'Marketing',
            'icon' => 'fas fa-magnifying-glass',
            'script' => $base . '/cron/seo_booster.php',
            'default_schedule_min' => 1440,
        ],
        'prune_analytics' => [
            'label' => 'Prune Web Analytics',
            'description' => 'Delete analytics_events rows older than the retention window to keep the table lean.',
            'category' => 'System',
            'icon' => 'fas fa-broom',
            'script' => $base . '/cron/prune_analytics.php',
            'default_schedule_min' => 1440,
            'skipDuringQuietHours' => false,
        ],
    ];
}

/**
 * Ensure every registry entry has a row in cron_jobs with sane defaults.
 * Safe to call repeatedly (uses INSERT IGNORE).
 */
function cron_seed_jobs(PDO $pdo): void
{
    $stmt = $pdo->prepare("INSERT IGNORE INTO cron_jobs (job_key, enabled, schedule_minutes) VALUES (?, 0, ?)");
    foreach (cron_registry() as $key => $cfg) {
        $stmt->execute([$key, (int) ($cfg['default_schedule_min'] ?? 60)]);
    }
}

/**
 * Run a single cron job by key. Acquires a row-level lock to prevent
 * overlapping runs. Returns a result array suitable for both UI display
 * and the tick endpoint.
 *
 * @return array{ok:bool, status:string, duration_ms:int, message:string, skipped?:string}
 */
function cron_run_job(PDO $pdo, string $jobKey, string $triggeredBy = 'manual'): array
{
    $registry = cron_registry();
    if (!isset($registry[$jobKey])) {
        return ['ok' => false, 'status' => 'error', 'duration_ms' => 0, 'message' => "Unknown job: $jobKey"];
    }
    $cfg = $registry[$jobKey];

    cron_seed_jobs($pdo);

    // Lock — atomically transition is_running 0→1; if already running, bail.
    $lockTimeoutMin = max(5, (int) setting('cron_hub_lock_timeout_minutes', '30'));
    $clear = $pdo->prepare("UPDATE cron_jobs
                               SET is_running = 0, lock_acquired_at = NULL
                             WHERE job_key = ? AND is_running = 1
                               AND lock_acquired_at IS NOT NULL
                               AND lock_acquired_at < (NOW() - INTERVAL ? MINUTE)");
    $clear->execute([$jobKey, $lockTimeoutMin]);

    $acquire = $pdo->prepare("UPDATE cron_jobs
                                 SET is_running = 1, lock_acquired_at = NOW()
                               WHERE job_key = ? AND is_running = 0");
    $acquire->execute([$jobKey]);
    if ($acquire->rowCount() === 0) {
        return ['ok' => false, 'status' => 'skipped', 'duration_ms' => 0, 'message' => 'Already running'];
    }

    $start = microtime(true);
    try {
        [$status, $output] = cron_execute_script((string) $cfg['script']);
    } catch (Throwable $e) {
        $status = 'error';
        $output = $e->getMessage();
    }
    $duration = (int) round((microtime(true) - $start) * 1000);

    $message = mb_substr(trim((string) $output), 0, 4000);

    // Release lock + persist last-run summary.
    $upd = $pdo->prepare("UPDATE cron_jobs
                             SET is_running = 0,
                                 lock_acquired_at = NULL,
                                 last_run_at = NOW(),
                                 last_status = ?,
                                 last_message = ?,
                                 last_duration_ms = ?,
                                 last_triggered_by = ?,
                                 run_count_total = run_count_total + 1,
                                 run_count_success = run_count_success + (CASE WHEN ? = 'success' THEN 1 ELSE 0 END),
                                 run_count_error   = run_count_error   + (CASE WHEN ? = 'error'   THEN 1 ELSE 0 END)
                           WHERE job_key = ?");
    $upd->execute([$status, $message, $duration, $triggeredBy, $status, $status, $jobKey]);

    // Per-run log row.
    $log = $pdo->prepare("INSERT INTO cron_job_log (job_key, status, triggered_by, duration_ms, message) VALUES (?, ?, ?, ?, ?)");
    $log->execute([$jobKey, $status, $triggeredBy, $duration, $message]);

    return [
        'ok' => $status === 'success',
        'status' => $status,
        'duration_ms' => $duration,
        'message' => $message,
    ];
}

/**
 * Execute the underlying CLI script in a separate process.
 *
 * In-process `include` is intentionally NOT used because every cron script
 * ends with `exit(0)`, which would flush the output buffer to the parent
 * web response (leaking raw text and breaking `header()` redirects).
 *
 * Strategies, in order:
 *   1. proc_open  — full stdout/stderr capture, exit code, timeout-friendly
 *   2. shell_exec — simpler; combined stdout+stderr
 *   3. HTTP self-call — last-resort for shared hosts where exec is locked down
 *
 * @return array{0:string, 1:string} [status, output]
 */
function cron_execute_script(string $scriptPath): array
{
    if (!is_file($scriptPath)) {
        return ['error', 'Script not found: ' . $scriptPath];
    }

    $php = (string) setting('cron_hub_php_path', '/usr/local/bin/php');
    if (!is_file($php)) {
        $php = PHP_BINARY ?: 'php';
    }

    // Strategy 1 — proc_open
    if (cron_func_enabled('proc_open')) {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $cmd = escapeshellcmd($php) . ' ' . escapeshellarg($scriptPath);
        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (is_resource($proc)) {
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            $out = trim((string) $stdout . ($stderr !== '' ? "\nSTDERR: " . $stderr : ''));
            $status = ($code !== 0 || preg_match('/FATAL|Fatal error|Uncaught/i', $out) === 1) ? 'error' : 'success';
            return [$status, $out !== '' ? $out : "Completed (exit $code)"];
        }
    }

    // Strategy 2 — shell_exec
    if (cron_func_enabled('shell_exec')) {
        $cmd = escapeshellcmd($php) . ' ' . escapeshellarg($scriptPath) . ' 2>&1';
        $output = @shell_exec($cmd);
        if ($output !== null) {
            $status = (preg_match('/FATAL|Fatal error|Uncaught/i', $output) === 1) ? 'error' : 'success';
            return [$status, (string) $output !== '' ? (string) $output : 'Completed (no output)'];
        }
    }

    // Strategy 3 — HTTP self-call. Each cron script is reachable as a URL
    // (we trust the same-origin /cron/ folder; tick.php enforces secret auth
    // for the master endpoint, so we add the same key here).
    $secret = (string) setting('cron_hub_tick_secret', '');
    $base = function_exists('baseUrl') ? baseUrl() : '';
    if ($base === '' && isset($_SERVER['HTTP_HOST'])) {
        $base = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
    }
    if ($base !== '' && cron_func_enabled('curl_init')) {
        $rel = '/cron/' . basename($scriptPath);
        $url = rtrim($base, '/') . $rel . '?key=' . urlencode($secret);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 290,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'CronHub-Self/1.0',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body !== false && $code >= 200 && $code < 400) {
            $body = (string) $body;
            $status = preg_match('/FATAL|Fatal error|Uncaught/i', $body) === 1 ? 'error' : 'success';
            return [$status, $body !== '' ? $body : "Completed (HTTP $code)"];
        }
        return ['error', "HTTP self-call failed (code=$code err=$err)"];
    }

    return ['error', 'No way to launch child process on this host (proc_open/shell_exec/curl all disabled).'];
}

/**
 * True if $func exists and is not listed in disable_functions.
 */
function cron_func_enabled(string $func): bool
{
    if (!function_exists($func)) return false;
    $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
    return !in_array($func, $disabled, true);
}

/**
 * Compute next-run timestamp for a job row.
 */
function cron_next_run_at(array $jobRow): ?string
{
    if ((int) $jobRow['enabled'] !== 1) return null;
    if (empty($jobRow['last_run_at'])) return 'now';
    $ts = strtotime((string) $jobRow['last_run_at']);
    if ($ts === false) return 'now';
    $next = $ts + ((int) $jobRow['schedule_minutes']) * 60;
    return date('Y-m-d H:i:s', $next);
}

/**
 * Pick due jobs (enabled + last_run_at + schedule_minutes <= now).
 * Honors quiet hours when configured per-job.
 *
 * @return list<string> job keys due
 */
function cron_due_jobs(PDO $pdo): array
{
    cron_seed_jobs($pdo);
    $rows = $pdo->query("SELECT * FROM cron_jobs WHERE enabled = 1")->fetchAll(PDO::FETCH_ASSOC);
    $registry = cron_registry();
    $hour = (int) date('G');
    $isQuiet = ($hour >= 22 || $hour < 6);
    $due = [];
    foreach ($rows as $r) {
        $key = (string) $r['job_key'];
        if (!isset($registry[$key])) continue;
        if (!empty($registry[$key]['skipDuringQuietHours']) && $isQuiet) continue;
        if ((int) $r['is_running'] === 1) continue;
        if (empty($r['last_run_at'])) {
            $due[] = $key;
            continue;
        }
        $last = strtotime((string) $r['last_run_at']);
        if ($last === false) {
            $due[] = $key;
            continue;
        }
        if ((time() - $last) >= ((int) $r['schedule_minutes']) * 60) {
            $due[] = $key;
        }
    }
    return $due;
}
