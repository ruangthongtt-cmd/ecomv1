<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'จัดการพนักงาน Campaign' : 'Campaign Staff & QR Codes';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/review_campaign_helpers.php';

$campaignId = (int) ($_GET['campaign_id'] ?? 0);
if ($campaignId <= 0) {
    echo '<div class="bg-amber-50 border border-amber-300 rounded-xl p-6 text-amber-800">Campaign ID is required.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$campaign = rc_get_campaign_by_id($campaignId);
if (!$campaign) {
    echo '<div class="bg-red-50 border border-red-300 rounded-xl p-6 text-red-800">Campaign not found.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Load active branches for dropdown
$branches = function_exists('getActiveStoreLocations') ? getActiveStoreLocations(null) : [];

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed.';
    } else {
        $act = $_POST['form_action'] ?? '';

        if ($act === 'save') {
            $staffCode = preg_replace('/[^a-z0-9\-_]/', '-', strtolower(trim($_POST['staff_code'])));
            $name      = trim($_POST['name']);
            $locId     = (int)$_POST['store_location_id'] ?: null;
            $isActive  = isset($_POST['is_active']) ? 1 : 0;
            $id        = (int)($_POST['staff_id'] ?? 0);

            if ($id > 0) {
                $pdo->prepare("UPDATE review_campaign_staff SET staff_code=?,name=?,store_location_id=?,is_active=? WHERE id=? AND campaign_id=?")
                    ->execute([$staffCode, $name, $locId, $isActive, $id, $campaignId]);
                $message = $adLang === 'th' ? 'บันทึกแล้ว!' : 'Saved!';
            } else {
                $pdo->prepare("INSERT INTO review_campaign_staff (campaign_id,staff_code,name,store_location_id,is_active) VALUES (?,?,?,?,?)")
                    ->execute([$campaignId, $staffCode, $name, $locId, $isActive]);
                $message = $adLang === 'th' ? 'เพิ่มพนักงานแล้ว!' : 'Staff added!';
            }
        }
        if ($act === 'toggle') {
            $pdo->prepare("UPDATE review_campaign_staff SET is_active = NOT is_active WHERE id = ? AND campaign_id = ?")
                ->execute([(int)$_POST['staff_id'], $campaignId]);
            $message = 'Status updated.';
        }
        if ($act === 'delete') {
            $pdo->prepare("DELETE FROM review_campaign_staff WHERE id = ? AND campaign_id = ?")
                ->execute([(int)$_POST['staff_id'], $campaignId]);
            $message = $adLang === 'th' ? 'ลบแล้ว' : 'Deleted.';
        }
    }
}

$staffList = $pdo->prepare("SELECT s.*, sl.name_en AS branch_name FROM review_campaign_staff s LEFT JOIN store_locations sl ON sl.id = s.store_location_id WHERE s.campaign_id = ? ORDER BY s.name ASC");
$staffList->execute([$campaignId]);
$staffList = $staffList->fetchAll();

$editStaff = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM review_campaign_staff WHERE id = ? AND campaign_id = ?");
    $stmt->execute([(int)$_GET['edit'], $campaignId]);
    $editStaff = $stmt->fetch();
}
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_GET['edit']) ? 'edit' : 'list');

$baseReviewUrl = rtrim(baseUrl(), '/') . '/review/?c=' . urlencode($campaign['slug']) . '&staff=';
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<div class="flex items-center gap-2 text-sm text-gray-400 mb-4">
    <a href="review-campaigns.php" class="hover:text-gray-600">Campaigns</a>
    <i class="fas fa-chevron-right text-xs"></i>
    <span class="text-gray-700 font-medium"><?= e($campaign['name_en'] ?: $campaign['slug']) ?></span>
    <i class="fas fa-chevron-right text-xs"></i>
    <span>Staff & QR</span>
</div>

<?php if ($action === 'list'): ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <h2 class="text-lg font-bold text-gray-800"><i class="fas fa-users text-purple-500 mr-2"></i><?= $adLang === 'th' ? 'พนักงาน & QR Code' : 'Staff & QR Codes' ?></h2>
    <a href="?campaign_id=<?= $campaignId ?>&action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2">
        <i class="fas fa-plus"></i> <?= $adLang === 'th' ? 'เพิ่มพนักงาน' : 'Add Staff' ?>
    </a>
</div>

<?php if (empty($staffList)): ?>
<div class="bg-white rounded-xl border border-dashed border-gray-300 p-10 text-center">
    <i class="fas fa-users text-4xl text-gray-300 mb-3 block"></i>
    <p class="text-gray-400 mb-3"><?= $adLang === 'th' ? 'ยังไม่มีพนักงาน' : 'No staff yet' ?></p>
    <a href="?campaign_id=<?= $campaignId ?>&action=add" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-medium">
        <i class="fas fa-plus mr-1"></i><?= $adLang === 'th' ? 'เพิ่มพนักงานคนแรก' : 'Add First Staff' ?>
    </a>
</div>
<?php else: ?>
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
    <?php foreach ($staffList as $s):
        $qrUrl   = $baseReviewUrl . urlencode($s['staff_code']);
        $qrImg   = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($qrUrl);
    ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <div class="flex items-start gap-3 mb-3">
            <img src="<?= $qrImg ?>" alt="QR" class="w-20 h-20 rounded-lg border border-gray-100 flex-shrink-0">
            <div class="min-w-0">
                <div class="font-semibold text-gray-800"><?= e($s['name']) ?></div>
                <div class="text-xs text-gray-400 mt-0.5"><code><?= e($s['staff_code']) ?></code></div>
                <?php if ($s['branch_name']): ?>
                <div class="text-xs text-blue-600 mt-0.5"><i class="fas fa-map-marker-alt mr-1"></i><?= e($s['branch_name']) ?></div>
                <?php endif; ?>
                <span class="inline-block text-[10px] px-2 py-0.5 rounded-full mt-1 <?= $s['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
                    <?= $s['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
            </div>
        </div>
        <div class="bg-gray-50 rounded-lg p-2 mb-3">
            <p class="text-[10px] text-gray-400 mb-1">QR Link</p>
            <p class="text-[11px] text-gray-600 break-all"><?= e($qrUrl) ?></p>
        </div>
        <div class="flex gap-2">
            <a href="<?= $qrImg ?>" target="_blank" download="qr-<?= e($s['staff_code']) ?>.png"
               class="flex-1 text-center text-xs bg-blue-50 text-blue-700 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition">
                <i class="fas fa-download mr-1"></i>QR
            </a>
            <a href="?campaign_id=<?= $campaignId ?>&edit=<?= $s['id'] ?>"
               class="flex-1 text-center text-xs bg-amber-50 text-amber-700 hover:bg-amber-100 px-3 py-1.5 rounded-lg transition">
                <i class="fas fa-pen mr-1"></i>Edit
            </a>
            <form method="post" class="flex-1" onsubmit="return confirm('Delete?')">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="delete">
                <input type="hidden" name="staff_id" value="<?= $s['id'] ?>">
                <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                <button type="submit" class="w-full text-xs bg-red-50 text-red-600 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                    <i class="fas fa-trash"></i>
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php else: ?>
<!-- Add / Edit Staff Form -->
<div class="max-w-lg">
    <div class="flex items-center gap-3 mb-5">
        <a href="?campaign_id=<?= $campaignId ?>" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left"></i></a>
        <h2 class="text-lg font-bold text-gray-800"><?= $editStaff ? 'Edit Staff' : 'Add Staff' ?></h2>
    </div>
    <form method="post" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="save">
        <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
        <input type="hidden" name="staff_id" value="<?= (int)($editStaff['id'] ?? 0) ?>">

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อพนักงาน / Staff name</label>
            <input type="text" name="name" value="<?= e($editStaff['name'] ?? '') ?>" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="Mike">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Staff code (URL-safe)</label>
            <input type="text" name="staff_code" value="<?= e($editStaff['staff_code'] ?? '') ?>" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono" placeholder="mike-pratunam">
            <p class="text-xs text-gray-400 mt-1">ใช้ในลิงก์ QR เช่น <code>/review/?c=<?= e($campaign['slug']) ?>&staff=mike-pratunam</code></p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">สาขาประจำ (ค่าเริ่มต้น)</label>
            <select name="store_location_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                <option value="">— ไม่ระบุสาขา —</option>
                <?php foreach ($branches as $b):
                    $sel = isset($editStaff['store_location_id']) && $editStaff['store_location_id'] == $b['id'] ? 'selected' : '';
                ?>
                <option value="<?= $b['id'] ?>" <?= $sel ?>><?= e($b['name_en'] ?: $b['name_th']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= !isset($editStaff) || !empty($editStaff['is_active']) ? 'checked' : '' ?> class="w-4 h-4 accent-brand-600">
            <span class="text-sm text-gray-700">Active</span>
        </label>
        <div class="flex gap-3">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl text-sm font-medium transition"><i class="fas fa-save mr-1"></i>Save</button>
            <a href="?campaign_id=<?= $campaignId ?>" class="px-4 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-500 hover:bg-gray-50">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
