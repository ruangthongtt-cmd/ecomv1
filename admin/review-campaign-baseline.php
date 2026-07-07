<?php
/**
 * Admin: record Google review count snapshots per branch.
 * Used to answer "did Google Reviews actually grow from the campaign?"
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'Baseline Snapshots (Google Review)' : 'Google Review Baseline Snapshots';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/review_campaign_helpers.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed.';
    } else {
        $act = $_POST['form_action'] ?? '';
        if ($act === 'save') {
            $locId   = (int)($_POST['store_location_id'] ?? 0);
            $date    = $_POST['snapshot_date'] ?: date('Y-m-d');
            $count   = (int)($_POST['review_count'] ?? 0);
            $rating  = strlen(trim($_POST['avg_rating'] ?? '')) ? (float)$_POST['avg_rating'] : null;
            $notes   = trim($_POST['notes'] ?? '');
            $adminId = (int)($_SESSION['admin_id'] ?? 0);

            if ($locId > 0) {
                $pdo->prepare("INSERT INTO review_campaign_baseline_snapshots (store_location_id, snapshot_date, review_count, avg_rating, notes, recorded_by) VALUES (?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE review_count=VALUES(review_count), avg_rating=VALUES(avg_rating), notes=VALUES(notes), recorded_by=VALUES(recorded_by)")
                    ->execute([$locId, $date, $count, $rating, $notes, $adminId ?: null]);
                $message = $adLang === 'th' ? 'บันทึก Snapshot แล้ว!' : 'Snapshot saved!';
            }
        }
        if ($act === 'delete') {
            $snapId = (int)($_POST['snapshot_id'] ?? 0);
            if ($snapId > 0) {
                $pdo->prepare("DELETE FROM review_campaign_baseline_snapshots WHERE id=?")->execute([$snapId]);
                $message = 'Deleted.';
            }
        }
    }
}

$branches = function_exists('getActiveStoreLocations') ? getActiveStoreLocations(null) : [];
$snapshots = [];
try {
    $snapshots = $pdo->query(
        "SELECT b.*, sl.name_en, sl.name_th
           FROM review_campaign_baseline_snapshots b
           LEFT JOIN store_locations sl ON sl.id = b.store_location_id
          ORDER BY b.snapshot_date DESC, sl.name_en ASC LIMIT 200"
    )->fetchAll();
} catch (PDOException $e) {}
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<div class="grid lg:grid-cols-2 gap-6">
    <!-- Add snapshot -->
    <div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="font-bold text-gray-800 text-base mb-4">
                <i class="fas fa-camera text-sky-500 mr-2"></i><?= $adLang === 'th' ? 'บันทึก Snapshot รีวิว Google' : 'Record Google Review Snapshot' ?>
            </h2>
            <p class="text-xs text-gray-500 mb-4">บันทึกจำนวนรีวิว Google รายสาขา เพื่อเปรียบเทียบก่อน/ระหว่าง/หลัง Campaign</p>
            <form method="post" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="save">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">สาขา / Branch</label>
                    <select name="store_location_id" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm">
                        <option value="">— เลือกสาขา —</option>
                        <?php foreach ($branches as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= e($b['name_en'] ?: $b['name_th']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">วันที่ Snapshot</label>
                        <input type="date" name="snapshot_date" value="<?= date('Y-m-d') ?>" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">จำนวนรีวิว Google</label>
                        <input type="number" name="review_count" min="0" value="" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm" placeholder="1,234">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">คะแนนเฉลี่ย (Google) <span class="text-gray-400 font-normal text-xs">optional</span></label>
                    <input type="number" name="avg_rating" min="1" max="5" step="0.1" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm" placeholder="4.5">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">หมายเหตุ <span class="text-gray-400 font-normal text-xs">optional</span></label>
                    <input type="text" name="notes" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm" placeholder="ก่อน launch campaign / สัปดาห์ที่ 2 ...">
                </div>
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3 rounded-xl text-sm transition shadow-md shadow-red-200 active:scale-95">
                    <i class="fas fa-save mr-2"></i><?= $adLang === 'th' ? 'บันทึก Snapshot' : 'Save Snapshot' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Snapshot history -->
    <div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-history text-gray-400 mr-2"></i><?= $adLang === 'th' ? 'ประวัติ Snapshots' : 'Snapshot History' ?></h3>
            <?php if (empty($snapshots)): ?>
            <p class="text-xs text-gray-400 text-center py-10">No snapshots yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="text-gray-400 uppercase border-b"><tr>
                        <th class="py-2 text-left">วันที่</th>
                        <th class="py-2 text-left">สาขา</th>
                        <th class="py-2 text-right">รีวิว</th>
                        <th class="py-2 text-right">Rating</th>
                        <th class="py-2 text-left">หมายเหตุ</th>
                        <th class="py-2"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-50">
                    <?php foreach ($snapshots as $s): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="py-2 pr-2 text-gray-500"><?= date('d/m/Y', strtotime($s['snapshot_date'])) ?></td>
                        <td class="py-2 pr-2 text-gray-700 truncate max-w-[120px]"><?= e($s['name_en'] ?: $s['name_th'] ?: '—') ?></td>
                        <td class="py-2 text-right font-semibold text-gray-800"><?= number_format((int)$s['review_count']) ?></td>
                        <td class="py-2 text-right text-amber-500"><?= $s['avg_rating'] ? number_format((float)$s['avg_rating'], 1) . '★' : '—' ?></td>
                        <td class="py-2 pl-2 text-gray-400 max-w-[120px] truncate"><?= e($s['notes'] ?? '') ?></td>
                        <td class="py-2">
                            <form method="post" class="inline" onsubmit="return confirm('Delete?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="snapshot_id" value="<?= $s['id'] ?>">
                                <button type="submit" class="text-red-400 hover:text-red-600"><i class="fas fa-trash text-xs"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
