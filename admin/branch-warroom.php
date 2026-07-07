<?php
/**
 * admin/branch-warroom.php — Branch performance war room (live from ERP).
 *
 * Sections:
 *  1. Live KPIs (revenue today / week / month / orders today)
 *  2. Branch ranking for selected date range
 *  3. Hour-of-day heatmap (peak vs slow hours)
 *  4. Daily revenue trend (last 30 days)
 *  5. Low-stock alerts (top 20)
 *
 * Falls back to a friendly notice if ERP API is not configured / disabled.
 */

$pageTitle = 'Branch War Room';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/erp_widgets.php';

$enabled = erp_widgets_enabled();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');

$summary = $enabled ? erp_dashboard_summary() : [];
$branches = $enabled ? erp_sales_by_branch($from, $to) : [];
$byHour = $enabled ? erp_sales_by_hour($from, $to) : [];
$trend = $enabled ? erp_sales_timeseries(date('Y-m-d', strtotime('-29 days')), date('Y-m-d'), 'day') : [];
$lowStock = $enabled ? erp_low_stock_alerts(20) : [];

// Clean branches (drop demo / sticker-price holder).
$branches = array_values(array_filter($branches, static function ($b) {
    $sc = (string) ($b['shortcode'] ?? '');
    if ($sc === '' || $sc === 'Sticker pr' || $sc === 'DMO' || $sc === 'VRW') return false;
    return ((float) ($b['revenue'] ?? 0)) > 0;
}));

$totalRevenue = 0.0;
$totalOrders = 0;
foreach ($branches as $b) {
    $totalRevenue += (float) ($b['revenue'] ?? 0);
    $totalOrders += (int) ($b['orders'] ?? 0);
}

$avgRevenue = count($branches) > 0 ? $totalRevenue / count($branches) : 0;
$peakHour = null; $peakRev = 0;
foreach ($byHour as $h) {
    if ((float) ($h['revenue'] ?? 0) > $peakRev) {
        $peakRev = (float) $h['revenue'];
        $peakHour = (int) $h['h'];
    }
}
$maxHourRev = 0;
foreach ($byHour as $h) $maxHourRev = max($maxHourRev, (float) ($h['revenue'] ?? 0));

$today = (float) ($summary['revenue']['today'] ?? 0);
$weekRev = (float) ($summary['revenue']['week'] ?? 0);
$monthRev = (float) ($summary['revenue']['month'] ?? 0);
$yearRev = (float) ($summary['revenue']['year'] ?? 0);

$fmtBaht = static fn (float $n) => '฿' . number_format($n, 0);
?>

<?php if (!$enabled): ?>
<div class="max-w-3xl mx-auto bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800">
    <h2 class="font-bold text-lg flex items-center gap-2"><i class="fas fa-exclamation-triangle"></i> ERP integration is off</h2>
    <p class="mt-2 text-sm">Branch War Room reads live data from ChangSiam ERP. Configure and enable it first.</p>
    <a href="erp-status.php" class="inline-block mt-3 px-4 py-2 bg-amber-600 text-white text-sm font-bold rounded-lg hover:bg-amber-700 transition">
        <i class="fas fa-arrow-right mr-1"></i> Open ERP Sync settings
    </a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; exit; ?>
<?php endif; ?>

<!-- Filters -->
<form method="get" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end text-sm">
    <div>
        <label class="block text-xs text-gray-400 mb-1">From</label>
        <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
    </div>
    <div>
        <label class="block text-xs text-gray-400 mb-1">To</label>
        <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
    </div>
    <button type="submit" class="px-4 py-2 rounded-lg text-white text-sm font-bold shadow" style="background:#0891b2">
        <i class="fas fa-filter mr-1"></i> Apply
    </button>
    <a href="branch-warroom.php" class="px-4 py-2 border border-gray-200 rounded-lg text-gray-500 text-sm hover:bg-gray-50">Reset</a>
    <span class="ml-auto text-xs text-gray-400 self-center"><i class="fas fa-tower-cell text-emerald-500 mr-1"></i> Live from ERP · cached <?= (int) setting('erp_sync_dashboard_cache_seconds', '300') ?>s</span>
</form>

<!-- Live KPI strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php
    $kpis = [
        ['label' => 'Revenue today', 'value' => $fmtBaht($today), 'icon' => 'fa-coins', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-50'],
        ['label' => 'This week', 'value' => $fmtBaht($weekRev), 'icon' => 'fa-calendar-week', 'color' => 'text-cyan-600', 'bg' => 'bg-cyan-50'],
        ['label' => 'This month', 'value' => $fmtBaht($monthRev), 'icon' => 'fa-calendar-days', 'color' => 'text-blue-600', 'bg' => 'bg-blue-50'],
        ['label' => 'This year', 'value' => $fmtBaht($yearRev), 'icon' => 'fa-chart-line', 'color' => 'text-violet-600', 'bg' => 'bg-violet-50'],
    ];
    foreach ($kpis as $k):
    ?>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-[10px] uppercase font-bold tracking-wider text-gray-400"><?= $k['label'] ?></div>
                <div class="text-2xl font-black text-gray-800 mt-1"><?= $k['value'] ?></div>
            </div>
            <div class="<?= $k['bg'] ?> <?= $k['color'] ?> w-11 h-11 rounded-xl flex items-center justify-center text-lg"><i class="fas <?= $k['icon'] ?>"></i></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Branch ranking -->
<div class="grid lg:grid-cols-3 gap-5 mb-5">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-ranking-star text-amber-500 mr-1"></i> Branch ranking · <?= htmlspecialchars($from) ?> → <?= htmlspecialchars($to) ?></h3>
            <span class="text-[11px] text-gray-400"><?= count($branches) ?> active branches</span>
        </div>
        <div class="p-3 space-y-2">
            <?php if (empty($branches)): ?>
            <div class="text-center text-gray-400 py-10 text-sm">No revenue in this range.</div>
            <?php else: foreach ($branches as $idx => $b):
                $rev = (float) ($b['revenue'] ?? 0);
                $pct = $totalRevenue > 0 ? ($rev / $totalRevenue) * 100 : 0;
                $vsAvg = $avgRevenue > 0 ? (($rev / $avgRevenue) - 1) * 100 : 0;
                $isTop = $idx < 3;
                $vsAvgColor = $vsAvg >= 0 ? 'text-emerald-600' : 'text-red-600';
                $alertBelow = $vsAvg < -30;
            ?>
            <div class="border <?= $alertBelow ? 'border-red-200 bg-red-50/50' : 'border-gray-100' ?> rounded-xl px-3 py-2.5 hover:shadow-sm transition">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-black <?= $isTop ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-500' ?>">#<?= $idx + 1 ?></span>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-bold text-gray-800 truncate"><?= htmlspecialchars((string) $b['name']) ?></div>
                        <div class="text-[10px] text-gray-400 font-mono uppercase"><?= htmlspecialchars((string) ($b['shortcode'] ?? '')) ?> · <?= number_format((int) ($b['orders'] ?? 0)) ?> bills · avg <?= $fmtBaht((float) ($b['avg_ticket'] ?? 0)) ?></div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-black text-gray-800"><?= $fmtBaht($rev) ?></div>
                        <div class="text-[10px] <?= $vsAvgColor ?> font-bold">vs avg <?= ($vsAvg >= 0 ? '+' : '') . number_format($vsAvg, 0) ?>%</div>
                    </div>
                </div>
                <div class="mt-2 h-1.5 rounded-full bg-gray-100 overflow-hidden">
                    <div class="h-full rounded-full <?= $isTop ? 'bg-gradient-to-r from-amber-400 to-orange-500' : ($alertBelow ? 'bg-red-400' : 'bg-cyan-400') ?>" style="width: <?= number_format(min(100, $pct), 1) ?>%"></div>
                </div>
                <?php if ($alertBelow): ?>
                <div class="mt-1.5 text-[10px] text-red-700 font-semibold"><i class="fas fa-triangle-exclamation mr-1"></i> ต่ำกว่าค่าเฉลี่ย <?= number_format(abs($vsAvg), 0) ?>%</div>
                <?php endif; ?>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- Hour heatmap -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100">
            <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-clock text-purple-500 mr-1"></i> Peak hours</h3>
            <p class="text-[11px] text-gray-400 mt-0.5">Range: <?= htmlspecialchars($from) ?> → <?= htmlspecialchars($to) ?></p>
            <?php if ($peakHour !== null): ?>
            <p class="text-[11px] text-purple-600 font-bold mt-1"><i class="fas fa-arrow-trend-up mr-1"></i> Peak hour: <?= str_pad((string) $peakHour, 2, '0', STR_PAD_LEFT) ?>:00 · <?= $fmtBaht($peakRev) ?></p>
            <?php endif; ?>
        </div>
        <div class="p-3 space-y-1.5">
            <?php for ($h = 8; $h <= 23; $h++):
                $row = null;
                foreach ($byHour as $r) {
                    if ((int) ($r['h'] ?? -1) === $h) { $row = $r; break; }
                }
                $rev = $row ? (float) ($row['revenue'] ?? 0) : 0.0;
                $orders = $row ? (int) ($row['orders'] ?? 0) : 0;
                $pct = $maxHourRev > 0 ? ($rev / $maxHourRev) * 100 : 0;
                $isPeak = ($peakHour !== null && $h === $peakHour);
            ?>
            <div class="flex items-center gap-2 text-[11px]">
                <span class="w-10 text-gray-400 font-mono"><?= str_pad((string) $h, 2, '0', STR_PAD_LEFT) ?>:00</span>
                <div class="flex-1 bg-gray-100 rounded-full h-3 overflow-hidden">
                    <div class="h-full rounded-full <?= $isPeak ? 'bg-gradient-to-r from-purple-500 to-pink-500' : 'bg-purple-300' ?>" style="width: <?= number_format($pct, 1) ?>%"></div>
                </div>
                <span class="w-16 text-right font-mono text-gray-600"><?= number_format($orders) ?></span>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<!-- 30-day trend + low stock -->
<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><i class="fas fa-chart-area text-emerald-500 mr-1"></i> Revenue · last 30 days</h3>
        <?php if (empty($trend)): ?>
        <div class="text-center text-gray-400 py-8 text-sm">No trend data.</div>
        <?php else:
            $maxTrend = 0;
            foreach ($trend as $t) $maxTrend = max($maxTrend, (float) ($t['revenue'] ?? 0));
        ?>
        <div class="flex items-end gap-0.5 h-32">
            <?php foreach ($trend as $t):
                $rev = (float) ($t['revenue'] ?? 0);
                $hpct = $maxTrend > 0 ? ($rev / $maxTrend) * 100 : 0;
                $d = (string) ($t['d'] ?? '');
            ?>
            <div class="flex-1 bg-gradient-to-t from-emerald-500 to-emerald-300 rounded-t hover:opacity-80 transition" style="height: <?= number_format($hpct, 1) ?>%" title="<?= htmlspecialchars($d) ?> · <?= $fmtBaht($rev) ?>"></div>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center justify-between text-[10px] text-gray-400 mt-2">
            <span><?= htmlspecialchars((string) ($trend[0]['d'] ?? '')) ?></span>
            <span class="font-bold text-emerald-600">Max <?= $fmtBaht($maxTrend) ?></span>
            <span><?= htmlspecialchars((string) ($trend[array_key_last($trend)]['d'] ?? '')) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-bell text-red-500 mr-1"></i> Low stock alerts</h3>
            <span class="text-[11px] text-gray-400"><?= count($lowStock) ?> rows</span>
        </div>
        <div class="overflow-x-auto max-h-96 overflow-y-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase sticky top-0">
                    <tr>
                        <th class="px-3 py-2 text-left">Branch</th>
                        <th class="px-3 py-2 text-left">SKU</th>
                        <th class="px-3 py-2 text-left">Product</th>
                        <th class="px-3 py-2 text-right">Min</th>
                        <th class="px-3 py-2 text-right">On hand</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($lowStock)): ?>
                    <tr><td colspan="5" class="px-3 py-8 text-center text-gray-400">No items below min stock.</td></tr>
                    <?php else: foreach ($lowStock as $row):
                        $bal = (float) ($row['quantity_balance'] ?? 0);
                        $min = (float) ($row['min_stock'] ?? 0);
                    ?>
                    <tr class="hover:bg-red-50/40">
                        <td class="px-3 py-2 text-gray-600 whitespace-nowrap"><?= htmlspecialchars((string) ($row['branch_name'] ?? '')) ?></td>
                        <td class="px-3 py-2 font-mono"><?= htmlspecialchars((string) ($row['sku'] ?? '')) ?></td>
                        <td class="px-3 py-2 text-gray-700 max-w-xs truncate" title="<?= htmlspecialchars((string) ($row['name'] ?? '')) ?>"><?= htmlspecialchars((string) ($row['name'] ?? '')) ?></td>
                        <td class="px-3 py-2 text-right text-gray-400"><?= number_format($min, 0) ?></td>
                        <td class="px-3 py-2 text-right font-bold <?= $bal <= 0 ? 'text-red-600' : 'text-amber-600' ?>"><?= number_format($bal, 0) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
