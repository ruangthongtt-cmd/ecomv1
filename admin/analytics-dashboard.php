<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once dirname(__DIR__) . '/includes/erp_sales_sync.php';

// Handle POST before any header.php output so we can redirect cleanly.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'sync_now') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $_SESSION['analytics_flash'] = ['type' => 'error', 'msg' => 'Security check failed. Please refresh and try again.'];
    } else {
        try {
            $hours = max(1, min(720, (int) setting('erp_sales_sync_lookback_hours', '48')));
            $sync = new ErpSalesSync($pdo);
            $r = $sync->syncRecent($hours, 'dashboard');
            $_SESSION['analytics_flash'] = ['type' => 'success', 'msg' => "ERP sync done — inserted {$r['inserted']}, skipped {$r['skipped']}, pages {$r['pages']}."];
        } catch (Throwable $e) {
            $_SESSION['analytics_flash'] = ['type' => 'error', 'msg' => 'ERP sync failed: ' . $e->getMessage()];
        }
    }
    $redirectQs = http_build_query(array_filter([
        'date_from' => $_GET['date_from'] ?? null,
        'date_to' => $_GET['date_to'] ?? null,
        'branch' => $_GET['branch'] ?? null,
        'country' => $_GET['country'] ?? null,
    ]));
    header('Location: analytics-dashboard.php' . ($redirectQs ? '?' . $redirectQs : ''));
    exit;
}

$pageTitle = 'Analytics Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/analytics_dashboard_queries.php';

$ready = AnalyticsDashboardQueries::tablesExist($pdo);
$f = AnalyticsDashboardQueries::parseFilters();

$kpi = ['total_sales' => 0, 'order_count' => 0, 'aov' => 0, 'total_discount' => 0];
$trend = [];
$byBranch = [];
$byCountry = [];
$pay = ['cash' => 0, 'transfer' => 0, 'credit_card' => 0, 'other' => 0];
$insights = ['top_branch' => null, 'top_country' => null, 'best_campaign' => null, 'highest_aov_branch' => null];
$branches = [];
$countries = [];

if ($ready) {
    $kpi = AnalyticsDashboardQueries::kpiSales($pdo, $f);
    $trend = AnalyticsDashboardQueries::salesTrend($pdo, $f);
    $byBranch = AnalyticsDashboardQueries::salesByBranch($pdo, $f);
    $byCountry = AnalyticsDashboardQueries::salesByCountry($pdo, $f);
    $pay = AnalyticsDashboardQueries::paymentBreakdown($pdo, $f);
    $insights = AnalyticsDashboardQueries::insights($pdo, $f);
    $branches = AnalyticsDashboardQueries::distinctBranches($pdo);
    $countries = AnalyticsDashboardQueries::distinctCountries($pdo);
}

// ERP status for the banner.
$erpEnabled = (string) setting('erp_sales_sync_enabled', '0') === '1';
$erpConfigured = trim((string) setting('erp_api_base_url', '')) !== '';
$erpLastRunAt = (string) setting('erp_sales_sync_last_run_at', '');
$erpSyncedCount = 0;
$erpLatestSaleDate = null;
if ($ready) {
    try {
        $r = $pdo->query("SELECT COUNT(*) AS c, MAX(sale_date) AS d FROM sales_data WHERE synced_from_erp = 1")->fetch(PDO::FETCH_ASSOC);
        if ($r) {
            $erpSyncedCount = (int) $r['c'];
            $erpLatestSaleDate = $r['d'];
        }
    } catch (Throwable $e) { /* ignore — column may not exist yet */ }
}

$flash = $_SESSION['analytics_flash'] ?? null;
unset($_SESSION['analytics_flash']);
?>

<?php if (!$ready): ?>
<div class="rounded-2xl border border-amber-200 bg-amber-50 text-amber-900 p-6 mb-6">
    <h3 class="font-bold text-lg mb-2">Analytics tables not found</h3>
    <p class="text-sm mb-3">Import <code class="bg-white px-1 rounded">database_analytics.sql</code> via phpMyAdmin, then run <code class="bg-white px-1 rounded">composer install</code> and upload a spreadsheet from Upload Data.</p>
    <a href="upload-data.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-white font-semibold text-sm" style="background:#E60023">Go to Upload Data</a>
</div>
<?php else: ?>

<?php if ($flash): ?>
<div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-red-800 border border-red-200' ?>">
    <?= htmlspecialchars((string) $flash['msg']) ?>
</div>
<?php endif; ?>

<!-- ERP status banner -->
<form method="POST" class="mb-5 rounded-2xl p-4 bg-gradient-to-r from-cyan-50 to-emerald-50 border border-cyan-200 flex flex-wrap items-center gap-3">
    <?php csrf_field(); ?>
    <input type="hidden" name="form_action" value="sync_now">
    <div class="flex items-center gap-2">
        <span class="w-10 h-10 rounded-xl bg-cyan-600 text-white flex items-center justify-center"><i class="fas fa-tower-cell"></i></span>
        <div>
            <div class="font-bold text-cyan-900 text-sm">Live from ChangSiam ERP</div>
            <div class="text-[11px] text-cyan-800">
                <?php if ($erpConfigured): ?>
                <span class="px-1.5 py-0.5 rounded-full <?= $erpEnabled ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?> font-bold mr-1"><?= $erpEnabled ? 'Auto sync ON' : 'Manual only' ?></span>
                <?php else: ?>
                <span class="px-1.5 py-0.5 rounded-full bg-red-100 text-red-700 font-bold mr-1">Not configured</span>
                <?php endif; ?>
                <?= $erpSyncedCount > 0 ? number_format($erpSyncedCount) . ' ERP bills' : 'no ERP data yet' ?>
                <?php if ($erpLatestSaleDate): ?> · latest bill <?= htmlspecialchars((string) $erpLatestSaleDate) ?><?php endif; ?>
                <?php if ($erpLastRunAt): ?> · last sync <?= htmlspecialchars($erpLastRunAt) ?><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="ml-auto flex items-center gap-2">
        <a href="erp-sales-sync.php" class="text-xs text-cyan-700 hover:underline font-semibold">Settings</a>
        <?php if ($erpConfigured): ?>
        <button type="submit" class="px-3 py-2 rounded-lg text-white text-xs font-bold shadow" style="background:#059669">
            <i class="fas fa-rotate mr-1"></i> Sync now
        </button>
        <?php endif; ?>
    </div>
</form>

<!-- Filters -->
<form method="get" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-3">
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">From</label>
        <input type="date" name="date_from" value="<?= htmlspecialchars($f['from']) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">To</label>
        <input type="date" name="date_to" value="<?= htmlspecialchars($f['to']) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Branch</label>
        <select name="branch" class="border border-gray-200 rounded-lg px-3 py-2 text-sm min-w-[140px] bg-white">
            <option value="">All</option>
            <?php foreach ($branches as $b): ?>
            <option value="<?= htmlspecialchars($b) ?>" <?= $f['branch'] === $b ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Country</label>
        <select name="country" class="border border-gray-200 rounded-lg px-3 py-2 text-sm min-w-[140px] bg-white">
            <option value="">All</option>
            <?php foreach ($countries as $c): ?>
            <option value="<?= htmlspecialchars($c) ?>" <?= $f['country'] === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="px-5 py-2 rounded-xl text-white text-sm font-bold shadow" style="background:#E60023">Apply</button>
    <a href="analytics-dashboard.php" class="text-sm text-gray-500 hover:text-gray-700 px-2 py-2">Reset</a>
</form>

<!-- KPI -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php
    $cards = [
        ['Total Sales', '฿' . number_format($kpi['total_sales'], 0), 'fa-coins', $erpEnabled ? 'live from ERP' : 'sales_data table'],
        ['Total Orders', number_format($kpi['order_count']), 'fa-receipt', 'distinct bills'],
        ['AOV', '฿' . number_format($kpi['aov'], 2), 'fa-chart-line', 'avg order value'],
        ['Total Discount', '฿' . number_format($kpi['total_discount'], 0), 'fa-tags', 'sum discount'],
    ];
    foreach ($cards as $c):
    ?>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-md p-5 hover:shadow-lg transition-shadow border-t-4" style="border-top-color:#E60023">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide"><?= htmlspecialchars($c[0]) ?></p>
                <p class="text-2xl font-black text-gray-900 mt-1"><?= $c[1] ?></p>
                <p class="text-[11px] text-gray-400 mt-1"><?= htmlspecialchars($c[3]) ?></p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center text-white" style="background:#E60023">
                <i class="fas <?= $c[2] ?>"></i>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Insights -->
<div class="grid md:grid-cols-3 gap-3 mb-6">
    <?php
    $ins = [
        ['Top Branch', $insights['top_branch'] ?? '—', 'fa-store'],
        ['Top Country', $insights['top_country'] ?? '—', 'fa-globe'],
        ['Highest AOV Branch', $insights['highest_aov_branch'] ?? '—', 'fa-trophy'],
    ];
    foreach ($ins as $i):
    ?>
    <div class="rounded-xl bg-gradient-to-br from-gray-900 to-gray-800 text-white p-4 shadow-md">
        <p class="text-[10px] font-bold text-white/60 uppercase"><?= htmlspecialchars($i[0]) ?></p>
        <p class="text-sm font-bold mt-2 flex items-center gap-2"><i class="fas <?= $i[2] ?> text-red-400"></i> <?= htmlspecialchars($i[1]) ?></p>
    </div>
    <?php endforeach; ?>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-chart-area text-[#E60023]"></i> Sales trend</h3>
        <div class="h-72"><canvas id="chartTrend"></canvas></div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-building text-[#E60023]"></i> Sales by branch</h3>
        <div class="h-72"><canvas id="chartBranch"></canvas></div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-earth-asia text-[#E60023]"></i> Sales by country</h3>
        <div class="h-64"><canvas id="chartCountry"></canvas></div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 lg:col-span-2">
        <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-wallet text-[#E60023]"></i> Payment mix (cash / transfer / card)</h3>
        <div class="h-64 max-w-md mx-auto"><canvas id="chartPay"></canvas></div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 mb-6">
    <div class="flex items-start gap-3">
        <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center"><i class="fas fa-bullhorn"></i></span>
        <div class="flex-1">
            <h3 class="font-bold text-gray-800 text-sm">Campaign performance moved</h3>
            <p class="text-xs text-gray-500 mt-1">Campaign analytics now live in the Google Review campaign dashboard, with sales uplift pulled directly from ERP.</p>
            <a href="review-campaign-dashboard.php" class="inline-flex items-center gap-1 mt-2 text-xs font-bold text-rose-600 hover:underline"><i class="fas fa-arrow-right text-[10px]"></i> Open Review Campaign Dashboard</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
const red = '#E60023';
const trendLabels = <?= json_encode(array_column($trend, 'date')) ?>;
const trendData = <?= json_encode(array_column($trend, 'total')) ?>;
const branchLabels = <?= json_encode(array_column($byBranch, 'branch')) ?>;
const branchData = <?= json_encode(array_column($byBranch, 'total')) ?>;
const countryLabels = <?= json_encode(array_column($byCountry, 'country')) ?>;
const countryData = <?= json_encode(array_column($byCountry, 'total')) ?>;
const payData = <?= json_encode([$pay['cash'], $pay['transfer'], $pay['credit_card']]) ?>;

Chart.defaults.font.family = "'Inter', 'Kanit', sans-serif";

new Chart(document.getElementById('chartTrend'), {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [{
            label: 'Sales (฿)',
            data: trendData,
            borderColor: red,
            backgroundColor: 'rgba(230,0,35,0.08)',
            fill: true,
            tension: 0.35,
            borderWidth: 2,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => '฿' + Number(v).toLocaleString() } },
            x: { ticks: { maxRotation: 45, minRotation: 0 } }
        }
    }
});

new Chart(document.getElementById('chartBranch'), {
    type: 'bar',
    data: {
        labels: branchLabels,
        datasets: [{
            label: '฿',
            data: branchData,
            backgroundColor: 'rgba(230,0,35,0.75)',
            borderRadius: 8,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => '฿' + Number(v).toLocaleString() } },
            x: { ticks: { font: { size: 10 } } }
        }
    }
});

new Chart(document.getElementById('chartCountry'), {
    type: 'pie',
    data: {
        labels: countryLabels,
        datasets: [{
            data: countryData,
            backgroundColor: ['#E60023','#f87171','#fca5a5','#fecaca','#fee2e2','#991b1b','#7f1d1d','#450a0a','#fb923c','#fdba74'],
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } } }
    }
});

new Chart(document.getElementById('chartPay'), {
    type: 'doughnut',
    data: {
        labels: ['Cash', 'Transfer', 'Credit card'],
        datasets: [{
            data: payData,
            backgroundColor: [red, '#2563eb', '#7c3aed'],
            borderWidth: 0,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '58%',
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
