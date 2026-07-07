<?php
$pageTitle = 'Wholesale Inquiries';
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && csrf_verify($_POST['csrf_token'] ?? '')) {
    $id = intval($_POST['inquiry_id']);
    $status = $_POST['new_status'];
    $pdo->prepare("UPDATE wholesale_inquiries SET status = ? WHERE id = ?")->execute([$status, $id]);
}

$statusFilter = $_GET['status'] ?? '';
$where = "1=1";
$params = [];
if ($statusFilter) {
    $where .= " AND status = ?";
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare("SELECT * FROM wholesale_inquiries WHERE {$where} ORDER BY created_at DESC");
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

$statusCounts = $pdo->query("SELECT status, COUNT(*) FROM wholesale_inquiries GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<div class="flex flex-wrap items-center gap-2 mb-4">
    <a href="wholesale.php" class="px-3 py-1.5 rounded-lg text-sm font-medium transition <?= !$statusFilter ? 'bg-brand-600 text-white' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">All (<?= array_sum($statusCounts) ?>)</a>
    <?php foreach (['new','contacted','negotiating','closed'] as $s): ?>
    <a href="?status=<?= $s ?>" class="px-3 py-1.5 rounded-lg text-sm font-medium transition <?= $statusFilter === $s ? 'bg-brand-600 text-white' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>"><?= ucfirst($s) ?> (<?= $statusCounts[$s] ?? 0 ?>)</a>
    <?php endforeach; ?>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-500">Contact</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell">Company</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden lg:table-cell">Country</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden lg:table-cell">Est. Qty</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500">Status</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell">Date</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($inquiries)): ?>
                <tr><td colspan="7" class="px-4 py-12 text-center text-gray-400"><i class="fas fa-inbox text-2xl mb-2 block"></i> No inquiries</td></tr>
                <?php else: ?>
                <?php foreach ($inquiries as $inq): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800"><?= htmlspecialchars($inq['contact_name']) ?></div>
                        <div class="text-xs text-gray-400"><?= htmlspecialchars($inq['email']) ?></div>
                    </td>
                    <td class="px-4 py-3 text-gray-600 hidden md:table-cell"><?= htmlspecialchars($inq['company_name'] ?: '-') ?></td>
                    <td class="px-4 py-3 text-gray-600 hidden lg:table-cell"><?= htmlspecialchars($inq['country'] ?: '-') ?></td>
                    <td class="px-4 py-3 text-gray-600 hidden lg:table-cell"><?= htmlspecialchars($inq['estimated_quantity'] ?: '-') ?></td>
                    <td class="px-4 py-3 text-center">
                        <form method="POST" class="inline">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="update_status" value="1">
                            <input type="hidden" name="inquiry_id" value="<?= $inq['id'] ?>">
                            <select name="new_status" onchange="this.form.submit()" class="text-xs border rounded px-2 py-1 bg-white
                                <?php echo match($inq['status']) { 'new'=>'border-yellow-300 text-yellow-700', 'contacted'=>'border-blue-300 text-blue-700', 'negotiating'=>'border-purple-300 text-purple-700', 'closed'=>'border-green-300 text-green-700', default=>'' }; ?>">
                                <?php foreach (['new','contacted','negotiating','closed'] as $s): ?>
                                <option value="<?= $s ?>" <?= $inq['status'] == $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-400 hidden md:table-cell"><?= date('M j, Y', strtotime($inq['created_at'])) ?></td>
                    <td class="px-4 py-3 text-right">
                        <button onclick="document.getElementById('detail-<?= $inq['id'] ?>').classList.toggle('hidden')" class="text-brand-600 hover:text-brand-800 text-sm">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
                <tr id="detail-<?= $inq['id'] ?>" class="hidden bg-gray-50">
                    <td colspan="7" class="px-6 py-4 text-sm">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <h4 class="font-medium text-gray-700 mb-1"><i class="fas fa-tags mr-1"></i> Product Interests</h4>
                                <p class="text-gray-500"><?= htmlspecialchars($inq['product_interests'] ?: 'Not specified') ?></p>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-700 mb-1"><i class="fas fa-comment mr-1"></i> Message</h4>
                                <p class="text-gray-500"><?= nl2br(htmlspecialchars($inq['message'] ?: 'No message')) ?></p>
                            </div>
                        </div>
                        <div class="mt-3">
                            <a href="mailto:<?= htmlspecialchars($inq['email']) ?>" class="text-brand-600 hover:text-brand-800 text-sm font-medium">
                                <i class="fas fa-reply mr-1"></i> Reply via Email
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
