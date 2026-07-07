<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = at('customers');
require_once __DIR__ . '/includes/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = $adLang === 'th' ? 'การตรวจสอบความปลอดภัยล้มเหลว' : 'Security check failed.';
    } else {
    $postAction = $_POST['form_action'] ?? '';
    if ($postAction === 'toggle') {
        $id = intval($_POST['customer_id']);
        $pdo->prepare("UPDATE customers SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        $message = $adLang === 'th' ? 'อัปเดตสถานะลูกค้าแล้ว' : 'Customer status updated.';
    }
    if ($postAction === 'update_type') {
        $id = intval($_POST['customer_id']);
        $type = $_POST['customer_type'];
        $pdo->prepare("UPDATE customers SET customer_type = ? WHERE id = ?")->execute([$type, $id]);
        $message = $adLang === 'th' ? 'อัปเดตประเภทลูกค้าแล้ว' : 'Customer type updated.';
    }
    }
}

$searchQuery = trim($_GET['q'] ?? '');
$typeFilter  = $_GET['type'] ?? '';

$sql = "SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) as order_count, (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.customer_id = c.id AND o.payment_status = 'paid') as total_spent FROM customers c WHERE 1=1";
$params = [];
if ($searchQuery) { $sql .= " AND (c.first_name LIKE ? OR c.last_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)"; $params = array_fill(0, 4, "%{$searchQuery}%"); }
if ($typeFilter)  { $sql .= " AND c.customer_type = ?"; $params[] = $typeFilter; }
$sql .= " ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$viewCustomer = null;
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([intval($_GET['view'])]);
    $viewCustomer = $stmt->fetch();
    $custOrders = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC");
    $custOrders->execute([$viewCustomer['id']]);
    $custOrders = $custOrders->fetchAll();
}

$typeCounts = $pdo->query("SELECT customer_type, COUNT(*) FROM customers GROUP BY customer_type")->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<?php if ($viewCustomer): ?>
<!-- Customer Detail -->
<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="customers.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left text-lg"></i></a>
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-gradient-to-br from-brand-600 to-orange-500 rounded-xl flex items-center justify-center text-white text-lg font-bold shadow-lg">
                <?= strtoupper(substr($viewCustomer['first_name'], 0, 1)) ?>
            </div>
            <div>
                <h2 class="font-bold text-gray-800"><?= htmlspecialchars($viewCustomer['first_name'] . ' ' . $viewCustomer['last_name']) ?></h2>
                <span class="text-xs px-2 py-0.5 rounded-full font-bold <?= $viewCustomer['customer_type'] === 'wholesale' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' ?>">
                    <?= ucfirst($viewCustomer['customer_type']) ?>
                </span>
            </div>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-5 mb-5">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2"><i class="fas fa-user text-blue-500"></i> <?= $adLang === 'th' ? 'ข้อมูลลูกค้า' : 'Customer Info' ?></h3>
            <div class="text-sm space-y-2 text-gray-600">
                <p class="flex items-center gap-2"><i class="fas fa-envelope text-gray-400 w-5"></i> <?= htmlspecialchars($viewCustomer['email']) ?></p>
                <p class="flex items-center gap-2"><i class="fas fa-phone text-gray-400 w-5"></i> <?= htmlspecialchars($viewCustomer['phone'] ?: '-') ?></p>
                <p class="flex items-center gap-2"><i class="fas fa-globe text-gray-400 w-5"></i> <?= htmlspecialchars($viewCustomer['country'] ?: '-') ?></p>
                <p class="flex items-center gap-2"><i class="fas fa-calendar text-gray-400 w-5"></i> <?= date('M j, Y', strtotime($viewCustomer['created_at'])) ?></p>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 text-sm mb-3 flex items-center gap-2"><i class="fas fa-chart-bar text-green-500"></i> <?= $adLang === 'th' ? 'สถิติ' : 'Stats' ?></h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-blue-50 rounded-xl p-3 text-center">
                    <div class="text-2xl font-black text-blue-700"><?= count($custOrders) ?></div>
                    <div class="text-[10px] text-blue-500 font-medium"><?= at('orders') ?></div>
                </div>
                <div class="bg-green-50 rounded-xl p-3 text-center">
                    <div class="text-2xl font-black text-green-700">฿<?= number_format(array_sum(array_column($custOrders, 'total'))) ?></div>
                    <div class="text-[10px] text-green-500 font-medium"><?= $adLang === 'th' ? 'ยอดใช้จ่าย' : 'Total Spent' ?></div>
                </div>
            </div>
            <form method="POST" class="mt-3">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="update_type">
                <input type="hidden" name="customer_id" value="<?= $viewCustomer['id'] ?>">
                <label class="text-xs font-medium text-gray-500 mb-1 block"><?= $adLang === 'th' ? 'ประเภทลูกค้า' : 'Customer Type' ?></label>
                <div class="flex gap-2">
                    <select name="customer_type" class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">
                        <option value="retail" <?= $viewCustomer['customer_type'] === 'retail' ? 'selected' : '' ?>>Retail</option>
                        <option value="wholesale" <?= $viewCustomer['customer_type'] === 'wholesale' ? 'selected' : '' ?>>Wholesale</option>
                    </select>
                    <button type="submit" class="bg-brand-600 text-white px-3 py-2 rounded-lg text-sm font-medium"><i class="fas fa-save"></i></button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($custOrders)): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100"><h3 class="font-bold text-gray-800 text-sm flex items-center gap-2"><i class="fas fa-shopping-bag text-brand-600"></i> <?= at('orders') ?> (<?= count($custOrders) ?>)</h3></div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b"><tr><th class="text-left px-4 py-2 text-gray-500 font-medium">#</th><th class="text-right px-4 py-2 text-gray-500 font-medium"><?= $adLang === 'th' ? 'ยอดรวม' : 'Total' ?></th><th class="text-center px-4 py-2 text-gray-500 font-medium"><?= $adLang === 'th' ? 'สถานะ' : 'Status' ?></th><th class="text-left px-4 py-2 text-gray-500 font-medium"><?= $adLang === 'th' ? 'วันที่' : 'Date' ?></th></tr></thead>
            <tbody class="divide-y divide-gray-50">
            <?php foreach ($custOrders as $co): ?>
                <tr class="hover:bg-gray-50"><td class="px-4 py-2"><a href="orders.php?view=<?= $co['id'] ?>" class="text-brand-600 font-medium hover:underline"><?= $co['order_number'] ?></a></td><td class="px-4 py-2 text-right font-bold">฿<?= number_format($co['total']) ?></td><td class="px-4 py-2 text-center"><span class="text-xs font-bold"><?= ucfirst($co['status']) ?></span></td><td class="px-4 py-2 text-xs text-gray-400"><?= date('M j, Y', strtotime($co['created_at'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- Customer List -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
    <div class="flex flex-wrap items-center gap-2">
        <a href="customers.php" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= !$typeFilter ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
            <?= at('all') ?> (<?= array_sum($typeCounts) ?>)
        </a>
        <a href="?type=retail" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $typeFilter === 'retail' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
            <i class="fas fa-user mr-1"></i> Retail (<?= $typeCounts['retail'] ?? 0 ?>)
        </a>
        <a href="?type=wholesale" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $typeFilter === 'wholesale' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
            <i class="fas fa-boxes-stacked mr-1"></i> Wholesale (<?= $typeCounts['wholesale'] ?? 0 ?>)
        </a>
    </div>
    <form method="GET" class="relative">
        <?php if ($typeFilter): ?><input type="hidden" name="type" value="<?= htmlspecialchars($typeFilter) ?>"><?php endif; ?>
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="<?= at('search') ?>"
            class="border border-gray-200 rounded-xl pl-9 pr-4 py-2 text-sm w-52 focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
    </form>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-500"><?= at('customers') ?></th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell">Email</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden lg:table-cell"><?= $adLang === 'th' ? 'ประเทศ' : 'Country' ?></th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500"><?= at('orders') ?></th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><?= $adLang === 'th' ? 'ยอดใช้จ่าย' : 'Spent' ?></th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500"><?= $adLang === 'th' ? 'ประเภท' : 'Type' ?></th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500"><?= $adLang === 'th' ? 'จัดการ' : 'Action' ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($customers)): ?>
                <tr><td colspan="7" class="px-4 py-12 text-center text-gray-400"><i class="fas fa-users text-4xl mb-3 block text-gray-300"></i><?= $adLang === 'th' ? 'ไม่พบลูกค้า' : 'No customers found' ?></td></tr>
                <?php else: ?>
                <?php foreach ($customers as $c): ?>
                <tr class="hover:bg-gray-50/50 transition <?= !$c['is_active'] ? 'opacity-50' : '' ?>">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-gradient-to-br from-brand-600 to-orange-500 rounded-lg flex items-center justify-center text-white text-xs font-bold shadow"><?= strtoupper(substr($c['first_name'],0,1) . substr($c['last_name'],0,1)) ?></div>
                            <div>
                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></div>
                                <div class="text-[10px] text-gray-400"><?= htmlspecialchars($c['phone'] ?: '-') ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs hidden md:table-cell"><?= htmlspecialchars($c['email']) ?></td>
                    <td class="px-4 py-3 text-gray-500 text-xs hidden lg:table-cell"><?= htmlspecialchars($c['country'] ?: '-') ?></td>
                    <td class="px-4 py-3 text-center"><span class="bg-gray-100 px-2 py-0.5 rounded-full text-xs font-bold"><?= $c['order_count'] ?></span></td>
                    <td class="px-4 py-3 text-right font-bold text-gray-700 hidden md:table-cell">฿<?= number_format($c['total_spent']) ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold <?= $c['customer_type'] === 'wholesale' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' ?>"><?= ucfirst($c['customer_type']) ?></span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="?view=<?= $c['id'] ?>" class="bg-brand-50 hover:bg-brand-100 text-brand-700 px-3 py-1.5 rounded-lg text-xs font-bold transition"><i class="fas fa-eye mr-1"></i><?= at('view') ?></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
