<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'จัดการ Campaign รีวิว Google' : 'Google Review Campaigns';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/review_campaign_helpers.php';

$message = '';
$msgOk   = true;

if (!review_campaigns_table_exists()) {
    echo '<div class="bg-amber-50 border border-amber-300 rounded-xl p-6 text-amber-800">
        <i class="fas fa-triangle-exclamation mr-2"></i>
        Table <code>review_campaigns</code> not found. Please run <code>database_review_campaign.sql</code> first.
    </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed.'; $msgOk = false;
    } else {
        $act = $_POST['form_action'] ?? '';

        if ($act === 'save') {
            $data = [
                'slug'                 => preg_replace('/[^a-z0-9\-]/', '-', strtolower(trim($_POST['slug']))),
                'name_th'              => trim($_POST['name_th']),
                'name_en'              => trim($_POST['name_en']),
                'name_cn'              => trim($_POST['name_cn']),
                'gift_label_th'        => trim($_POST['gift_label_th']),
                'gift_label_en'        => trim($_POST['gift_label_en']),
                'gift_label_cn'        => trim($_POST['gift_label_cn']),
                'is_active'            => isset($_POST['is_active']) ? 1 : 0,
                'starts_at'            => $_POST['starts_at'] ?: null,
                'ends_at'              => $_POST['ends_at']   ?: null,
                'estimated_post_rate'  => max(0, min(100, (float) ($_POST['estimated_post_rate'] ?? 50))),
                'claim_code_ttl_hours' => max(1, (int) ($_POST['claim_code_ttl_hours'] ?? 24)),
                'data_capture_mode'    => in_array($_POST['data_capture_mode'] ?? 'both', ['anonymous', 'optional_contact', 'both'], true) ? $_POST['data_capture_mode'] : 'both',
                'customer_questions_enabled' => isset($_POST['customer_questions_enabled']) ? 1 : 0,
                'notify_on_claim'      => isset($_POST['notify_on_claim']) ? 1 : 0,
                'notify_telegram_enabled' => isset($_POST['notify_telegram_enabled']) ? 1 : 0,
            ];
            $id = (int) ($_POST['campaign_id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("UPDATE review_campaigns SET slug=?,name_th=?,name_en=?,name_cn=?,gift_label_th=?,gift_label_en=?,gift_label_cn=?,is_active=?,starts_at=?,ends_at=?,estimated_post_rate=?,claim_code_ttl_hours=?,data_capture_mode=?,customer_questions_enabled=?,notify_on_claim=?,notify_telegram_enabled=? WHERE id=?")
                    ->execute([...array_values($data), $id]);
                $message = $adLang === 'th' ? 'บันทึกแล้ว!' : 'Saved!';
            } else {
                $pdo->prepare("INSERT INTO review_campaigns (slug,name_th,name_en,name_cn,gift_label_th,gift_label_en,gift_label_cn,is_active,starts_at,ends_at,estimated_post_rate,claim_code_ttl_hours,data_capture_mode,customer_questions_enabled,notify_on_claim,notify_telegram_enabled) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute(array_values($data));
                $message = $adLang === 'th' ? 'สร้าง Campaign แล้ว!' : 'Campaign created!';
            }
        }
        if ($act === 'toggle') {
            $pdo->prepare("UPDATE review_campaigns SET is_active = NOT is_active WHERE id = ?")
                ->execute([(int)$_POST['campaign_id']]);
            $message = $adLang === 'th' ? 'เปลี่ยนสถานะแล้ว' : 'Status updated.';
        }
        if ($act === 'delete') {
            $pdo->prepare("DELETE FROM review_campaigns WHERE id = ?")
                ->execute([(int)$_POST['campaign_id']]);
            $message = $adLang === 'th' ? 'ลบแล้ว' : 'Deleted.';
        }
    }
}

$campaigns = $pdo->query("SELECT * FROM review_campaigns ORDER BY id DESC")->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM review_campaigns WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
}
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_GET['edit']) ? 'edit' : 'list');
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>', <?= $msgOk ? 'true' : 'false' ?>));</script>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <h2 class="text-lg font-bold text-gray-800"><i class="fas fa-star text-yellow-400 mr-2"></i><?= $adLang === 'th' ? 'Google Review Campaigns' : 'Google Review Campaigns' ?></h2>
    <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow-lg shadow-red-200">
        <i class="fas fa-plus"></i> <?= $adLang === 'th' ? 'เพิ่ม Campaign' : 'Add Campaign' ?>
    </a>
</div>

<?php if (empty($campaigns)): ?>
<div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
    <i class="fas fa-star text-4xl text-gray-300 mb-3 block"></i>
    <p class="text-gray-400 mb-3"><?= $adLang === 'th' ? 'ยังไม่มี Campaign' : 'No campaigns yet' ?></p>
    <a href="?action=add" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="fas fa-plus mr-1"></i><?= $adLang === 'th' ? 'สร้าง Campaign แรก' : 'Create First Campaign' ?></a>
</div>
<?php else: ?>
<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs uppercase"><tr>
            <th class="px-4 py-3 text-left">ID</th>
            <th class="px-4 py-3 text-left">Slug / ชื่อ</th>
            <th class="px-4 py-3 text-left">ช่วงเวลา</th>
            <th class="px-4 py-3 text-center">สถานะ</th>
            <th class="px-4 py-3 text-right">จัดการ</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-50">
        <?php foreach ($campaigns as $c): ?>
        <tr class="hover:bg-gray-50">
            <td class="px-4 py-3 text-gray-400">#<?= $c['id'] ?></td>
            <td class="px-4 py-3">
                <div class="font-medium text-gray-800"><?= e($c['name_th'] ?: $c['slug']) ?></div>
                <div class="text-xs text-gray-400"><?= e($c['slug']) ?></div>
            </td>
            <td class="px-4 py-3 text-gray-500 text-xs">
                <?= $c['starts_at'] ? date('d/m/Y', strtotime($c['starts_at'])) : '∞' ?> →
                <?= $c['ends_at']   ? date('d/m/Y', strtotime($c['ends_at']))   : '∞' ?>
            </td>
            <td class="px-4 py-3 text-center">
                <form method="post" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="toggle">
                    <input type="hidden" name="campaign_id" value="<?= $c['id'] ?>">
                    <button type="submit" class="text-xs px-2.5 py-1 rounded-full font-medium <?= $c['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
                        <?= $c['is_active'] ? ($adLang === 'th' ? 'เปิด' : 'Active') : ($adLang === 'th' ? 'ปิด' : 'Inactive') ?>
                    </button>
                </form>
            </td>
            <td class="px-4 py-3 text-right">
                <div class="flex items-center justify-end gap-2">
                    <a href="review-campaign-staff.php?campaign_id=<?= $c['id'] ?>" class="text-xs text-purple-600 hover:underline"><i class="fas fa-users mr-1"></i>Staff</a>
                    <a href="review-campaign-feedback.php?campaign_id=<?= $c['id'] ?>" class="text-xs text-blue-600 hover:underline"><i class="fas fa-comment-dots mr-1"></i>Feedback</a>
                    <a href="review-campaign-dashboard.php?campaign_id=<?= $c['id'] ?>" class="text-xs text-green-600 hover:underline"><i class="fas fa-chart-bar mr-1"></i>Dashboard</a>
                    <a href="?edit=<?= $c['id'] ?>" class="text-xs text-amber-600 hover:underline"><i class="fas fa-pen mr-1"></i>Edit</a>
                    <form method="post" class="inline" onsubmit="return confirm('<?= $adLang === 'th' ? 'ลบ Campaign นี้?' : 'Delete this campaign?' ?>')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="delete">
                        <input type="hidden" name="campaign_id" value="<?= $c['id'] ?>">
                        <button type="submit" class="text-xs text-red-500 hover:underline"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php else: ?>
<!-- Add / Edit Form -->
<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="?" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left"></i></a>
        <h2 class="text-lg font-bold text-gray-800"><?= $editRow ? ($adLang === 'th' ? 'แก้ไข Campaign' : 'Edit Campaign') : ($adLang === 'th' ? 'เพิ่ม Campaign' : 'Add Campaign') ?></h2>
    </div>
    <form method="post" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="save">
        <input type="hidden" name="campaign_id" value="<?= (int)($editRow['id'] ?? 0) ?>">

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Slug (URL key)</label>
            <input type="text" name="slug" value="<?= e($editRow['slug'] ?? '') ?>" required
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="google-review-2026">
            <p class="text-xs text-gray-400 mt-1">Used in QR URL: <code>/review/?c=slug&amp;staff=code</code></p>
        </div>

        <div class="grid md:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">ชื่อ (TH)</label>
                <input type="text" name="name_th" value="<?= e($editRow['name_th'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Name (EN)</label>
                <input type="text" name="name_en" value="<?= e($editRow['name_en'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">名称 (CN)</label>
                <input type="text" name="name_cn" value="<?= e($editRow['name_cn'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid md:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">ข้อความของรางวัล (TH)</label>
                <input type="text" name="gift_label_th" value="<?= e($editRow['gift_label_th'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="รับของรางวัลที่เคาน์เตอร์">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Gift label (EN)</label>
                <input type="text" name="gift_label_en" value="<?= e($editRow['gift_label_en'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="Claim your free gift at the counter">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">礼品说明 (CN)</label>
                <input type="text" name="gift_label_cn" value="<?= e($editRow['gift_label_cn'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="在柜台领取免费礼品">
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">เริ่มต้น</label>
                <input type="datetime-local" name="starts_at" value="<?= $editRow['starts_at'] ? date('Y-m-d\TH:i', strtotime($editRow['starts_at'])) : '' ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">สิ้นสุด</label>
                <input type="datetime-local" name="ends_at" value="<?= $editRow['ends_at'] ? date('Y-m-d\TH:i', strtotime($editRow['ends_at'])) : '' ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Estimated post rate (%)</label>
                <input type="number" name="estimated_post_rate" min="0" max="100" step="0.5" value="<?= e($editRow['estimated_post_rate'] ?? '50') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                <p class="text-xs text-gray-400 mt-1">ใช้ประเมิน "Estimated Posted" ถ้าลูกค้าไม่กดยืนยัน</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Claim code TTL (ชั่วโมง)</label>
                <input type="number" name="claim_code_ttl_hours" min="1" max="720" value="<?= e($editRow['claim_code_ttl_hours'] ?? '24') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <div class="border border-sky-100 bg-sky-50/60 rounded-xl p-4 space-y-3">
            <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-database text-sky-600 mr-1"></i> Customer data capture</h3>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data capture mode</label>
                <?php $mode = $editRow['data_capture_mode'] ?? 'both'; ?>
                <select name="data_capture_mode" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">
                    <option value="anonymous" <?= $mode === 'anonymous' ? 'selected' : '' ?>>Anonymous insight only</option>
                    <option value="optional_contact" <?= $mode === 'optional_contact' ? 'selected' : '' ?>>Optional contact only</option>
                    <option value="both" <?= $mode === 'both' ? 'selected' : '' ?>>Anonymous insights + optional contact</option>
                </select>
            </div>
            <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700">
                <input type="checkbox" name="customer_questions_enabled" value="1" <?= (($editRow['customer_questions_enabled'] ?? 1) == 1) ? 'checked' : '' ?> class="w-4 h-4 accent-sky-600">
                Ask quick customer questions in the review flow
            </label>
            <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700">
                <input type="checkbox" name="notify_on_claim" value="1" <?= (($editRow['notify_on_claim'] ?? 1) == 1) ? 'checked' : '' ?> class="w-4 h-4 accent-sky-600">
                Send LINE/Email notification when customer claims gift
            </label>
            <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700">
                <input type="checkbox" name="notify_telegram_enabled" value="1" <?= (($editRow['notify_telegram_enabled'] ?? 0) == 1) ? 'checked' : '' ?> class="w-4 h-4 accent-sky-600">
                Also send Telegram notification for this campaign
            </label>
        </div>

        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= (!empty($editRow['is_active']) || !$editRow) ? 'checked' : '' ?> class="w-4 h-4 accent-brand-600">
            <span class="text-sm text-gray-700"><?= $adLang === 'th' ? 'เปิดใช้งาน' : 'Active' ?></span>
        </label>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl text-sm font-medium transition">
                <i class="fas fa-save mr-1"></i><?= $adLang === 'th' ? 'บันทึก' : 'Save' ?>
            </button>
            <a href="?" class="px-4 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-500 hover:bg-gray-50"><?= $adLang === 'th' ? 'ยกเลิก' : 'Cancel' ?></a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
