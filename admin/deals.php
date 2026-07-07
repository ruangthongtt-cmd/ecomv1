<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = at('deal_groups');
require_once __DIR__ . '/includes/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = $adLang === 'th' ? 'การตรวจสอบความปลอดภัยล้มเหลว' : 'Security check failed.';
    } else {
    $postAction = $_POST['form_action'] ?? '';
    if ($postAction === 'save') {
        $data = [
            'name'           => trim($_POST['name']),
            'name_en'        => trim((string) ($_POST['name_en'] ?? '')) ?: null,
            'name_th'        => trim($_POST['name_th']) ?: null,
            'name_cn'        => trim((string) ($_POST['name_cn'] ?? '')) ?: null,
            'quantity'       => intval($_POST['quantity']),
            'price'          => floatval($_POST['price']),
            'badge_text'     => trim($_POST['badge_text']),
            'badge_text_en'  => trim((string) ($_POST['badge_text_en'] ?? '')) ?: null,
            'badge_text_th'  => trim((string) ($_POST['badge_text_th'] ?? '')) ?: null,
            'badge_text_cn'  => trim((string) ($_POST['badge_text_cn'] ?? '')) ?: null,
            'badge_color'    => trim($_POST['badge_color']) ?: 'bg-red-600',
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        ];
        $id = intval($_POST['deal_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE deal_groups SET name=?, name_en=?, name_th=?, name_cn=?, quantity=?, price=?, badge_text=?, badge_text_en=?, badge_text_th=?, badge_text_cn=?, badge_color=?, is_active=? WHERE id=?");
            $stmt->execute([...array_values($data), $id]);
            $message = $adLang === 'th' ? 'อัปเดตกลุ่มดีลแล้ว!' : 'Deal group updated!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO deal_groups (name, name_en, name_th, name_cn, quantity, price, badge_text, badge_text_en, badge_text_th, badge_text_cn, badge_color, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute(array_values($data));
            $message = $adLang === 'th' ? 'สร้างกลุ่มดีลแล้ว!' : 'Deal group created!';
        }
    }
    if ($postAction === 'delete') {
        $pdo->prepare("UPDATE deal_groups SET is_active = 0 WHERE id = ?")->execute([intval($_POST['deal_id'])]);
        $message = $adLang === 'th' ? 'ปิดการใช้งานแล้ว' : 'Deal group deactivated.';
    }
    }
}

$deals = $pdo->query("SELECT dg.*, (SELECT COUNT(*) FROM products p WHERE p.deal_group_id = dg.id AND p.is_active = 1) as product_count FROM deal_groups dg ORDER BY dg.quantity")->fetchAll();
$editDeal = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM deal_groups WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $editDeal = $stmt->fetch();
}

$badgeColors = ['bg-red-600','bg-red-700','bg-red-500','bg-red-800','bg-yellow-600','bg-orange-600','bg-green-600','bg-blue-600','bg-purple-600','bg-pink-600'];
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<div class="grid lg:grid-cols-3 gap-6">
    <!-- Form -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 sticky top-20">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center <?= $editDeal ? 'bg-blue-100' : 'bg-green-100' ?>">
                    <i class="fas <?= $editDeal ? 'fa-edit text-blue-600' : 'fa-plus text-green-600' ?> text-sm"></i>
                </div>
                <?= $editDeal ? ($adLang === 'th' ? 'แก้ไขดีล' : 'Edit Deal') : ($adLang === 'th' ? 'เพิ่มดีล' : 'Add Deal') ?>
            </h3>
            <form method="POST" class="space-y-4">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="save">
                <?php if ($editDeal): ?><input type="hidden" name="deal_id" value="<?= $editDeal['id'] ?>"><?php endif; ?>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-font text-brand-600 mr-1"></i> <?= at('name_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($editDeal['name'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="e.g. 3 for 100">
                </div>
                <div class="grid grid-cols-1 gap-2">
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('name_label') ?> (<?= at('lang_th') ?>)</label>
                        <input type="text" name="name_th" value="<?= htmlspecialchars($editDeal['name_th'] ?? '') ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="เช่น 3 ชิ้น 100 ฿">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('name_label') ?> (<?= at('lang_en') ?>)</label>
                        <input type="text" name="name_en" value="<?= htmlspecialchars($editDeal['name_en'] ?? '') ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="e.g. 3 for 100">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('name_label') ?> (<?= at('lang_cn') ?>)</label>
                        <input type="text" name="name_cn" value="<?= htmlspecialchars($editDeal['name_cn'] ?? '') ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="例如 3件100">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-cubes text-purple-500 mr-1"></i> <?= $adLang === 'th' ? 'จำนวน' : 'Qty' ?></label>
                        <input type="number" name="quantity" required min="1" value="<?= $editDeal['quantity'] ?? '' ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-coins text-yellow-500 mr-1"></i> <?= $adLang === 'th' ? 'ราคา (฿)' : 'Price (฿)' ?></label>
                        <input type="number" name="price" required step="0.01" value="<?= $editDeal['price'] ?? '' ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-tag text-orange-500 mr-1"></i> <?= at('badge_text_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                    <input type="text" name="badge_text" value="<?= htmlspecialchars($editDeal['badge_text'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600" placeholder="3 for ฿100">
                    <div class="grid grid-cols-1 gap-2 mt-2">
                        <div>
                            <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('badge_text_label') ?> (<?= at('lang_th') ?>)</label>
                            <input type="text" name="badge_text_th" value="<?= htmlspecialchars($editDeal['badge_text_th'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('badge_text_label') ?> (<?= at('lang_en') ?>)</label>
                            <input type="text" name="badge_text_en" value="<?= htmlspecialchars($editDeal['badge_text_en'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('badge_text_label') ?> (<?= at('lang_cn') ?>)</label>
                            <input type="text" name="badge_text_cn" value="<?= htmlspecialchars($editDeal['badge_text_cn'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-palette text-pink-500 mr-1"></i> Badge Color</label>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach ($badgeColors as $bc): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="badge_color" value="<?= $bc ?>" class="sr-only peer" <?= ($editDeal['badge_color'] ?? 'bg-red-600') === $bc ? 'checked' : '' ?>>
                            <span class="block w-7 h-7 rounded-lg <?= $bc ?> peer-checked:ring-2 peer-checked:ring-offset-1 peer-checked:ring-gray-800 transition"></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" <?= ($editDeal['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded text-brand-600">
                    <span><i class="fas fa-eye text-green-500 mr-1"></i> <?= at('active') ?></span>
                </label>
                <div class="flex gap-2">
                    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow">
                        <i class="fas fa-save"></i> <?= $editDeal ? at('update') : at('create') ?>
                    </button>
                    <?php if ($editDeal): ?><a href="deals.php" class="text-gray-500 hover:text-gray-700 px-4 py-2.5 text-sm"><?= at('cancel') ?></a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Deals List -->
    <div class="lg:col-span-2 space-y-4">
        <?php foreach ($deals as $d): ?>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center gap-4 <?= !$d['is_active'] ? 'opacity-50' : '' ?>">
            <div class="flex items-center gap-4 flex-1">
                <div class="w-14 h-14 <?= htmlspecialchars($d['badge_color']) ?> rounded-xl flex flex-col items-center justify-center text-white shadow-lg">
                    <span class="text-lg font-black leading-none"><?= $d['quantity'] ?></span>
                    <span class="text-[8px] font-bold">PCS</span>
                </div>
                <div>
                    <div class="font-bold text-gray-800"><?= htmlspecialchars($d['name']) ?></div>
                    <div class="text-xs text-gray-400"><?= htmlspecialchars($d['name_th'] ?? '') ?></div>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="<?= htmlspecialchars($d['badge_color']) ?> text-white text-[10px] px-2 py-0.5 rounded-full font-bold"><?= htmlspecialchars($d['badge_text']) ?></span>
                        <span class="text-xs text-gray-400"><i class="fas fa-box mr-1"></i><?= $d['product_count'] ?> <?= $adLang === 'th' ? 'สินค้า' : 'products' ?></span>
                    </div>
                </div>
            </div>
            <div class="text-right">
                <div class="text-xl font-black text-brand-700">฿<?= number_format($d['price']) ?></div>
                <div class="text-[10px] text-gray-400"><?= $d['quantity'] ?> <?= $adLang === 'th' ? 'ชิ้น' : 'pcs' ?> = ฿<?= number_format($d['price']) ?></div>
            </div>
            <div class="flex items-center gap-1 sm:flex-col">
                <a href="?edit=<?= $d['id'] ?>" class="p-2 text-gray-400 hover:text-blue-600 transition" title="Edit"><i class="fas fa-pen-to-square"></i></a>
                <form method="POST" class="inline" onsubmit="return confirmDelete()">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="deal_id" value="<?= $d['id'] ?>">
                    <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition" title="Delete"><i class="fas fa-trash-alt"></i></button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
