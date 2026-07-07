<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'Customer Survey Campaign' : 'Customer Survey Campaign';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/survey_helpers.php';

$message = '';
$msgOk = true;

if (!survey_tables_exist()) {
    echo '<div class="bg-amber-50 border border-amber-300 rounded-xl p-6 text-amber-800">
        <i class="fas fa-triangle-exclamation mr-2"></i>
        Tables not found. Please run <code>database_survey.sql</code> first.
    </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed.';
        $msgOk = false;
    } else {
        $act = $_POST['form_action'] ?? '';
        if ($act === 'save') {
            $rewardType = $_POST['reward_type'] ?? 'claim_code';
            if (!in_array($rewardType, ['none', 'claim_code', 'coupon_code'], true)) $rewardType = 'claim_code';
            $data = [
                'slug' => preg_replace('/[^a-z0-9\-]/', '-', strtolower(trim($_POST['slug'] ?? ''))),
                'name_th' => trim($_POST['name_th'] ?? ''),
                'name_en' => trim($_POST['name_en'] ?? ''),
                'name_cn' => trim($_POST['name_cn'] ?? ''),
                'reward_type' => $rewardType,
                'reward_label_th' => trim($_POST['reward_label_th'] ?? ''),
                'reward_label_en' => trim($_POST['reward_label_en'] ?? ''),
                'reward_label_cn' => trim($_POST['reward_label_cn'] ?? ''),
                'coupon_code' => trim($_POST['coupon_code'] ?? ''),
                'claim_code_ttl_hours' => max(1, (int)($_POST['claim_code_ttl_hours'] ?? 24)),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'starts_at' => $_POST['starts_at'] ?: null,
                'ends_at' => $_POST['ends_at'] ?: null,
            ];
            $id = (int)($_POST['campaign_id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("UPDATE survey_campaigns SET slug=?, name_th=?, name_en=?, name_cn=?, reward_type=?, reward_label_th=?, reward_label_en=?, reward_label_cn=?, coupon_code=?, claim_code_ttl_hours=?, is_active=?, starts_at=?, ends_at=? WHERE id=?")
                    ->execute([...array_values($data), $id]);
                $message = $adLang === 'th' ? 'บันทึก Campaign แล้ว' : 'Campaign saved.';
            } else {
                $pdo->prepare("INSERT INTO survey_campaigns (slug, name_th, name_en, name_cn, reward_type, reward_label_th, reward_label_en, reward_label_cn, coupon_code, claim_code_ttl_hours, is_active, starts_at, ends_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute(array_values($data));
                $message = $adLang === 'th' ? 'สร้าง Campaign แล้ว' : 'Campaign created.';
            }
        }
        if ($act === 'toggle') {
            $pdo->prepare("UPDATE survey_campaigns SET is_active = NOT is_active WHERE id = ?")->execute([(int)$_POST['campaign_id']]);
            $message = $adLang === 'th' ? 'เปลี่ยนสถานะแล้ว' : 'Status updated.';
        }
        if ($act === 'delete') {
            $pdo->prepare("DELETE FROM survey_campaigns WHERE id = ?")->execute([(int)$_POST['campaign_id']]);
            $message = $adLang === 'th' ? 'ลบแล้ว' : 'Deleted.';
        }
    }
}

$campaigns = $pdo->query("SELECT * FROM survey_campaigns ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$editRow = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM survey_campaigns WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
}
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_GET['edit']) ? 'edit' : 'list');
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>', '<?= $msgOk ? 'success' : 'error' ?>'));</script>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
        <h2 class="text-lg font-bold text-gray-800"><i class="fas fa-clipboard-question text-brand-600 mr-2"></i>Customer Survey Campaigns</h2>
        <p class="text-xs text-gray-400 mt-1">QR survey for customer experience, shipping, live shopping, and tourist insight data.</p>
    </div>
    <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow-lg shadow-red-200">
        <i class="fas fa-plus"></i> Add Campaign
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
            <tr>
                <th class="px-4 py-3 text-left">Campaign</th>
                <th class="px-4 py-3 text-left">Survey URL</th>
                <th class="px-4 py-3 text-left">Reward</th>
                <th class="px-4 py-3 text-center">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            <?php foreach ($campaigns as $c):
                $url = rtrim(baseUrl(), '/') . '/survey/?c=' . rawurlencode($c['slug']);
                $qr = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=' . urlencode($url);
            ?>
            <tr class="hover:bg-gray-50 align-top">
                <td class="px-4 py-3">
                    <div class="font-bold text-gray-800"><?= e($c['name_en'] ?: $c['slug']) ?></div>
                    <div class="text-xs text-gray-400"><?= e($c['slug']) ?></div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        <?= $c['starts_at'] ? date('d/m/Y', strtotime($c['starts_at'])) : '∞' ?> →
                        <?= $c['ends_at'] ? date('d/m/Y', strtotime($c['ends_at'])) : '∞' ?>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <a href="<?= e($url) ?>" target="_blank" class="text-xs text-blue-600 hover:underline break-all"><?= e($url) ?></a>
                    <div><a href="<?= e($qr) ?>" target="_blank" class="text-[11px] text-gray-400 hover:text-gray-600">Open QR</a></div>
                </td>
                <td class="px-4 py-3 text-xs text-gray-600">
                    <span class="font-semibold"><?= e($c['reward_type']) ?></span>
                    <?php if ($c['coupon_code']): ?><span class="block text-gray-400"><?= e($c['coupon_code']) ?></span><?php endif; ?>
                </td>
                <td class="px-4 py-3 text-center">
                    <form method="post" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="toggle">
                        <input type="hidden" name="campaign_id" value="<?= (int)$c['id'] ?>">
                        <button type="submit" class="text-xs px-2.5 py-1 rounded-full font-medium <?= $c['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
                            <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
                        </button>
                    </form>
                </td>
                <td class="px-4 py-3 text-right">
                    <div class="flex justify-end gap-2">
                        <a href="survey-dashboard.php?campaign_id=<?= (int)$c['id'] ?>" class="text-xs text-green-600 hover:underline"><i class="fas fa-chart-bar mr-1"></i>Dashboard</a>
                        <a href="survey-responses.php?campaign_id=<?= (int)$c['id'] ?>" class="text-xs text-purple-600 hover:underline"><i class="fas fa-list mr-1"></i>Responses</a>
                        <a href="?edit=<?= (int)$c['id'] ?>" class="text-xs text-amber-600 hover:underline"><i class="fas fa-pen mr-1"></i>Edit</a>
                        <form method="post" class="inline" onsubmit="return confirmDelete('Delete this survey campaign?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="campaign_id" value="<?= (int)$c['id'] ?>">
                            <button class="text-xs text-red-500 hover:underline" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($campaigns)): ?>
            <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">No survey campaigns yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php else: ?>
<?php
$rewardType = $editRow['reward_type'] ?? 'claim_code';
?>
<div class="max-w-3xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="survey-campaigns.php" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left"></i></a>
        <h2 class="text-lg font-bold text-gray-800"><?= $editRow ? 'Edit Survey Campaign' : 'Add Survey Campaign' ?></h2>
    </div>
    <form method="post" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="save">
        <input type="hidden" name="campaign_id" value="<?= (int)($editRow['id'] ?? 0) ?>">

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Slug (URL key)</label>
            <input name="slug" value="<?= e($editRow['slug'] ?? 'customer-experience-survey-2026') ?>" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            <p class="text-xs text-gray-400 mt-1">Used in QR URL: <code>/survey/?c=slug</code></p>
        </div>

        <div class="grid md:grid-cols-3 gap-3">
            <div><label class="block text-xs font-medium text-gray-500 mb-1">Name TH</label><input name="name_th" value="<?= e($editRow['name_th'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
            <div><label class="block text-xs font-medium text-gray-500 mb-1">Name EN</label><input name="name_en" value="<?= e($editRow['name_en'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
            <div><label class="block text-xs font-medium text-gray-500 mb-1">Name CN</label><input name="name_cn" value="<?= e($editRow['name_cn'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
        </div>

        <div class="border border-amber-100 bg-amber-50/60 rounded-xl p-4 space-y-3">
            <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-gift text-amber-500 mr-1"></i>Reward after survey</h3>
            <div class="grid md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Reward type</label>
                    <select name="reward_type" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">
                        <option value="none" <?= $rewardType === 'none' ? 'selected' : '' ?>>No reward</option>
                        <option value="claim_code" <?= $rewardType === 'claim_code' ? 'selected' : '' ?>>Claim code at counter</option>
                        <option value="coupon_code" <?= $rewardType === 'coupon_code' ? 'selected' : '' ?>>Coupon code</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Coupon code</label>
                    <input name="coupon_code" value="<?= e($editRow['coupon_code'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="SURVEY10">
                </div>
            </div>
            <div class="grid md:grid-cols-3 gap-3">
                <div><label class="block text-xs font-medium text-gray-500 mb-1">Reward label TH</label><input name="reward_label_th" value="<?= e($editRow['reward_label_th'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-medium text-gray-500 mb-1">Reward label EN</label><input name="reward_label_en" value="<?= e($editRow['reward_label_en'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-xs font-medium text-gray-500 mb-1">Reward label CN</label><input name="reward_label_cn" value="<?= e($editRow['reward_label_cn'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Claim code TTL (hours)</label>
                <input type="number" name="claim_code_ttl_hours" min="1" max="720" value="<?= e($editRow['claim_code_ttl_hours'] ?? '24') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-3">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Start</label><input type="datetime-local" name="starts_at" value="<?= !empty($editRow['starts_at']) ? date('Y-m-d\TH:i', strtotime($editRow['starts_at'])) : '' ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">End</label><input type="datetime-local" name="ends_at" value="<?= !empty($editRow['ends_at']) ? date('Y-m-d\TH:i', strtotime($editRow['ends_at'])) : '' ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_active" value="1" <?= (!empty($editRow['is_active']) || !$editRow) ? 'checked' : '' ?> class="w-4 h-4 accent-brand-600">
            Active
        </label>

        <div class="flex gap-3 pt-2">
            <button class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl text-sm font-medium transition" type="submit">
                <i class="fas fa-save mr-1"></i>Save
            </button>
            <a href="survey-campaigns.php" class="px-4 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-500 hover:bg-gray-50">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
