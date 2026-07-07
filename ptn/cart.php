<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/lang.php';

$bc = branchCodePtn();
$pageTitle = t('ptn_cart_page_title');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        // Invalid CSRF — same as before: redirect back
    } else {
        $act = $_POST['action'] ?? '';
        if ($act === 'update') {
            foreach ($_POST['qty'] ?? [] as $key => $q) {
                updateBranchCart($bc, (string) $key, (int) $q);
            }
        } elseif ($act === 'remove') {
            $k = (string) ($_POST['cart_key'] ?? '');
            if ($k !== '') {
                updateBranchCart($bc, $k, 0);
            }
        }
    }
    header('Location: ' . branchPtnStorefrontUrl() . 'cart.php');
    exit;
}

syncBranchCartWithStock($bc);
$items = getBranchCartItems($bc);
$totals = calculateBranchCartTotals($bc);

$ptnHideMainSiteCart = true;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-white border-b border-slate-200 text-slate-800 shadow-sm">
    <div class="max-w-3xl mx-auto px-4 py-4 flex items-center justify-between gap-2">
        <a href="<?= htmlspecialchars(branchPtnStorefrontUrl(), ENT_QUOTES, 'UTF-8') ?>" class="text-slate-600 hover:text-brand-600 text-sm font-medium shrink-0 min-w-0"><i class="fas fa-arrow-left mr-1"></i> <?= e(t('ptn_back_menu')) ?></a>
        <span class="font-bold tracking-wide text-slate-800 text-center flex-1 truncate"><?= e(t('ptn_cart_heading')) ?></span>
        <div class="flex items-center gap-1 shrink-0">
            <?php foreach (['en', 'th', 'cn'] as $lc): ?>
            <a href="<?= htmlspecialchars(langUrl($lc), ENT_QUOTES, 'UTF-8') ?>"
                class="px-1.5 py-0.5 rounded text-[10px] font-bold <?= ($lang === $lc) ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-500 hover:text-brand-600 hover:bg-slate-100' ?>"><?= strtoupper($lc) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="max-w-3xl mx-auto px-4 py-8 bg-slate-50 min-h-[50vh]">
    <?php if (empty($items)): ?>
    <div class="text-center py-12 text-gray-500">
        <p class="mb-4"><?= e(t('ptn_cart_empty')) ?></p>
        <a href="<?= htmlspecialchars(branchPtnStorefrontUrl(), ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-2 text-brand-600 font-semibold"><?= e(t('ptn_go_shopping')) ?></a>
    </div>
    <?php else: ?>
    <form method="POST" class="space-y-4">
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="update">
        <?php foreach ($totals['items'] as $line): ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-md p-4 flex gap-4">
            <div class="w-20 h-20 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0">
                <img src="<?= htmlspecialchars(productImage($line['image'] ?? '', 160), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover">
            </div>
            <div class="flex-1 min-w-0">
                <div class="font-semibold text-gray-800 text-sm"><?= e($line['name']) ?></div>
                <div class="text-brand-600 font-bold mt-1">฿<?= number_format((float) $line['price']) ?> × <?= (int) $line['cart_qty'] ?></div>
                <div class="flex items-center gap-2 mt-2">
                    <input type="number" name="qty[<?= htmlspecialchars($line['cart_line_key'], ENT_QUOTES, 'UTF-8') ?>]" value="<?= (int) $line['cart_qty'] ?>" min="0" class="w-20 border rounded-lg px-2 py-1 text-sm">
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="flex justify-between items-center pt-4 border-t border-gray-200">
            <span class="text-gray-600"><?= e(t('ptn_line_subtotal')) ?></span>
            <span class="text-xl font-bold text-gray-900">฿<?= number_format($totals['total']) ?></span>
        </div>
        <a href="<?= htmlspecialchars(branchPtnStorefrontUrl(), ENT_QUOTES, 'UTF-8') ?>" class="flex w-full items-center justify-center gap-2 border-2 border-brand-500/80 text-brand-700 hover:bg-brand-50 py-3 rounded-2xl font-bold text-sm transition">
            <i class="fas fa-arrow-left"></i> <?= e(t('ptn_go_shopping')) ?>
        </a>
        <div class="flex flex-col sm:flex-row gap-3">
            <button type="submit" class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-900 py-3 rounded-2xl font-bold"><?= e(t('ptn_update_qty')) ?></button>
            <a href="<?= htmlspecialchars(branchPtnStorefrontUrl() . 'checkout.php', ENT_QUOTES, 'UTF-8') ?>" class="flex-1 text-center bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-500 hover:to-brand-600 text-white py-3 rounded-2xl font-bold shadow-lg"><?= e(t('ptn_proceed_checkout')) ?></a>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
