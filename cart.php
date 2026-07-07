<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('shopping_cart');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $_SESSION['cart_flash'] = 'Security check failed. Please try again.';
        redirect(baseUrl() . '/cart.php');
    }
    if (isset($_POST['update'])) {
        $key = (string) ($_POST['cart_line_key'] ?? $_POST['product_id'] ?? '');
        $r = updateCart($key, (int) $_POST['quantity']);
        if (!empty($r['capped'])) {
            $_SESSION['cart_flash'] = t('stock_qty_adjusted');
        }
    }
    if (isset($_POST['remove'])) {
        $key = (string) ($_POST['cart_line_key'] ?? $_POST['product_id'] ?? '');
        removeFromCart($key);
    }
    if (isset($_POST['clear'])) {
        clearCart();
    }
    redirect(baseUrl() . '/cart.php');
}

syncCartWithStock();
$cartItems = getCartItems();
$cartTotals = calculateCartTotals();
$checkoutHref = isLoggedIn()
    ? baseUrl() . '/checkout.php'
    : baseUrl() . '/login.php?redirect=' . urlencode('checkout.php');
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-6xl mx-auto px-4 py-6 md:py-8">
    <h1 class="font-heading font-bold text-xl md:text-2xl text-gray-800 flex items-center gap-2 mb-6">
        <i class="fas fa-shopping-cart text-brand-500"></i> <?= t('shopping_cart') ?>
        <?php if (!empty($cartItems)): ?>
        <span class="text-sm font-normal text-gray-400">(<?= array_sum(array_column($cartItems, 'cart_qty')) ?> items)</span>
        <?php endif; ?>
    </h1>

    <?php if (!empty($_SESSION['cart_flash'])): ?>
    <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3 text-sm flex items-center gap-2">
        <i class="fas fa-info-circle"></i> <?= e($_SESSION['cart_flash']) ?>
    </div>
    <?php unset($_SESSION['cart_flash']); endif; ?>

    <?php if (empty($cartItems)): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
        <i class="fas fa-shopping-cart text-5xl text-gray-200 mb-4"></i>
        <p class="text-gray-400 font-medium text-lg mb-2"><?= t('empty_cart') ?></p>
        <a href="<?= baseUrl() ?>/products.php" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-lg font-semibold text-sm transition mt-2">
            <i class="fas fa-shopping-bag"></i> <?= t('continue_shopping') ?>
        </a>
    </div>
    <?php else: ?>

    <!-- MOBILE: Select All row -->
    <div class="md:hidden flex items-center gap-3 mb-3 bg-white rounded-xl px-4 py-2.5 border border-gray-100">
        <input type="checkbox" id="cart-select-all" class="w-4 h-4 accent-brand-600 rounded cursor-pointer" checked>
        <label for="cart-select-all" class="text-sm font-semibold text-gray-700 cursor-pointer">Select All</label>
        <span class="ml-auto text-xs text-gray-400" id="cart-selected-count"><?= count($cartItems) ?> selected</span>
    </div>

    <div class="grid md:grid-cols-3 gap-6">
        <!-- Cart Items -->
        <div class="md:col-span-2 space-y-3" id="cart-items-list">
            <?php foreach ($cartItems as $item):
                $qty = $item['cart_qty'] ?? $item['quantity'] ?? 1;
                $lineTotal = $qty * $item['price'];
                $maxStock = (int) ($item['stock'] ?? 0);
                $lineKey = e($item['cart_line_key'] ?? (string) $item['id']);
            ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-3 md:p-4 flex gap-3 md:gap-4 items-start cart-item"
                 data-price="<?= (float) $item['price'] ?>" data-qty="<?= $qty ?>">
                <!-- Mobile checkbox -->
                <input type="checkbox" class="cart-item-check md:hidden mt-1 w-4 h-4 accent-brand-600 rounded cursor-pointer flex-shrink-0" checked>
                <a href="<?= baseUrl() ?>/product-detail.php?slug=<?= e($item['slug']) ?>">
                    <img src="<?= productImage($item['image']) ?>" class="w-16 h-16 md:w-20 md:h-20 rounded-lg object-cover flex-shrink-0" alt="<?= e($item['name']) ?>">
                </a>
                <div class="flex-1 min-w-0">
                    <a href="<?= baseUrl() ?>/product-detail.php?slug=<?= e($item['slug']) ?>" class="font-medium text-sm text-gray-800 hover:text-brand-600 line-clamp-1"><?= e($item['name']) ?></a>
                    <?php if (!empty($item['badge_text'])): ?>
                    <span class="text-[10px] bg-shopee-orange/10 text-shopee-orange font-semibold px-1.5 py-0.5 rounded mt-0.5 inline-block"><i class="fas fa-fire mr-0.5"></i><?= e($item['badge_text']) ?></span>
                    <?php endif; ?>
                    <?php if ($maxStock <= 5 && $maxStock > 0): ?>
                    <p class="text-amber-600 text-[11px] font-semibold mt-1"><i class="fas fa-box-open mr-0.5"></i><?= t('only_left') ?> <?= $maxStock ?></p>
                    <?php endif; ?>
                    <div class="flex items-center gap-3 mt-2">
                        <span class="text-brand-600 font-bold">฿<?= number_format($item['price'], 0) ?></span>
                        <form method="POST" class="flex items-center border border-gray-200 rounded-lg overflow-hidden">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="cart_line_key" value="<?= $lineKey ?>">
                            <button type="submit" name="update" value="1" onclick="this.form.quantity.value = Math.max(1, parseInt(this.form.quantity.value) - 1)" class="w-7 h-7 text-gray-400 hover:bg-gray-100 flex items-center justify-center text-xs"><i class="fas fa-minus"></i></button>
                            <input type="number" name="quantity" value="<?= $qty ?>" min="1" max="<?= max(1, $maxStock) ?>" class="w-10 h-7 text-center text-sm border-x border-gray-200 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" onchange="this.form.submit()">
                            <button type="submit" name="update" value="1" onclick="this.form.quantity.value = parseInt(this.form.quantity.value) + 1" class="w-7 h-7 text-gray-400 hover:bg-gray-100 flex items-center justify-center text-xs"><i class="fas fa-plus"></i></button>
                        </form>
                        <span class="text-sm font-semibold text-gray-800 ml-auto">฿<?= number_format($lineTotal) ?></span>
                    </div>
                </div>
                <form method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="cart_line_key" value="<?= $lineKey ?>">
                    <button type="submit" name="remove" value="1" class="p-1.5 text-gray-300 hover:text-red-500 transition"><i class="fas fa-trash text-sm"></i></button>
                </form>
            </div>
            <?php endforeach; ?>

            <div class="flex justify-between items-center mt-2">
                <a href="<?= baseUrl() ?>/products.php" class="text-brand-600 text-sm font-semibold hover:underline flex items-center gap-1"><i class="fas fa-arrow-left"></i> <?= t('continue_shopping') ?></a>
                <form method="POST"><?php csrf_field(); ?><button type="submit" name="clear" value="1" class="text-red-400 text-xs hover:text-red-600 flex items-center gap-1"><i class="fas fa-trash"></i> Clear All</button></form>
            </div>
        </div>

        <!-- Order Summary (desktop) -->
        <div class="hidden md:block">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sticky top-20">
                <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-receipt text-brand-500"></i> <?= t('order_summary') ?></h3>
                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between text-gray-500"><span><?= t('subtotal') ?></span><span>฿<?= number_format($cartTotals['subtotal']) ?></span></div>
                    <?php if ($cartTotals['savings'] > 0): ?>
                    <div class="flex justify-between text-green-600 bg-green-50 px-2 py-1 rounded-lg">
                        <span class="flex items-center gap-1"><i class="fas fa-tag"></i> <?= t('savings') ?></span>
                        <span class="font-bold">-฿<?= number_format($cartTotals['savings']) ?></span>
                    </div>
                    <?php endif; ?>
                    <hr class="my-1">
                    <div class="flex justify-between font-bold text-lg text-gray-800">
                        <span><?= t('total') ?></span>
                        <span class="text-brand-600">฿<?= number_format($cartTotals['total']) ?></span>
                    </div>
                </div>
                <a href="<?= $checkoutHref ?>" data-track="begin_checkout" class="block w-full bg-brand-600 hover:bg-brand-700 text-white text-center py-3 rounded-xl font-bold mt-4 transition shadow-md">
                    <i class="fas fa-lock mr-1"></i> <?= t('checkout') ?>
                </a>
                <a href="<?= baseUrl() ?>/coupons.php" class="flex items-center justify-center gap-1.5 text-brand-600 text-xs mt-3 hover:underline font-semibold">
                    <i class="fas fa-ticket"></i> <?= t('view_available_coupons') ?>
                </a>
            </div>
        </div>
    </div>

    <!-- MOBILE: Sticky checkout bar -->
    <div class="md:hidden fixed bottom-[58px] left-0 right-0 bg-white border-t border-gray-200 z-40 shadow-[0_-2px_8px_rgba(0,0,0,0.08)] px-4 py-2.5">
        <div class="flex items-center gap-3">
            <div class="flex-1 min-w-0">
                <p class="text-[10px] text-gray-400">Total Payment</p>
                <p class="font-manrope font-extrabold text-lg text-brand-600 leading-tight" id="cart-mobile-total">฿<?= number_format($cartTotals['total']) ?></p>
            </div>
            <a href="<?= $checkoutHref ?>" data-track="begin_checkout"
               class="flex-shrink-0 bg-brand-600 hover:bg-brand-700 text-white px-6 py-3 rounded-xl font-bold text-sm transition shadow-md">
                <i class="fas fa-lock mr-1"></i><?= t('checkout') ?>
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
(function(){
    var allItemData = <?= json_encode(array_map(function($item) {
        return ['price' => (float) $item['price'], 'qty' => (int) ($item['cart_qty'] ?? $item['quantity'] ?? 1)];
    }, $cartItems)) ?>;

    function updateCartMobile(){
        var checks = document.querySelectorAll('.cart-item-check');
        var total = 0; var selected = 0;
        checks.forEach(function(cb, i){
            if(cb.checked){
                total += allItemData[i].price * allItemData[i].qty;
                selected++;
            }
        });
        var el = document.getElementById('cart-mobile-total');
        if(el) el.textContent = '฿' + total.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        var selCount = document.getElementById('cart-selected-count');
        if(selCount) selCount.textContent = selected + ' selected';
    }

    var selectAll = document.getElementById('cart-select-all');
    if(selectAll){
        selectAll.addEventListener('change', function(){
            document.querySelectorAll('.cart-item-check').forEach(function(cb){ cb.checked = selectAll.checked; });
            updateCartMobile();
        });
    }
    document.querySelectorAll('.cart-item-check').forEach(function(cb){
        cb.addEventListener('change', updateCartMobile);
    });
    updateCartMobile();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
