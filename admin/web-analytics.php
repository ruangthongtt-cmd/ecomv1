<?php
$pageTitle = 'Web Analytics';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/web_analytics_queries.php';

$th = $adLang === 'th';
$ready = analytics_table_exists();

// Date range (default last 30 days).
$presets = ['today' => 0, '7d' => 6, '30d' => 29, '90d' => 89];
$range = $_GET['range'] ?? '30d';
$today = date('Y-m-d');
if ($range === 'custom') {
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-d', strtotime('-29 days'));
    $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : $today;
} else {
    if (!isset($presets[$range])) {
        $range = '30d';
    }
    $from = date('Y-m-d', strtotime('-' . $presets[$range] . ' days'));
    $to   = $today;
}

$kpi = ['pageviews' => 0, 'visitors' => 0, 'sessions' => 0, 'avg_pages_per_session' => 0, 'cart_abandonment_rate' => 0, 'cart_sessions' => 0, 'purchase_sessions' => 0];
$trend = $topPages = $topProducts = $funnel = $eventCounts = $deviceSplit = $sources = $langSplit = [];

if ($ready) {
    $kpi         = wa_kpis($pdo, $from, $to);
    $trend       = wa_daily_trend($pdo, $from, $to);
    $topPages    = wa_top_pages($pdo, $from, $to);
    $topProducts = wa_top_products($pdo, $from, $to);
    $funnel      = wa_funnel($pdo, $from, $to);
    $eventCounts = wa_event_counts($pdo, $from, $to);
    $deviceSplit = wa_device_split($pdo, $from, $to);
    $sources     = wa_top_sources($pdo, $from, $to);
    $langSplit   = wa_lang_split($pdo, $from, $to);
}

$funnelTop = !empty($funnel) ? max(1, (int) $funnel[0]['count']) : 1;
$eventLabels = [
    'add_to_cart' => $th ? 'หยิบใส่ตะกร้า' : 'Add to Cart',
    'buy_now' => $th ? 'ซื้อเลย' : 'Buy Now',
    'view_cart' => $th ? 'เปิดตะกร้า' : 'View Cart',
    'begin_checkout' => $th ? 'เริ่มเช็คเอาท์' : 'Begin Checkout',
    'purchase' => $th ? 'สั่งซื้อสำเร็จ' : 'Purchase',
    'click_directions' => $th ? 'กดเส้นทาง' : 'Directions',
    'cart_exit' => $th ? 'ออกจากตะกร้า' : 'Cart Exit',
    'remove_from_cart' => $th ? 'นำออกจากตะกร้า' : 'Remove from Cart',
    'search' => $th ? 'ค้นหา' : 'Search',
];
$rangeLabels = ['today' => $th ? 'วันนี้' : 'Today', '7d' => '7 ' . ($th ? 'วัน' : 'days'), '30d' => '30 ' . ($th ? 'วัน' : 'days'), '90d' => '90 ' . ($th ? 'วัน' : 'days')];
?>

<div class="mb-5">
    <h2 class="font-bold text-gray-800 text-lg"><i class="fas fa-globe text-brand-600 mr-1"></i> <?= $th ? 'สถิติเว็บไซต์' : 'Web Analytics' ?></h2>
    <p class="text-xs text-gray-400"><?= $th ? 'ข้อมูล first-party จากผู้เข้าชมเว็บ (ไม่นับบอท)' : 'First-party visitor data (bots excluded)' ?></p>
</div>

<?php if (!$ready): ?>
<div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-4 py-4 text-sm">
    <i class="fas fa-triangle-exclamation mr-1"></i>
    <?= $th ? 'ยังไม่ได้ติดตั้งตาราง analytics — กรุณา import' : 'Analytics table not found — please import' ?>
    <code class="bg-amber-100 px-1.5 py-0.5 rounded">database_web_analytics.sql</code>
</div>
<?php else: ?>

<!-- Date range filter -->
<form method="GET" class="flex flex-wrap items-center gap-2 mb-5">
    <?php foreach ($rangeLabels as $rk => $rl): ?>
    <a href="?range=<?= $rk ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $range === $rk ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>"><?= $rl ?></a>
    <?php endforeach; ?>
    <span class="mx-1 text-gray-300">|</span>
    <input type="hidden" name="range" value="custom">
    <input type="date" name="from" value="<?= e($from) ?>" class="border border-gray-200 rounded-lg px-2 py-1.5 text-xs">
    <span class="text-gray-400 text-xs">→</span>
    <input type="date" name="to" value="<?= e($to) ?>" class="border border-gray-200 rounded-lg px-2 py-1.5 text-xs">
    <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-3 py-1.5 rounded-lg text-xs font-bold"><?= $th ? 'ปรับช่วง' : 'Apply' ?></button>
</form>

<!-- KPIs -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-5">
    <?php
    $cards = [
        ['label' => $th ? 'เพจวิว' : 'Pageviews', 'value' => number_format((int) $kpi['pageviews']), 'icon' => 'fa-eye', 'cls' => 'text-blue-600 bg-blue-100'],
        ['label' => $th ? 'ผู้เข้าชม (unique)' : 'Unique Visitors', 'value' => number_format((int) $kpi['visitors']), 'icon' => 'fa-users', 'cls' => 'text-indigo-600 bg-indigo-100'],
        ['label' => 'Sessions', 'value' => number_format((int) $kpi['sessions']), 'icon' => 'fa-clock', 'cls' => 'text-violet-600 bg-violet-100'],
        ['label' => $th ? 'หน้า/Session' : 'Pages / Session', 'value' => number_format((float) $kpi['avg_pages_per_session'], 2), 'icon' => 'fa-layer-group', 'cls' => 'text-emerald-600 bg-emerald-100'],
        ['label' => $th ? 'ทิ้งตะกร้า' : 'Cart Abandon', 'value' => number_format((float) $kpi['cart_abandonment_rate'], 1) . '%', 'icon' => 'fa-cart-arrow-down', 'cls' => 'text-rose-600 bg-rose-100'],
    ];
    foreach ($cards as $c): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <div class="w-9 h-9 rounded-lg flex items-center justify-center mb-2 <?= $c['cls'] ?>"><i class="fas <?= $c['icon'] ?>"></i></div>
        <div class="text-2xl font-black text-gray-800"><?= $c['value'] ?></div>
        <div class="text-[11px] text-gray-400 font-medium"><?= $c['label'] ?></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Trend + Funnel -->
<div class="grid lg:grid-cols-3 gap-5 mb-5">
    <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><?= $th ? 'เทรนด์รายวัน' : 'Daily Trend' ?></h3>
        <canvas id="chartTrend" height="110"></canvas>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><?= $th ? 'กรวยการซื้อ (Funnel)' : 'Conversion Funnel' ?></h3>
        <div class="space-y-3">
            <?php foreach ($funnel as $i => $step):
                $pct = round((int) $step['count'] / $funnelTop * 100, 1);
                $conv = $i > 0 && (int) $funnel[$i - 1]['count'] > 0 ? round((int) $step['count'] / (int) $funnel[$i - 1]['count'] * 100, 1) : null;
            ?>
            <div>
                <div class="flex justify-between text-xs mb-1">
                    <span class="font-semibold text-gray-700"><?= e($step['label']) ?></span>
                    <span class="text-gray-500"><?= number_format((int) $step['count']) ?><?php if ($conv !== null): ?> <span class="text-[10px] text-gray-400">(<?= $conv ?>%)</span><?php endif; ?></span>
                </div>
                <div class="h-2.5 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full bg-brand-600 rounded-full" style="width: <?= $pct ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Device / Sources / Lang -->
<div class="grid lg:grid-cols-3 gap-5 mb-5">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><?= $th ? 'อุปกรณ์' : 'Devices' ?></h3>
        <canvas id="chartDevice" height="160"></canvas>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><?= $th ? 'ที่มาของทราฟฟิก' : 'Traffic Sources' ?></h3>
        <?php if (empty($sources)): ?><p class="text-xs text-gray-400"><?= $th ? 'ยังไม่มีข้อมูล' : 'No data yet' ?></p><?php else: ?>
        <div class="space-y-2">
            <?php $srcMax = max($sources); foreach ($sources as $src => $cnt): ?>
            <div class="flex items-center gap-2 text-xs">
                <span class="w-24 truncate text-gray-600" title="<?= e($src) ?>"><?= e($src) ?></span>
                <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-indigo-500 rounded-full" style="width: <?= round($cnt / $srcMax * 100) ?>%"></div></div>
                <span class="w-10 text-right text-gray-500"><?= number_format((int) $cnt) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><?= $th ? 'ภาษา' : 'Languages' ?></h3>
        <?php if (empty($langSplit)): ?><p class="text-xs text-gray-400"><?= $th ? 'ยังไม่มีข้อมูล' : 'No data yet' ?></p><?php else: ?>
        <div class="space-y-2">
            <?php $lMax = max($langSplit); foreach ($langSplit as $lc => $cnt): ?>
            <div class="flex items-center gap-2 text-xs">
                <span class="w-12 uppercase font-bold text-gray-600"><?= e($lc) ?></span>
                <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-emerald-500 rounded-full" style="width: <?= round($cnt / $lMax * 100) ?>%"></div></div>
                <span class="w-10 text-right text-gray-500"><?= number_format((int) $cnt) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Button clicks + Top pages + Top products -->
<div class="grid lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><?= $th ? 'การคลิกปุ่ม' : 'Button Clicks' ?></h3>
        <?php if (empty($eventCounts)): ?><p class="text-xs text-gray-400"><?= $th ? 'ยังไม่มีข้อมูล' : 'No data yet' ?></p><?php else: ?>
        <div class="space-y-2">
            <?php foreach ($eventCounts as $ev => $cnt): ?>
            <div class="flex items-center justify-between text-sm border-b border-gray-50 pb-1.5">
                <span class="text-gray-600"><?= e($eventLabels[$ev] ?? $ev) ?></span>
                <span class="font-bold text-gray-800"><?= number_format((int) $cnt) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><?= $th ? 'หน้าที่เข้าชมมากสุด' : 'Top Pages' ?></h3>
        <?php if (empty($topPages)): ?><p class="text-xs text-gray-400"><?= $th ? 'ยังไม่มีข้อมูล' : 'No data yet' ?></p><?php else: ?>
        <div class="space-y-2">
            <?php foreach ($topPages as $pg): ?>
            <div class="flex items-center justify-between text-xs border-b border-gray-50 pb-1.5 gap-2">
                <span class="text-gray-600 truncate" title="<?= e($pg['title'] ?: $pg['page_path']) ?>"><?= e($pg['title'] ?: $pg['page_path']) ?></span>
                <span class="font-bold text-gray-800 whitespace-nowrap"><?= number_format((int) $pg['views']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 text-sm mb-3"><?= $th ? 'สินค้าที่ดูมากสุด' : 'Top Products' ?></h3>
        <?php if (empty($topProducts)): ?><p class="text-xs text-gray-400"><?= $th ? 'ยังไม่มีข้อมูล' : 'No data yet' ?></p><?php else: ?>
        <div class="space-y-2">
            <?php foreach ($topProducts as $pr): ?>
            <div class="flex items-center gap-2 text-xs border-b border-gray-50 pb-1.5">
                <img src="<?= productImage($pr['image'] ?? '', 60) ?>" class="w-8 h-8 rounded object-cover border border-gray-100 flex-shrink-0" alt="">
                <span class="text-gray-600 truncate flex-1" title="<?= e($pr['name'] ?? ('#' . $pr['ref_id'])) ?>"><?= e($pr['name'] ?? ('#' . $pr['ref_id'])) ?></span>
                <span class="font-bold text-gray-800 whitespace-nowrap"><?= number_format((int) $pr['views']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
const trendData = <?= json_encode($trend, JSON_UNESCAPED_UNICODE) ?>;
new Chart(document.getElementById('chartTrend'), {
    type: 'line',
    data: {
        labels: trendData.map(r => r.d),
        datasets: [
            { label: 'Pageviews', data: trendData.map(r => +r.pageviews), borderColor: '#E30613', backgroundColor: 'rgba(227,6,19,0.08)', fill: true, tension: 0.3 },
            { label: 'Visitors', data: trendData.map(r => +r.visitors), borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.06)', fill: true, tension: 0.3 }
        ]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
});

const deviceData = <?= json_encode($deviceSplit, JSON_UNESCAPED_UNICODE) ?>;
new Chart(document.getElementById('chartDevice'), {
    type: 'doughnut',
    data: {
        labels: Object.keys(deviceData),
        datasets: [{ data: Object.values(deviceData).map(Number), backgroundColor: ['#3b82f6', '#f59e0b', '#10b981', '#9ca3af'] }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
