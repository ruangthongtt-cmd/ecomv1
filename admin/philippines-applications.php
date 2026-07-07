<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
require_once __DIR__ . '/../includes/philippines_helpers.php';

$pageTitle = 'Philippines — Applications';
require_once __DIR__ . '/includes/header.php';

if (!ph_tables_exist()) {
    echo '<div class="p-6 bg-amber-50 border border-amber-300 rounded-xl text-amber-800 m-6">
        Tables not found. Run <code>database_philippines_campaign.sql</code> first.
    </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$adminId = (int) ($_SESSION['admin_id'] ?? 0);
$msg = ''; $msgOk = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $msg = 'Security check failed.'; $msgOk = false;
    } else {
        $act   = $_POST['action'] ?? '';
        $appId = (int) ($_POST['app_id'] ?? 0);
        $note  = trim($_POST['note'] ?? '');

        if ($act === 'approve' && $appId) {
            ph_approve_application($appId, $adminId, $note);
            $msg = 'Application approved.';
        }
        if ($act === 'reject' && $appId) {
            ph_reject_application($appId, $adminId, $note);
            $msg = 'Application rejected.';
        }
        if ($act === 'delete' && $appId) {
            $pdo->prepare("DELETE FROM philippines_applications WHERE id = ?")->execute([$appId]);
            $msg = 'Application deleted.';
        }
    }
}

$statusFilter = $_GET['status'] ?? 'all';
$allowed = ['all', 'pending', 'approved', 'rejected'];
if (!in_array($statusFilter, $allowed, true)) $statusFilter = 'all';

$query = "SELECT * FROM philippines_applications";
$params = [];
if ($statusFilter !== 'all') {
    $query  .= " WHERE status = ?";
    $params[] = $statusFilter;
}
$query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$counts = $pdo->query(
    "SELECT status, COUNT(*) AS n FROM philippines_applications GROUP BY status"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$counts['all'] = array_sum($counts);
?>

<?php if ($msg): ?>
<script>document.addEventListener('DOMContentLoaded', () => swalToast(<?= json_encode($msg) ?>, '<?= $msgOk ? 'success' : 'error' ?>'));</script>
<?php endif; ?>

<div class="p-6 max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Philippines — Applications</h1>
            <p class="text-gray-500 text-sm mt-0.5">Review and approve ambassador applications</p>
        </div>
        <a href="philippines-campaign.php" class="text-sm text-gray-500 hover:text-brand-600 flex items-center gap-1">
            <i class="fas fa-arrow-left"></i> Campaign Settings
        </a>
    </div>

    <!-- Status filter tabs -->
    <div class="flex gap-2 mb-4 flex-wrap">
        <?php
        $tabs = [
            ['status' => 'all',      'label' => 'All',      'color' => 'bg-gray-100 text-gray-700'],
            ['status' => 'pending',  'label' => 'Pending',  'color' => 'bg-amber-100 text-amber-700'],
            ['status' => 'approved', 'label' => 'Approved', 'color' => 'bg-green-100 text-green-700'],
            ['status' => 'rejected', 'label' => 'Rejected', 'color' => 'bg-red-100 text-red-700'],
        ];
        foreach ($tabs as $tab):
            $active = $statusFilter === $tab['status'];
        ?>
        <a href="?status=<?= $tab['status'] ?>"
           class="px-4 py-1.5 rounded-full text-sm font-semibold transition <?= $active ? 'ring-2 ring-offset-1 ring-brand-500 ' . $tab['color'] : $tab['color'] . ' hover:opacity-80' ?>">
            <?= $tab['label'] ?>
            <span class="ml-1 font-bold"><?= $counts[$tab['status']] ?? 0 ?></span>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <?php if (empty($applications)): ?>
        <div class="p-10 text-center text-gray-400">
            <i class="fas fa-inbox text-3xl mb-3"></i>
            <p class="font-medium">No applications found</p>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-xs text-gray-500 uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3 text-left">Applicant</th>
                        <th class="px-4 py-3 text-left">TikTok</th>
                        <th class="px-4 py-3 text-left">City</th>
                        <th class="px-4 py-3 text-left">Contact</th>
                        <th class="px-4 py-3 text-left">Source</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Applied</th>
                        <th class="px-4 py-3 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($applications as $app):
                        $statusCls = match($app['status']) {
                            'approved' => 'bg-green-100 text-green-700',
                            'rejected' => 'bg-red-100 text-red-700',
                            default    => 'bg-amber-100 text-amber-700',
                        };
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-semibold text-gray-800"><?= e($app['name']) ?></td>
                        <td class="px-4 py-3 text-gray-600">@<?= e($app['handle']) ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= e($app['city']) ?></td>
                        <td class="px-4 py-3 text-gray-500 text-xs">
                            <?php if ($app['phone']): ?><div><?= e($app['phone']) ?></div><?php endif; ?>
                            <?php if ($app['email']): ?><div><?= e($app['email']) ?></div><?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-gray-500"><?= e($app['source'] ?? '—') ?></td>
                        <td class="px-4 py-3">
                            <span class="<?= $statusCls ?> px-2 py-0.5 rounded-full text-xs font-bold capitalize"><?= $app['status'] ?></span>
                        </td>
                        <td class="px-4 py-3 text-gray-400 text-xs whitespace-nowrap"><?= date('d M Y', strtotime($app['created_at'])) ?></td>
                        <td class="px-4 py-3">
                            <div class="flex gap-1">
                                <?php if ($app['status'] === 'pending'): ?>
                                <button type="button" onclick="openReview(<?= $app['id'] ?>, 'approve', '<?= e($app['name']) ?>')"
                                        class="px-3 py-1 bg-green-600 hover:bg-green-700 text-white rounded text-xs font-semibold transition">
                                    Approve
                                </button>
                                <button type="button" onclick="openReview(<?= $app['id'] ?>, 'reject', '<?= e($app['name']) ?>')"
                                        class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded text-xs font-semibold transition">
                                    Reject
                                </button>
                                <?php endif; ?>
                                <?php if ($app['message']): ?>
                                <button type="button" onclick="swalSuccess(<?= json_encode('Message: ' . $app['message']) ?>, 'Applicant Message')"
                                        class="px-3 py-1 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded text-xs transition" title="View message">
                                    <i class="fas fa-comment-alt"></i>
                                </button>
                                <?php endif; ?>
                                <form method="POST" onsubmit="return confirm('Delete this application?')" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="app_id" value="<?= (int)$app['id'] ?>">
                                    <button type="submit" class="px-2 py-1 bg-gray-100 hover:bg-red-50 text-red-400 hover:text-red-600 rounded text-xs transition">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Review Modal -->
<div id="review-modal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
        <h3 id="modal-title" class="font-bold text-gray-800 text-lg mb-4"></h3>
        <form method="POST" id="review-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" id="review-action">
            <input type="hidden" name="app_id" id="review-app-id">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Admin note <span class="text-gray-400 font-normal">(optional)</span></label>
                <textarea name="note" rows="3" placeholder="Reason or internal note…"
                          class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-brand-500 outline-none resize-none"></textarea>
            </div>
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="document.getElementById('review-modal').classList.add('hidden')"
                        class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg text-sm hover:bg-gray-50">Cancel</button>
                <button type="submit" id="review-submit"
                        class="px-5 py-2 rounded-lg text-sm font-semibold text-white transition">Confirm</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReview(appId, action, name) {
    document.getElementById('review-app-id').value = appId;
    document.getElementById('review-action').value  = action;
    document.getElementById('modal-title').textContent = (action === 'approve' ? '✅ Approve' : '❌ Reject') + ' — ' + name;
    const btn = document.getElementById('review-submit');
    btn.className = btn.className.replace(/bg-\S+/g, '').trim();
    btn.classList.add(action === 'approve' ? 'bg-green-600' : 'bg-red-500', action === 'approve' ? 'hover:bg-green-700' : 'hover:bg-red-600');
    btn.textContent = action === 'approve' ? 'Approve' : 'Reject';
    document.getElementById('review-modal').classList.remove('hidden');
}
document.getElementById('review-modal').addEventListener('click', function (e) {
    if (e.target === this) this.classList.add('hidden');
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
