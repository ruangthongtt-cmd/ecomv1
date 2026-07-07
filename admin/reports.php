<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = at('reports');
require_once __DIR__ . '/includes/header.php';

$period = $_GET['period'] ?? '30';

$salesData = $pdo->query("SELECT DATE(created_at) as d, COUNT(*) as orders, COALESCE(SUM(total),0) as revenue FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL {$period} DAY) AND payment_status = 'paid' GROUP BY DATE(created_at) ORDER BY d")->fetchAll();

$totalRevenue = array_sum(array_column($salesData, 'revenue'));
$totalOrdersPaid = array_sum(array_column($salesData, 'orders'));
$avgOrder = $totalOrdersPaid > 0 ? $totalRevenue / $totalOrdersPaid : 0;

$topProducts = $pdo->query("SELECT p.name, SUM(oi.quantity) as qty, SUM(oi.subtotal) as revenue FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN orders o ON oi.order_id = o.id WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL {$period} DAY) AND o.payment_status = 'paid' GROUP BY p.id ORDER BY revenue DESC LIMIT 10")->fetchAll();

$topCategories = $pdo->query("SELECT c.name, SUM(oi.quantity) as qty, SUM(oi.subtotal) as revenue FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN categories c ON p.category_id = c.id JOIN orders o ON oi.order_id = o.id WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL {$period} DAY) AND o.payment_status = 'paid' GROUP BY c.id ORDER BY revenue DESC LIMIT 10")->fetchAll();

$topCountries = $pdo->query("SELECT shipping_country, COUNT(*) as cnt, SUM(total) as revenue FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL {$period} DAY) AND payment_status = 'paid' GROUP BY shipping_country ORDER BY revenue DESC LIMIT 10")->fetchAll();

$paymentMethods = $pdo->query("SELECT payment_method, COUNT(*) as cnt, SUM(total) as revenue FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL {$period} DAY) AND payment_status = 'paid' GROUP BY payment_method ORDER BY cnt DESC")->fetchAll();

$chartLabels = []; $chartRev = [];
foreach ($salesData as $row) {
    $chartLabels[] = date('M j', strtotime($row['d']));
    $chartRev[] = (float)$row['revenue'];
}
?>

<!-- Period Filter -->
<div class="flex flex-wrap items-center gap-2 mb-5">
    <?php foreach (['7'=>($adLang==='th'?'7 วัน':'7 Days'),'30'=>($adLang==='th'?'30 วัน':'30 Days'),'90'=>($adLang==='th'?'90 วัน':'90 Days'),'365'=>($adLang==='th'?'1 ปี':'1 Year')] as $p=>$label): ?>
    <a href="?period=<?= $p ?>" class="px-4 py-2 rounded-xl text-sm font-bold transition <?= $period == $p ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm">
        <div class="flex items-center gap-3"><div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center"><i class="fas fa-coins text-green-600"></i></div>
        <div><div class="text-xl font-black text-gray-800">฿<?= number_format($totalRevenue) ?></div><div class="text-[10px] text-gray-400"><?= $adLang === 'th' ? 'รายได้รวม' : 'Total Revenue' ?></div></div></div>
    </div>
    <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm">
        <div class="flex items-center gap-3"><div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center"><i class="fas fa-shopping-bag text-blue-600"></i></div>
        <div><div class="text-xl font-black text-gray-800"><?= number_format($totalOrdersPaid) ?></div><div class="text-[10px] text-gray-400"><?= $adLang === 'th' ? 'คำสั่งซื้อที่ชำระ' : 'Paid Orders' ?></div></div></div>
    </div>
    <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm">
        <div class="flex items-center gap-3"><div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center"><i class="fas fa-calculator text-purple-600"></i></div>
        <div><div class="text-xl font-black text-gray-800">฿<?= number_format($avgOrder) ?></div><div class="text-[10px] text-gray-400"><?= $adLang === 'th' ? 'ค่าเฉลี่ยต่อออเดอร์' : 'Avg Order Value' ?></div></div></div>
    </div>
    <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm">
        <div class="flex items-center gap-3"><div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center"><i class="fas fa-box text-orange-600"></i></div>
        <div><div class="text-xl font-black text-gray-800"><?= number_format(array_sum(array_column($topProducts, 'qty'))) ?></div><div class="text-[10px] text-gray-400"><?= $adLang === 'th' ? 'สินค้าขายได้' : 'Items Sold' ?></div></div></div>
    </div>
</div>

<!-- Revenue Chart -->
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-chart-area text-green-500"></i> <?= $adLang === 'th' ? 'กราฟรายได้' : 'Revenue Chart' ?></h3>
    <div style="position:relative; height:300px;">
        <canvas id="revenueChart"></canvas>
    </div>
</div>

<!-- Tables -->
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <!-- Top Products -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100"><h3 class="font-bold text-gray-800 text-sm flex items-center gap-2"><i class="fas fa-trophy text-yellow-500"></i> <?= $adLang === 'th' ? 'สินค้าขายดี' : 'Top Products' ?></h3></div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b"><tr><th class="text-left px-4 py-2 text-gray-500 font-medium">#</th><th class="text-left px-4 py-2 text-gray-500 font-medium"><?= at('products') ?></th><th class="text-right px-4 py-2 text-gray-500 font-medium"><?= $adLang === 'th' ? 'จำนวน' : 'Qty' ?></th><th class="text-right px-4 py-2 text-gray-500 font-medium"><?= $adLang === 'th' ? 'รายได้' : 'Revenue' ?></th></tr></thead>
            <tbody class="divide-y divide-gray-50">
            <?php foreach ($topProducts as $i => $tp): ?>
                <tr class="hover:bg-gray-50"><td class="px-4 py-2 text-gray-400 text-xs"><?= $i+1 ?></td><td class="px-4 py-2 font-medium text-gray-800 truncate max-w-[150px]"><?= htmlspecialchars($tp['name']) ?></td><td class="px-4 py-2 text-right text-gray-600"><?= number_format($tp['qty']) ?></td><td class="px-4 py-2 text-right font-bold text-brand-700">฿<?= number_format($tp['revenue']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($topProducts)): ?><tr><td colspan="4" class="px-4 py-8 text-center text-gray-400"><?= $adLang === 'th' ? 'ไม่มีข้อมูล' : 'No data' ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Top Categories -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100"><h3 class="font-bold text-gray-800 text-sm flex items-center gap-2"><i class="fas fa-layer-group text-purple-500"></i> <?= $adLang === 'th' ? 'หมวดหมู่ขายดี' : 'Top Categories' ?></h3></div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b"><tr><th class="text-left px-4 py-2 text-gray-500 font-medium">#</th><th class="text-left px-4 py-2 text-gray-500 font-medium"><?= at('categories') ?></th><th class="text-right px-4 py-2 text-gray-500 font-medium"><?= $adLang === 'th' ? 'จำนวน' : 'Qty' ?></th><th class="text-right px-4 py-2 text-gray-500 font-medium"><?= $adLang === 'th' ? 'รายได้' : 'Revenue' ?></th></tr></thead>
            <tbody class="divide-y divide-gray-50">
            <?php foreach ($topCategories as $i => $tc): ?>
                <tr class="hover:bg-gray-50"><td class="px-4 py-2 text-gray-400 text-xs"><?= $i+1 ?></td><td class="px-4 py-2 font-medium text-gray-800"><?= htmlspecialchars($tc['name']) ?></td><td class="px-4 py-2 text-right text-gray-600"><?= number_format($tc['qty']) ?></td><td class="px-4 py-2 text-right font-bold text-brand-700">฿<?= number_format($tc['revenue']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($topCategories)): ?><tr><td colspan="4" class="px-4 py-8 text-center text-gray-400"><?= $adLang === 'th' ? 'ไม่มีข้อมูล' : 'No data' ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <!-- Top Countries -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100"><h3 class="font-bold text-gray-800 text-sm flex items-center gap-2"><i class="fas fa-globe text-blue-500"></i> <?= $adLang === 'th' ? 'ประเทศที่สั่งซื้อมากสุด' : 'Top Countries' ?></h3></div>
        <table class="w-full text-sm"><tbody class="divide-y divide-gray-50">
        <?php foreach ($topCountries as $tc): ?>
            <tr class="hover:bg-gray-50"><td class="px-4 py-2 font-medium text-gray-800"><?= htmlspecialchars($tc['shipping_country']) ?></td><td class="px-4 py-2 text-center text-gray-500"><?= $tc['cnt'] ?> <?= at('orders') ?></td><td class="px-4 py-2 text-right font-bold text-brand-700">฿<?= number_format($tc['revenue']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (empty($topCountries)): ?><tr><td colspan="3" class="px-4 py-8 text-center text-gray-400"><?= $adLang === 'th' ? 'ไม่มีข้อมูล' : 'No data' ?></td></tr><?php endif; ?>
        </tbody></table>
    </div>

    <!-- Payment Methods -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100"><h3 class="font-bold text-gray-800 text-sm flex items-center gap-2"><i class="fas fa-credit-card text-green-500"></i> <?= $adLang === 'th' ? 'ช่องทางชำระเงิน' : 'Payment Methods' ?></h3></div>
        <table class="w-full text-sm"><tbody class="divide-y divide-gray-50">
        <?php foreach ($paymentMethods as $pm): ?>
            <tr class="hover:bg-gray-50"><td class="px-4 py-2 font-medium text-gray-800 capitalize"><?= htmlspecialchars($pm['payment_method'] ?: 'N/A') ?></td><td class="px-4 py-2 text-center text-gray-500"><?= $pm['cnt'] ?> <?= at('orders') ?></td><td class="px-4 py-2 text-right font-bold text-brand-700">฿<?= number_format($pm['revenue']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (empty($paymentMethods)): ?><tr><td colspan="3" class="px-4 py-8 text-center text-gray-400"><?= $adLang === 'th' ? 'ไม่มีข้อมูล' : 'No data' ?></td></tr><?php endif; ?>
        </tbody></table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('revenueChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: '<?= $adLang === "th" ? "รายได้ (฿)" : "Revenue (฿)" ?>',
            data: <?= json_encode($chartRev) ?>,
            borderColor: 'rgb(220, 38, 38)',
            backgroundColor: 'rgba(220, 38, 38, 0.08)',
            borderWidth: 2.5, fill: true, tension: 0.3,
            pointRadius: 3, pointBackgroundColor: '#fff', pointBorderWidth: 2,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { font: { size: 10 }, callback: v => '฿'+v.toLocaleString() }, grid: { color: 'rgba(0,0,0,0.04)' } },
            x: { ticks: { font: { size: 10 }, maxRotation: 45 }, grid: { display: false } }
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
