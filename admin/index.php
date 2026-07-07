<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$totalProducts   = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();
$totalOrders     = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue    = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$totalCategories = $pdo->query("SELECT COUNT(*) FROM categories WHERE is_active = 1")->fetchColumn();
$pendingOrders   = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$totalCustomers  = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$todayOrders     = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$todayRevenue    = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'")->fetchColumn();
$wholesaleInq    = $pdo->query("SELECT COUNT(*) FROM wholesale_inquiries WHERE status = 'new'")->fetchColumn();
$lowStock        = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock < 10")->fetchColumn();

$recentOrders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 8")->fetchAll();
$topProducts  = $pdo->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.views DESC LIMIT 5")->fetchAll();

$last7 = $pdo->query("SELECT DATE(created_at) as d, COUNT(*) as cnt, COALESCE(SUM(total),0) as rev FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY d")->fetchAll();
$chartLabels  = [];
$chartOrders  = [];
$chartRevenue = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = date('M j', strtotime($date));
    $found = false;
    foreach ($last7 as $row) {
        if ($row['d'] === $date) { $chartOrders[] = (int)$row['cnt']; $chartRevenue[] = (float)$row['rev']; $found = true; break; }
    }
    if (!$found) { $chartOrders[] = 0; $chartRevenue[] = 0; }
}

$ordersByStatus = $pdo->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$topCats = $pdo->query("SELECT c.name, COUNT(oi.id) as sold FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN categories c ON p.category_id = c.id GROUP BY c.id ORDER BY sold DESC LIMIT 5")->fetchAll();
?>

<!-- Stats Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm stat-card transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-11 h-11 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-200">
                <i class="fas fa-shopping-bag text-white"></i>
            </div>
            <div class="text-right">
                <div class="text-2xl font-extrabold text-gray-800"><?= number_format($totalOrders) ?></div>
                <div class="text-xs text-gray-400 font-medium">Total Orders</div>
            </div>
        </div>
        <div class="flex items-center gap-1 text-xs">
            <span class="bg-yellow-100 text-yellow-700 px-1.5 py-0.5 rounded font-medium"><?= $pendingOrders ?> pending</span>
            <span class="text-gray-300">|</span>
            <span class="text-blue-600 font-medium"><?= $todayOrders ?> today</span>
        </div>
    </div>

    <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm stat-card transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-11 h-11 bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg shadow-green-200">
                <i class="fas fa-coins text-white"></i>
            </div>
            <div class="text-right">
                <div class="text-2xl font-extrabold text-gray-800">฿<?= number_format($totalRevenue) ?></div>
                <div class="text-xs text-gray-400 font-medium">Total Revenue</div>
            </div>
        </div>
        <div class="flex items-center gap-1 text-xs">
            <span class="text-green-600 font-medium"><i class="fas fa-arrow-up"></i> ฿<?= number_format($todayRevenue) ?></span>
            <span class="text-gray-400">today</span>
        </div>
    </div>

    <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm stat-card transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-11 h-11 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg shadow-purple-200">
                <i class="fas fa-users text-white"></i>
            </div>
            <div class="text-right">
                <div class="text-2xl font-extrabold text-gray-800"><?= number_format($totalCustomers) ?></div>
                <div class="text-xs text-gray-400 font-medium">Customers</div>
            </div>
        </div>
        <div class="flex items-center gap-1 text-xs">
            <span class="text-purple-600 font-medium"><?= $wholesaleInq ?> wholesale inquiries</span>
        </div>
    </div>

    <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm stat-card transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-11 h-11 bg-gradient-to-br from-orange-500 to-red-500 rounded-xl flex items-center justify-center shadow-lg shadow-orange-200">
                <i class="fas fa-box text-white"></i>
            </div>
            <div class="text-right">
                <div class="text-2xl font-extrabold text-gray-800"><?= number_format($totalProducts) ?></div>
                <div class="text-xs text-gray-400 font-medium">Products</div>
            </div>
        </div>
        <div class="flex items-center gap-1 text-xs">
            <span class="text-gray-500"><?= $totalCategories ?> categories</span>
            <?php if ($lowStock > 0): ?>
            <span class="text-gray-300">|</span>
            <span class="bg-red-100 text-red-600 px-1.5 py-0.5 rounded font-medium"><?= $lowStock ?> low stock</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-gray-800 flex items-center gap-2"><i class="fas fa-chart-line text-blue-500"></i> Revenue & Orders (7 Days)</h3>
        </div>
        <div style="position:relative; height:280px;">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 flex items-center gap-2 mb-4"><i class="fas fa-chart-doughnut text-purple-500"></i> Order Status</h3>
        <div style="position:relative; height:220px;">
            <canvas id="statusChart"></canvas>
        </div>
        <div class="mt-4 space-y-2">
            <?php
            $statusColors = ['pending'=>'yellow','confirmed'=>'blue','processing'=>'indigo','shipped'=>'purple','delivered'=>'green','cancelled'=>'red'];
            foreach ($statusColors as $s => $c):
                $cnt = $ordersByStatus[$s] ?? 0;
                if ($cnt === 0) continue;
            ?>
            <div class="flex items-center justify-between text-xs">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-<?= $c ?>-500"></span> <?= ucfirst($s) ?></span>
                <span class="font-bold text-gray-700"><?= $cnt ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Recent Orders & Top Products -->
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 flex items-center gap-2"><i class="fas fa-clock text-orange-500"></i> Recent Orders</h3>
            <a href="orders.php" class="text-brand-600 text-xs hover:underline font-medium">View All <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
        <div class="divide-y divide-gray-50">
            <?php if (empty($recentOrders)): ?>
            <div class="p-8 text-center text-gray-400 text-sm"><i class="fas fa-inbox text-3xl mb-2 block"></i> No orders yet</div>
            <?php else: ?>
            <?php foreach ($recentOrders as $order): ?>
            <a href="orders.php?view=<?= $order['id'] ?>" class="p-3.5 flex items-center gap-3 hover:bg-gray-50 transition block">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center text-sm
                    <?php echo match($order['status']) {
                        'pending'    => 'bg-yellow-100 text-yellow-600',
                        'confirmed'  => 'bg-blue-100 text-blue-600',
                        'processing' => 'bg-indigo-100 text-indigo-600',
                        'shipped'    => 'bg-purple-100 text-purple-600',
                        'delivered'  => 'bg-green-100 text-green-600',
                        'cancelled'  => 'bg-red-100 text-red-600',
                        default      => 'bg-gray-100 text-gray-600'
                    }; ?>">
                    <i class="fas <?php echo match($order['status']) {
                        'pending'    => 'fa-hourglass-half',
                        'confirmed'  => 'fa-check',
                        'processing' => 'fa-spinner',
                        'shipped'    => 'fa-truck',
                        'delivered'  => 'fa-check-double',
                        'cancelled'  => 'fa-times',
                        default      => 'fa-receipt'
                    }; ?>"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="font-medium text-sm text-gray-800"><?= htmlspecialchars($order['order_number']) ?></div>
                    <div class="text-xs text-gray-400"><?= htmlspecialchars($order['customer_name']) ?> &middot; <?= date('M j, H:i', strtotime($order['created_at'])) ?></div>
                </div>
                <div class="text-right">
                    <div class="font-bold text-sm text-gray-800">฿<?= number_format($order['total']) ?></div>
                    <span class="text-[10px] font-medium <?= $order['payment_status'] === 'paid' ? 'text-green-600' : 'text-gray-400' ?>"><?= ucfirst($order['payment_status']) ?></span>
                </div>
            </a>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 flex items-center gap-2"><i class="fas fa-fire text-red-500"></i> Top Viewed Products</h3>
            <a href="products.php" class="text-brand-600 text-xs hover:underline font-medium">View All <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
        <div class="divide-y divide-gray-50">
            <?php foreach ($topProducts as $i => $tp): ?>
            <div class="p-3.5 flex items-center gap-3 hover:bg-gray-50 transition">
                <div class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center text-xs font-black text-gray-400">#<?= $i + 1 ?></div>
                <div class="flex-1 min-w-0">
                    <div class="font-medium text-sm text-gray-800 truncate"><?= htmlspecialchars($tp['name']) ?></div>
                    <div class="text-xs text-gray-400"><?= htmlspecialchars($tp['cat_name'] ?? '') ?> &middot; ฿<?= number_format($tp['price']) ?></div>
                </div>
                <div class="text-right">
                    <div class="font-bold text-sm text-gray-600"><?= number_format($tp['views']) ?></div>
                    <div class="text-[10px] text-gray-400">views</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Quick Actions & Top Categories -->
<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 flex items-center gap-2 mb-4"><i class="fas fa-bolt text-yellow-500"></i> Quick Actions</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <a href="products.php?action=add" class="bg-gradient-to-br from-brand-50 to-red-100 hover:from-red-100 hover:to-red-200 border border-brand-100 rounded-xl p-4 text-center transition group">
                <div class="w-10 h-10 bg-brand-600 rounded-lg flex items-center justify-center mx-auto mb-2 shadow group-hover:scale-110 transition-transform"><i class="fas fa-plus text-white"></i></div>
                <span class="text-xs font-semibold text-gray-700">Add Product</span>
            </a>
            <a href="orders.php?status=pending" class="bg-gradient-to-br from-yellow-50 to-yellow-100 hover:from-yellow-100 hover:to-yellow-200 border border-yellow-100 rounded-xl p-4 text-center transition group">
                <div class="w-10 h-10 bg-yellow-500 rounded-lg flex items-center justify-center mx-auto mb-2 shadow group-hover:scale-110 transition-transform"><i class="fas fa-clock text-white"></i></div>
                <span class="text-xs font-semibold text-gray-700">Pending</span>
            </a>
            <a href="banners.php" class="bg-gradient-to-br from-blue-50 to-blue-100 hover:from-blue-100 hover:to-blue-200 border border-blue-100 rounded-xl p-4 text-center transition group">
                <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mx-auto mb-2 shadow group-hover:scale-110 transition-transform"><i class="fas fa-images text-white"></i></div>
                <span class="text-xs font-semibold text-gray-700">Banners</span>
            </a>
            <a href="settings.php" class="bg-gradient-to-br from-gray-50 to-gray-100 hover:from-gray-100 hover:to-gray-200 border border-gray-200 rounded-xl p-4 text-center transition group">
                <div class="w-10 h-10 bg-gray-600 rounded-lg flex items-center justify-center mx-auto mb-2 shadow group-hover:scale-110 transition-transform"><i class="fas fa-cog text-white"></i></div>
                <span class="text-xs font-semibold text-gray-700">Settings</span>
            </a>
        </div>
    </div>

    <?php if (!empty($topCats)): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-800 flex items-center gap-2 mb-4"><i class="fas fa-trophy text-yellow-500"></i> Top Selling Categories</h3>
        <div class="space-y-3">
            <?php
            $maxSold = max(array_column($topCats, 'sold'));
            foreach ($topCats as $tc):
                $pct = $maxSold > 0 ? round(($tc['sold'] / $maxSold) * 100) : 0;
            ?>
            <div>
                <div class="flex items-center justify-between text-sm mb-1">
                    <span class="font-medium text-gray-700"><?= htmlspecialchars($tc['name']) ?></span>
                    <span class="text-gray-500 font-bold"><?= number_format($tc['sold']) ?> sold</span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2">
                    <div class="bg-gradient-to-r from-brand-600 to-orange-500 h-2 rounded-full transition-all" style="width: <?= $pct ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Revenue (฿)',
            data: <?= json_encode($chartRevenue) ?>,
            backgroundColor: 'rgba(220, 38, 38, 0.15)',
            borderColor: 'rgb(220, 38, 38)',
            borderWidth: 2,
            borderRadius: 6,
            yAxisID: 'y',
        }, {
            label: 'Orders',
            data: <?= json_encode($chartOrders) ?>,
            type: 'line',
            borderColor: 'rgb(59, 130, 246)',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            borderWidth: 2,
            pointRadius: 4,
            pointBackgroundColor: '#fff',
            pointBorderWidth: 2,
            fill: true,
            tension: 0.3,
            yAxisID: 'y1',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        plugins: { legend: { position: 'top', labels: { usePointStyle: true, padding: 15, font: { size: 11 } } } },
        scales: {
            y:  { beginAtZero: true, position: 'left',  ticks: { font: { size: 10 }, callback: v => '฿' + v.toLocaleString() }, grid: { color: 'rgba(0,0,0,0.04)' } },
            y1: { beginAtZero: true, position: 'right', ticks: { font: { size: 10 }, stepSize: 1 }, grid: { display: false } },
            x:  { ticks: { font: { size: 10 } }, grid: { display: false } }
        }
    }
});

const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: ['Pending','Confirmed','Processing','Shipped','Delivered','Cancelled'],
        datasets: [{
            data: [<?= $ordersByStatus['pending'] ?? 0 ?>,<?= $ordersByStatus['confirmed'] ?? 0 ?>,<?= $ordersByStatus['processing'] ?? 0 ?>,<?= $ordersByStatus['shipped'] ?? 0 ?>,<?= $ordersByStatus['delivered'] ?? 0 ?>,<?= $ordersByStatus['cancelled'] ?? 0 ?>],
            backgroundColor: ['#eab308','#3b82f6','#6366f1','#a855f7','#22c55e','#ef4444'],
            borderWidth: 0,
            cutout: '70%'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
