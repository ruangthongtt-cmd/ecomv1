<?php
if (!function_exists('branchPtnStorefrontUrl')) {
    require_once __DIR__ . '/functions.php';
}
$ptnHideMainSiteCart = !empty($ptnHideMainSiteCart);
$cartHref = $ptnHideMainSiteCart ? branchPtnStorefrontUrl() . 'cart.php' : baseUrl() . '/cart.php';
$cartNavActive = $ptnHideMainSiteCart
    ? (strpos($_SERVER['PHP_SELF'] ?? '', '/ptn/cart.php') !== false)
    : (basename($_SERVER['PHP_SELF']) === 'cart.php');
$cartBadgeCount = $ptnHideMainSiteCart ? (int) getBranchCartCount(branchCodePtn()) : (int) getCartCount();
$selfPhp = $_SERVER['PHP_SELF'] ?? '';
$isMainHome = basename($selfPhp) === 'index.php' && strpos($selfPhp, '/ptn/') === false;
$isProducts = basename($selfPhp) === 'products.php' && strpos($selfPhp, '/ptn/') === false;
$isAccount  = in_array(basename($selfPhp), ['account.php', 'login.php', 'register.php']);
// "Deals" tab — active on products with deal filter
$isDeals = $isProducts && !empty($_GET['deal']);
?>
<!-- Mobile Bottom Navigation (Stitch style) -->
<nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 z-50 shadow-[0_-1px_6px_rgba(0,0,0,0.08)]">
    <div class="flex items-stretch h-[58px]">

        <!-- Home -->
        <a href="<?= baseUrl() ?>/" class="flex-1 flex flex-col items-center justify-center gap-0.5 pt-1 pb-0.5 transition-colors <?= $isMainHome ? 'text-brand-600' : 'text-gray-400 active:text-brand-600' ?>">
            <i class="fas fa-home text-[20px] leading-none"></i>
            <span class="text-[10px] font-semibold font-heading mt-0.5"><?= t('home') ?></span>
            <?php if ($isMainHome): ?>
            <span class="absolute bottom-0 w-8 h-[3px] bg-brand-600 rounded-full"></span>
            <?php endif; ?>
        </a>

        <!-- Categories -->
        <a href="<?= baseUrl() ?>/products.php" class="flex-1 flex flex-col items-center justify-center gap-0.5 pt-1 pb-0.5 transition-colors relative <?= ($isProducts && !$isDeals) ? 'text-brand-600' : 'text-gray-400 active:text-brand-600' ?>">
            <i class="fas fa-th text-[20px] leading-none"></i>
            <span class="text-[10px] font-semibold font-heading mt-0.5"><?= t('categories') ?></span>
            <?php if ($isProducts && !$isDeals): ?>
            <span class="absolute bottom-0 w-8 h-[3px] bg-brand-600 rounded-full"></span>
            <?php endif; ?>
        </a>

        <!-- Deals (Mix & Match highlight) -->
        <a href="<?= baseUrl() ?>/products.php?deal=1" class="flex-1 flex flex-col items-center justify-center gap-0.5 pt-1 pb-0.5 transition-colors relative <?= $isDeals ? 'text-brand-600' : 'text-gray-400 active:text-brand-600' ?>">
            <span class="relative">
                <i class="fas fa-fire text-[20px] leading-none <?= $isDeals ? 'text-brand-600' : 'text-orange-400' ?>"></i>
            </span>
            <span class="text-[10px] font-semibold font-heading mt-0.5">Deals</span>
            <?php if ($isDeals): ?>
            <span class="absolute bottom-0 w-8 h-[3px] bg-brand-600 rounded-full"></span>
            <?php endif; ?>
        </a>

        <!-- Cart -->
        <a href="<?= htmlspecialchars($cartHref, ENT_QUOTES, 'UTF-8') ?>" class="flex-1 flex flex-col items-center justify-center gap-0.5 pt-1 pb-0.5 transition-colors relative <?= $cartNavActive ? 'text-brand-600' : 'text-gray-400 active:text-brand-600' ?>">
            <span class="relative">
                <i class="fas fa-shopping-cart text-[20px] leading-none"></i>
                <span class="cart-badge absolute -top-2 -right-2.5 min-w-[16px] h-4 px-0.5 bg-brand-600 text-white text-[9px] font-bold rounded-full <?= $cartBadgeCount > 0 ? 'flex' : 'hidden' ?> items-center justify-center"><?= $cartBadgeCount > 99 ? '99+' : (string) (int) $cartBadgeCount ?></span>
            </span>
            <span class="text-[10px] font-semibold font-heading mt-0.5"><?= t('cart') ?></span>
            <?php if ($cartNavActive): ?>
            <span class="absolute bottom-0 w-8 h-[3px] bg-brand-600 rounded-full"></span>
            <?php endif; ?>
        </a>

        <!-- Account -->
        <a href="<?= baseUrl() ?>/<?= isLoggedIn() ? 'account.php' : 'login.php' ?>" class="flex-1 flex flex-col items-center justify-center gap-0.5 pt-1 pb-0.5 transition-colors relative <?= $isAccount ? 'text-brand-600' : 'text-gray-400 active:text-brand-600' ?>">
            <i class="fas fa-user text-[20px] leading-none"></i>
            <span class="text-[10px] font-semibold font-heading mt-0.5"><?= t('account') ?></span>
            <?php if ($isAccount): ?>
            <span class="absolute bottom-0 w-8 h-[3px] bg-brand-600 rounded-full"></span>
            <?php endif; ?>
        </a>

    </div>
</nav>
