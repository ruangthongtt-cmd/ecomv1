<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'Feedback Tags & Templates' : 'Feedback Tags & Templates';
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

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed.';
    } else {
        $act = $_POST['form_action'] ?? '';
        if ($act === 'save') {
            $data = [
                'sort_order'  => (int)$_POST['sort_order'],
                'tag_key'     => preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($_POST['tag_key']))),
                'label_th'    => trim($_POST['label_th']),
                'label_en'    => trim($_POST['label_en']),
                'label_cn'    => trim($_POST['label_cn']),
                'template_th' => trim($_POST['template_th']),
                'template_en' => trim($_POST['template_en']),
                'template_cn' => trim($_POST['template_cn']),
            ];
            $id = (int)($_POST['feedback_id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("UPDATE review_campaign_feedback SET sort_order=?,tag_key=?,label_th=?,label_en=?,label_cn=?,template_th=?,template_en=?,template_cn=? WHERE id=? AND campaign_id=?")
                    ->execute([...array_values($data), $id, $campaignId]);
                $message = 'Saved!';
            } else {
                $pdo->prepare("INSERT INTO review_campaign_feedback (campaign_id,sort_order,tag_key,label_th,label_en,label_cn,template_th,template_en,template_cn) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$campaignId, ...array_values($data)]);
                $message = 'Tag added!';
            }
        }
        if ($act === 'delete') {
            $pdo->prepare("DELETE FROM review_campaign_feedback WHERE id=? AND campaign_id=?")
                ->execute([(int)$_POST['feedback_id'], $campaignId]);
            $message = 'Deleted.';
        }
    }
}

$tags = $pdo->prepare("SELECT * FROM review_campaign_feedback WHERE campaign_id=? ORDER BY sort_order ASC, id ASC");
$tags->execute([$campaignId]);
$tags = $tags->fetchAll();

$editTag = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM review_campaign_feedback WHERE id=? AND campaign_id=?");
    $stmt->execute([(int)$_GET['edit'], $campaignId]);
    $editTag = $stmt->fetch();
}
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_GET['edit']) ? 'edit' : 'list');
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<div class="flex items-center gap-2 text-sm text-gray-400 mb-4">
    <a href="review-campaigns.php" class="hover:text-gray-600">Campaigns</a>
    <i class="fas fa-chevron-right text-xs"></i>
    <span class="text-gray-700 font-medium"><?= e($campaign['name_en'] ?: $campaign['slug']) ?></span>
    <i class="fas fa-chevron-right text-xs"></i>
    <span>Feedback Tags</span>
</div>

<?php if ($action === 'list'): ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <h2 class="text-lg font-bold text-gray-800"><i class="fas fa-comment-dots text-blue-500 mr-2"></i>Feedback Tags & Review Templates</h2>
    <a href="?campaign_id=<?= $campaignId ?>&action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2">
        <i class="fas fa-plus"></i> Add Tag
    </a>
</div>
<p class="text-sm text-gray-500 mb-4">Placeholders in templates: <code class="bg-gray-100 px-1 rounded">{branch}</code> <code class="bg-gray-100 px-1 rounded">{staff}</code> <code class="bg-gray-100 px-1 rounded">{tags}</code></p>

<?php if (empty($tags)): ?>
<div class="bg-white rounded-xl border border-dashed border-gray-300 p-10 text-center">
    <i class="fas fa-comment-dots text-4xl text-gray-300 mb-3 block"></i>
    <p class="text-gray-400 mb-3">No feedback tags yet.</p>
</div>
<?php else: ?>
<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs uppercase"><tr>
            <th class="px-4 py-3 text-left">Order</th>
            <th class="px-4 py-3 text-left">Key</th>
            <th class="px-4 py-3 text-left">Label (TH / EN / CN)</th>
            <th class="px-4 py-3 text-left">Template preview</th>
            <th class="px-4 py-3 text-right">Actions</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-50">
        <?php foreach ($tags as $t): ?>
        <tr class="hover:bg-gray-50">
            <td class="px-4 py-3 text-gray-400"><?= (int)$t['sort_order'] ?></td>
            <td class="px-4 py-3 font-mono text-xs text-gray-600"><?= e($t['tag_key']) ?></td>
            <td class="px-4 py-3">
                <div><?= e($t['label_th']) ?></div>
                <div class="text-gray-400 text-xs"><?= e($t['label_en']) ?></div>
            </td>
            <td class="px-4 py-3 text-xs text-gray-500 max-w-xs truncate"><?= e($t['template_th'] ?: $t['template_en'] ?: '') ?></td>
            <td class="px-4 py-3 text-right">
                <div class="flex items-center justify-end gap-2">
                    <a href="?campaign_id=<?= $campaignId ?>&edit=<?= $t['id'] ?>" class="text-xs text-amber-600 hover:underline"><i class="fas fa-pen mr-1"></i>Edit</a>
                    <form method="post" class="inline" onsubmit="return confirm('Delete tag?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="delete">
                        <input type="hidden" name="feedback_id" value="<?= $t['id'] ?>">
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
<!-- Add / Edit Tag Form -->
<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="?campaign_id=<?= $campaignId ?>" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left"></i></a>
        <h2 class="text-lg font-bold text-gray-800"><?= $editTag ? 'Edit Feedback Tag' : 'Add Feedback Tag' ?></h2>
    </div>
    <form method="post" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="save">
        <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
        <input type="hidden" name="feedback_id" value="<?= (int)($editTag['id'] ?? 0) ?>">

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sort order</label>
                <input type="number" name="sort_order" value="<?= e($editTag['sort_order'] ?? count($tags) * 10) ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tag key</label>
                <input type="text" name="tag_key" value="<?= e($editTag['tag_key'] ?? '') ?>" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono" placeholder="price">
            </div>
        </div>

        <div class="grid md:grid-cols-3 gap-3">
            <div><label class="block text-xs font-medium text-gray-500 mb-1">Label (TH)</label>
                <input type="text" name="label_th" value="<?= e($editTag['label_th'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="ราคาถูก"></div>
            <div><label class="block text-xs font-medium text-gray-500 mb-1">Label (EN)</label>
                <input type="text" name="label_en" value="<?= e($editTag['label_en'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="Great value"></div>
            <div><label class="block text-xs font-medium text-gray-500 mb-1">Label (CN)</label>
                <input type="text" name="label_cn" value="<?= e($editTag['label_cn'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="价格实惠"></div>
        </div>

        <p class="text-xs text-gray-500">Placeholders: <code class="bg-gray-100 px-1 rounded">{branch}</code> <code class="bg-gray-100 px-1 rounded">{staff}</code> <code class="bg-gray-100 px-1 rounded">{tags}</code></p>

        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Template (TH)</label>
            <textarea name="template_th" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="ร้าน {branch} สินค้าหลากหลาย ราคาถูก 100 บาท..."><?= e($editTag['template_th'] ?? '') ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Template (EN)</label>
            <textarea name="template_en" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="{branch} store has amazing variety..."><?= e($editTag['template_en'] ?? '') ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Template (CN)</label>
            <textarea name="template_cn" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="{branch}店商品种类丰富..."><?= e($editTag['template_cn'] ?? '') ?></textarea>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl text-sm font-medium transition"><i class="fas fa-save mr-1"></i>Save</button>
            <a href="?campaign_id=<?= $campaignId ?>" class="px-4 py-2.5 border border-gray-200 rounded-xl text-sm text-gray-500 hover:bg-gray-50">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
