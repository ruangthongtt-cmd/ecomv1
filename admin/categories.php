<?php
$pageTitle = 'Categories';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/erp_price_markup.php';
categories_ensure_markup_columns();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
    $postAction = $_POST['form_action'] ?? '';

    if ($postAction === 'save') {
        $name = trim($_POST['name']);
        $name_th = trim($_POST['name_th']);
        $name_cn = trim($_POST['name_cn'] ?? '');
        $slug = trim($_POST['slug']) ?: strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
        $icon = trim($_POST['icon']) ?: 'fa-tag';
        $description = trim($_POST['description']);
        $description_en = trim((string) ($_POST['description_en'] ?? '')) ?: null;
        $description_th = trim((string) ($_POST['description_th'] ?? '')) ?: null;
        $description_cn = trim((string) ($_POST['description_cn'] ?? '')) ?: null;
        $sort_order = intval($_POST['sort_order']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $id = intval($_POST['category_id'] ?? 0);
        $markupUseGlobal = isset($_POST['erp_markup_use_global']) ? 1 : 0;
        $markupMode = erp_normalize_markup_mode($_POST['erp_markup_mode'] ?? 'both');
        $markupPercent = max(0, (float) ($_POST['erp_markup_percent'] ?? 0));
        $markupFixed = max(0, (float) ($_POST['erp_markup_fixed'] ?? 0));
        $markupRound = erp_normalize_round_mode($_POST['erp_markup_round'] ?? 'nearest');

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE categories SET name=?, name_th=?, name_cn=?, slug=?, icon=?, description=?, description_en=?, description_th=?, description_cn=?, sort_order=?, is_active=?, erp_markup_use_global=?, erp_markup_mode=?, erp_markup_percent=?, erp_markup_fixed=?, erp_markup_round=? WHERE id=?");
            $stmt->execute([$name, $name_th, $name_cn, $slug, $icon, $description, $description_en, $description_th, $description_cn, $sort_order, $is_active, $markupUseGlobal, $markupUseGlobal ? null : $markupMode, $markupUseGlobal ? null : $markupPercent, $markupUseGlobal ? null : $markupFixed, $markupUseGlobal ? null : $markupRound, $id]);
            try {
                $recalc = erp_recalculate_product_prices($id);
                $message = 'Category updated! Recalculated ' . number_format($recalc['updated']) . ' product price(s).';
            } catch (Throwable $e) {
                $message = 'Category updated, but price recalculation failed: ' . $e->getMessage();
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name, name_th, name_cn, slug, icon, description, description_en, description_th, description_cn, sort_order, is_active, erp_markup_use_global, erp_markup_mode, erp_markup_percent, erp_markup_fixed, erp_markup_round) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$name, $name_th, $name_cn, $slug, $icon, $description, $description_en, $description_th, $description_cn, $sort_order, $is_active, $markupUseGlobal, $markupUseGlobal ? null : $markupMode, $markupUseGlobal ? null : $markupPercent, $markupUseGlobal ? null : $markupFixed, $markupUseGlobal ? null : $markupRound]);
            $message = 'Category created!';
        }
    }

    if ($postAction === 'delete') {
        $id = intval($_POST['category_id']);
        $pdo->prepare("UPDATE categories SET is_active = 0 WHERE id = ?")->execute([$id]);
        $message = 'Category deactivated.';
    }

    if ($postAction === 'restore') {
        $id = intval($_POST['category_id']);
        $pdo->prepare("UPDATE categories SET is_active = 1 WHERE id = ?")->execute([$id]);
        $message = 'Category restored.';
    }
    }
}

$categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active=1) as product_count FROM categories c ORDER BY c.sort_order")->fetchAll();
$editCat = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $editCat = $stmt->fetch();
}

$markupModes = erp_price_markup_modes();
$roundModes = erp_price_round_modes();
$catUseGlobal = (int) ($editCat['erp_markup_use_global'] ?? 1) === 1;
$catMarkupRules = $editCat ? erp_price_markup_rules_for_category((int) $editCat['id'], $editCat) : erp_global_price_markup_rules();

$popularIcons = [
    'fa-utensils','fa-spa','fa-mobile-screen','fa-pen','fa-puzzle-piece','fa-cookie-bite',
    'fa-heart-pulse','fa-bath','fa-house','fa-bag-shopping','fa-socks','fa-wand-magic-sparkles',
    'fa-broom','fa-screwdriver-wrench','fa-paw','fa-car','fa-leaf','fa-dumbbell',
    'fa-box','fa-gem','fa-glasses','fa-plane','fa-champagne-glasses','fa-scissors',
    'fa-plug','fa-baby','fa-sun','fa-landmark','fa-shirt','fa-briefcase','fa-tag','fa-gift',
    'fa-palette','fa-camera','fa-book','fa-headphones','fa-gamepad','fa-clock','fa-umbrella'
];
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<div class="grid lg:grid-cols-3 gap-6">
    <!-- Form -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 sticky top-20">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center <?= $editCat ? 'bg-blue-100' : 'bg-green-100' ?>">
                    <i class="fas <?= $editCat ? 'fa-edit text-blue-600' : 'fa-plus text-green-600' ?> text-sm"></i>
                </div>
                <?= $editCat ? 'Edit Category' : 'Add Category' ?>
            </h3>
            <form method="POST" class="space-y-4">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="save">
                <?php if ($editCat): ?><input type="hidden" name="category_id" value="<?= $editCat['id'] ?>"><?php endif; ?>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-font text-brand-600 mr-1"></i> Name (EN)</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($editCat['name'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-language text-blue-500 mr-1"></i> Name (TH)</label>
                    <input type="text" name="name_th" value="<?= htmlspecialchars($editCat['name_th'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-language text-red-500 mr-1"></i> Name (中文 CN)</label>
                    <input type="text" name="name_cn" value="<?= htmlspecialchars($editCat['name_cn'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="简体中文名称">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-link text-gray-400 mr-1"></i> Slug</label>
                    <input type="text" name="slug" value="<?= htmlspecialchars($editCat['slug'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" placeholder="auto-generated">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-icons text-purple-500 mr-1"></i> Icon</label>
                    <input type="text" name="icon" id="iconInput" value="<?= htmlspecialchars($editCat['icon'] ?? 'fa-tag') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="fa-tag">
                    <div class="mt-2 flex flex-wrap gap-1.5" id="iconPicker">
                        <?php foreach ($popularIcons as $ic): ?>
                        <button type="button" onclick="document.getElementById('iconInput').value='<?= $ic ?>'; updateIconPreview()"
                            class="w-8 h-8 rounded-lg border border-gray-200 hover:border-brand-600 hover:bg-brand-50 flex items-center justify-center transition text-gray-400 hover:text-brand-600" title="<?= $ic ?>">
                            <i class="fas <?= $ic ?> text-xs"></i>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-2 flex items-center gap-2 text-sm text-gray-500">
                        <span>Preview:</span>
                        <div class="w-9 h-9 bg-brand-600 rounded-lg flex items-center justify-center" id="iconPreviewBox">
                            <i class="fas <?= htmlspecialchars($editCat['icon'] ?? 'fa-tag') ?> text-white" id="iconPreviewIcon"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-align-left text-gray-400 mr-1"></i> <?= at('description_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                    <textarea name="description" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600"><?= htmlspecialchars($editCat['description'] ?? '') ?></textarea>
                    <div class="grid grid-cols-1 gap-2 mt-2">
                        <div>
                            <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('description_label') ?> (<?= at('lang_th') ?>)</label>
                            <textarea name="description_th" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars((string) ($editCat['description_th'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('description_label') ?> (<?= at('lang_en') ?>)</label>
                            <textarea name="description_en" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars((string) ($editCat['description_en'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('description_label') ?> (<?= at('lang_cn') ?>)</label>
                            <textarea name="description_cn" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars((string) ($editCat['description_cn'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-sort text-gray-400 mr-1"></i> Sort Order</label>
                    <input type="number" name="sort_order" value="<?= $editCat['sort_order'] ?? 0 ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm focus:border-brand-600">
                </div>
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" <?= ($editCat['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded text-brand-600">
                    <span><i class="fas fa-eye text-green-500 mr-1"></i> Active</span>
                </label>

                <div class="border-t border-gray-100 pt-4 space-y-3">
                    <h4 class="text-sm font-bold text-gray-800 flex items-center gap-2"><i class="fas fa-percent text-amber-500"></i> ERP price markup</h4>
                    <label class="flex items-start gap-2 text-sm cursor-pointer">
                        <input type="checkbox" name="erp_markup_use_global" value="1" id="catMarkupUseGlobal" <?= $catUseGlobal ? 'checked' : '' ?> class="mt-0.5 rounded text-brand-600" onchange="toggleCatMarkupFields()">
                        <span>ใช้ markup default จาก <a href="erp-status.php" class="text-brand-600 hover:underline">ERP Settings</a></span>
                    </label>
                    <div id="catMarkupFields" class="space-y-2 <?= $catUseGlobal ? 'opacity-50 pointer-events-none' : '' ?>">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Markup mode</label>
                            <select name="erp_markup_mode" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                                <?php foreach ($markupModes as $mk => $ml): ?>
                                <option value="<?= htmlspecialchars($mk) ?>" <?= (($editCat['erp_markup_mode'] ?? 'both') === $mk) ? 'selected' : '' ?>><?= htmlspecialchars($ml) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">+ %</label>
                                <input type="number" name="erp_markup_percent" min="0" step="0.01" value="<?= htmlspecialchars((string) ($editCat['erp_markup_percent'] ?? '0')) ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">+ ฿</label>
                                <input type="number" name="erp_markup_fixed" min="0" step="1" value="<?= htmlspecialchars((string) ($editCat['erp_markup_fixed'] ?? '0')) ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Rounding</label>
                            <select name="erp_markup_round" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                                <?php foreach ($roundModes as $rk => $rl): ?>
                                <option value="<?= htmlspecialchars($rk) ?>" <?= (($editCat['erp_markup_round'] ?? 'nearest') === $rk) ? 'selected' : '' ?>><?= htmlspecialchars($rl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <p class="text-[11px] text-cyan-700 bg-cyan-50 border border-cyan-100 rounded-lg px-2 py-1.5">
                        Preview: ERP ฿100 → ฿<?= number_format(erp_apply_price_markup(100, (int) ($editCat['id'] ?? 0)), 0) ?>
                    </p>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow">
                        <i class="fas fa-save"></i> <?= $editCat ? 'Update' : 'Create' ?>
                    </button>
                    <?php if ($editCat): ?>
                    <a href="categories.php" class="text-gray-500 hover:text-gray-700 px-4 py-2.5 text-sm">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Categories List -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50">
                <span class="text-xs text-gray-500 font-medium"><i class="fas fa-layer-group mr-1"></i> <?= count($categories) ?> categories</span>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50/50 border-b border-gray-200">
                    <tr>
                        <th class="text-left px-4 py-3 font-medium text-gray-500 w-12">#</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Category</th>
                        <th class="text-center px-4 py-3 font-medium text-gray-500 hidden lg:table-cell">Markup</th>
                        <th class="text-center px-4 py-3 font-medium text-gray-500 hidden md:table-cell">Products</th>
                        <th class="text-center px-4 py-3 font-medium text-gray-500">Status</th>
                        <th class="text-right px-4 py-3 font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($categories as $cat): ?>
                    <tr class="hover:bg-gray-50/50 transition <?= !$cat['is_active'] ? 'opacity-50' : '' ?>">
                        <td class="px-4 py-3 text-gray-400 text-xs font-medium"><?= $cat['sort_order'] ?></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-brand-600 rounded-xl flex items-center justify-center shadow">
                                    <i class="fas <?= htmlspecialchars($cat['icon']) ?> text-white text-sm"></i>
                                </div>
                                <div>
                                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($cat['name']) ?></div>
                                    <div class="text-xs text-gray-400"><?= htmlspecialchars($cat['name_th'] ?? '') ?><?= !empty($cat['name_cn']) ? ' · ' . htmlspecialchars($cat['name_cn']) : '' ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-center hidden lg:table-cell">
                            <?php if ((int) ($cat['erp_markup_use_global'] ?? 1) === 1): ?>
                            <span class="text-[10px] bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full">Global</span>
                            <?php else: ?>
                            <span class="text-[10px] bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full" title="<?= htmlspecialchars(erp_price_markup_summary(erp_price_markup_rules_for_category((int) $cat['id'], $cat))) ?>">Custom</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center hidden md:table-cell">
                            <span class="bg-gray-100 px-2.5 py-1 rounded-full text-xs font-bold text-gray-600"><?= $cat['product_count'] ?></span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-block w-2.5 h-2.5 rounded-full <?= $cat['is_active'] ? 'bg-green-500' : 'bg-gray-300' ?> shadow-sm"></span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-0.5">
                                <a href="?edit=<?= $cat['id'] ?>" class="p-2 text-gray-400 hover:text-blue-600 transition" title="Edit"><i class="fas fa-pen-to-square"></i></a>
                                <?php if ($cat['is_active']): ?>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Deactivate this category?')">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="form_action" value="delete">
                                    <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                    <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition" title="Deactivate"><i class="fas fa-trash-alt"></i></button>
                                </form>
                                <?php else: ?>
                                <form method="POST" class="inline">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="form_action" value="restore">
                                    <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                    <button type="submit" class="p-2 text-gray-400 hover:text-green-500 transition" title="Restore"><i class="fas fa-undo"></i></button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function updateIconPreview() {
    const val = document.getElementById('iconInput').value;
    const icon = document.getElementById('iconPreviewIcon');
    icon.className = 'fas ' + val + ' text-white';
}
function toggleCatMarkupFields() {
    const on = document.getElementById('catMarkupUseGlobal');
    const box = document.getElementById('catMarkupFields');
    if (!on || !box) return;
    box.classList.toggle('opacity-50', on.checked);
    box.classList.toggle('pointer-events-none', on.checked);
}
document.getElementById('iconInput').addEventListener('input', updateIconPreview);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
