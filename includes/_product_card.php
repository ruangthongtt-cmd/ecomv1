<?php
$originalPrice = $product['price'] * 1.4;
$hasDeal = !empty($product['deal_qty']) && $product['deal_qty'] > 1;
$discountPct = round((1 - $product['price'] / $originalPrice) * 100);
$dealLabel = $hasDeal ? $product['deal_qty'] . ' for ฿' . number_format($product['deal_price'], 0) : '';
$isPremium = ($product['deal_group_id'] ?? 0) == 5;
$stockQty = isset($product['effective_stock'])
    ? (int) $product['effective_stock']
    : getEffectiveStockForProduct((int) ($product['id'] ?? 0));
$canBuy = !empty($product['is_active']) && $stockQty > 0;
$cardProductName = localized_field($product, 'name');
// Stock bar percentage (cap 0–100, show bar only when low stock < 50)
$maxShowStock = 50;
// "sold %" — invert from remaining stock (Stitch style: shows urgency)
$soldPct = 0;
if ($stockQty >= 0 && $stockQty <= $maxShowStock) {
    $soldPct = $stockQty === 0 ? 100 : max(10, 100 - (int) round($stockQty / $maxShowStock * 100));
}
$showStockBar = $stockQty >= 0 && $stockQty <= $maxShowStock;
?>
<div class="product-card group" data-product-id="<?= $product['id'] ?>">

    <!-- ============ MOBILE CARD (Stitch style, <md) ============ -->
    <div class="md:hidden bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-md transition-shadow duration-200">

        <!-- Image area -->
        <div class="relative aspect-square bg-gray-50 overflow-hidden">
            <?php if (!$canBuy): ?>
            <div class="absolute inset-0 z-[15] bg-white/75 flex items-center justify-center">
                <span class="bg-gray-800 text-white text-xs font-bold px-3 py-1.5 rounded-full shadow"><?= t('out_of_stock') ?></span>
            </div>
            <?php endif; ?>

            <!-- Discount badge — top left -->
            <?php if ($discountPct > 0): ?>
            <span class="absolute top-2 left-2 z-10 bg-brand-600 text-white text-[11px] font-bold px-1.5 py-0.5 rounded">-<?= $discountPct ?>%</span>
            <?php endif; ?>

            <!-- Deal / Premium / custom badge — top right -->
            <?php if ($hasDeal): ?>
            <span class="absolute top-2 right-2 z-10 bg-gold-400 text-red-900 text-[10px] font-bold px-1.5 py-0.5 rounded leading-tight text-center"><?= $product['deal_qty'] ?> for<br>฿<?= number_format($product['deal_price'], 0) ?></span>
            <?php elseif ($isPremium): ?>
            <span class="absolute top-2 right-2 z-10 bg-amber-400 text-white text-[10px] font-bold px-1.5 py-0.5 rounded"><i class="fas fa-crown text-[9px]"></i> PREMIUM</span>
            <?php elseif (!empty($product['badge_text'])): ?>
            <span class="absolute top-2 right-2 z-10 bg-brand-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded"><?= e(localized_field($product, 'badge_text')) ?></span>
            <?php endif; ?>

            <?php if (!empty($product['is_new'])): ?>
            <span class="absolute top-8 left-2 z-10 bg-green-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">NEW</span>
            <?php endif; ?>

            <a href="<?= baseUrl() ?>/product-detail.php?slug=<?= e($product['slug']) ?>" class="block w-full h-full p-3">
                <img src="<?= product_image_for_row($product) ?>" alt="<?= e($cardProductName) ?>"
                     class="w-full h-full object-contain" loading="lazy" decoding="async">
            </a>

            <!-- + Add to cart — bottom right floating button (Stitch) -->
            <?php if ($canBuy): ?>
            <button type="button" onclick="addToCart(<?= $product['id'] ?>)"
                    data-track="add_to_cart" data-track-id="<?= (int) $product['id'] ?>" data-track-value="<?= (float) $product['price'] ?>"
                    class="absolute bottom-2 right-2 z-10 w-8 h-8 bg-white rounded-full border border-gray-200 shadow flex items-center justify-center text-brand-600 hover:bg-brand-600 hover:text-white hover:border-brand-600 transition-colors active:scale-90">
                <i class="fas fa-plus text-[13px] font-bold"></i>
            </button>
            <?php endif; ?>
        </div>

        <!-- Info area -->
        <div class="px-2.5 pt-2 pb-2.5">
            <!-- Price (Stitch: big red, Manrope) -->
            <div class="flex items-baseline gap-1.5">
                <span class="font-manrope font-extrabold text-[18px] text-brand-600 leading-none">฿<?= number_format($product['price'], 0) ?></span>
                <span class="text-[11px] text-gray-400 line-through">฿<?= number_format($originalPrice, 0) ?></span>
            </div>

            <!-- Product name -->
            <a href="<?= baseUrl() ?>/product-detail.php?slug=<?= e($product['slug']) ?>"
               class="block text-[13px] text-gray-800 font-semibold leading-snug line-clamp-2 mt-1 hover:text-brand-600 transition-colors min-h-[2.4em]">
                <?= e($cardProductName) ?>
            </a>

            <!-- Stock progress bar (Stitch: shows "XX% sold") -->
            <?php if ($showStockBar): ?>
            <div class="mt-2">
                <div class="h-1.5 bg-red-100 rounded-full overflow-hidden">
                    <div class="h-full bg-brand-600 rounded-full transition-all" style="width: <?= $soldPct ?>%"></div>
                </div>
                <p class="text-[10px] text-gray-400 mt-0.5"><?= $soldPct ?>% sold</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============ DESKTOP CARD (original Baht Shop style, md+) ============ -->
    <div class="hidden md:block card-frame rounded-2xl p-[3px] bg-gradient-to-b from-red-500 via-red-600 to-red-700 shadow-lg hover:shadow-2xl transition-all duration-300">
        <div class="relative bg-white rounded-[13px] overflow-hidden">

            <!-- Top badges row -->
            <?php if ($discountPct > 0): ?>
            <div class="absolute top-0 left-0 z-20">
                <div class="bg-gradient-to-br from-red-600 to-red-500 text-white pl-2.5 pr-3 py-1.5 rounded-br-2xl shadow-md"
                     style="clip-path: polygon(0 0, 100% 0, 85% 100%, 0 100%);">
                    <span class="text-xl font-black leading-none"><?= $discountPct ?>%</span>
                    <span class="block text-[9px] font-bold tracking-wider -mt-0.5">OFF</span>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($hasDeal): ?>
            <div class="absolute top-0 right-0 z-20">
                <div class="bg-gradient-to-bl from-red-600 to-red-500 text-white px-2.5 py-1.5 rounded-bl-2xl shadow-md text-center"
                     style="clip-path: polygon(0 0, 100% 0, 100% 100%, 15% 100%);">
                    <span class="text-[10px] font-bold block pl-2"><?= $product['deal_qty'] ?> for</span>
                    <span class="text-lg font-black leading-none pl-2">฿<?= number_format($product['deal_price'], 0) ?></span>
                </div>
            </div>
            <?php elseif ($isPremium): ?>
            <div class="absolute top-0 right-0 z-20">
                <div class="bg-gradient-to-bl from-amber-500 to-yellow-500 text-white px-3 py-1.5 rounded-bl-2xl shadow-md text-center">
                    <i class="fas fa-crown text-xs"></i>
                    <span class="text-[10px] font-bold block">PREMIUM</span>
                </div>
            </div>
            <?php elseif (!empty($product['badge_text'])): ?>
            <div class="absolute top-0 right-0 z-20">
                <div class="bg-gradient-to-bl from-red-600 to-red-500 text-white px-3 py-1.5 rounded-bl-2xl shadow-md">
                    <span class="text-[10px] font-bold"><?= e(localized_field($product, 'badge_text')) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($product['is_new'])): ?>
            <div class="absolute top-[4.5rem] left-0 z-20">
                <div class="flex items-center gap-1 px-3 py-1.5 rounded-r-full shadow-lg animate-bounce"
                     style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); box-shadow: 0 4px 15px rgba(16,185,129,0.5);">
                    <i class="fas fa-star text-yellow-300 text-sm"></i>
                    <span class="text-white text-sm font-black tracking-wide">NEW</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Product Image -->
            <div class="relative bg-gradient-to-b from-gray-50 to-white aspect-square flex items-center justify-center p-4 overflow-hidden">
                <?php if (!$canBuy): ?>
                <div class="absolute inset-0 z-[15] bg-white/75 flex items-center justify-center">
                    <span class="bg-gray-800 text-white text-xs font-black px-3 py-1.5 rounded-full shadow-lg"><?= t('out_of_stock') ?></span>
                </div>
                <?php endif; ?>
                <a href="<?= baseUrl() ?>/product-detail.php?slug=<?= e($product['slug']) ?>" class="block w-full h-full">
                    <img src="<?= product_image_for_row($product) ?>" alt="<?= e($cardProductName) ?>"
                         class="product-img w-full h-full object-contain drop-shadow-md" loading="lazy" decoding="async">
                </a>

                <!-- Add to Cart overlay button -->
                <?php if ($canBuy): ?>
                <div class="add-cart-btn absolute bottom-0 left-0 right-0 px-3 pb-3 pt-8 bg-gradient-to-t from-black/40 to-transparent">
                    <button type="button" onclick="addToCart(<?= $product['id'] ?>)"
                            data-track="add_to_cart" data-track-id="<?= (int) $product['id'] ?>" data-track-value="<?= (float) $product['price'] ?>"
                            class="w-full py-2.5 rounded-xl font-bold text-sm flex items-center justify-center gap-2 transition-all shadow-lg active:scale-95"
                            style="background: linear-gradient(180deg, #FFD700 0%, #FFA500 50%, #E8860C 100%); color: #7c2d00; text-shadow: 0 1px 0 rgba(255,255,255,0.3);">
                        <i class="fas fa-cart-shopping text-base"></i>
                        <span><?= t('add_to_cart') ?></span>
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <!-- Product Info -->
            <div class="px-3 pt-2 pb-1">
                <h3>
                    <a href="<?= baseUrl() ?>/product-detail.php?slug=<?= e($product['slug']) ?>"
                       class="text-sm text-gray-800 hover:text-red-600 transition font-semibold line-clamp-2 leading-snug min-h-[2.5em]">
                        <?= e($cardProductName) ?>
                    </a>
                </h3>
            </div>

            <!-- Price Section -->
            <div class="mx-2 mb-2 rounded-xl overflow-hidden">
                <div class="flex items-center justify-between"
                     style="background: linear-gradient(90deg, #E30613 0%, #E30613 60%, #FFD700 100%); padding: 8px 10px;">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-0">
                            <span class="text-white font-black text-xl leading-none price-scale" style="text-shadow: 1px 1px 2px rgba(0,0,0,0.3);">฿<?= number_format($product['price'], 0) ?></span>
                            <span class="text-white/50 text-[10px] line-through ml-1.5 shrink-0">-฿<?= number_format($originalPrice, 0) ?>-</span>
                        </div>
                        <?php if ($hasDeal): ?>
                        <div class="flex items-center gap-1.5 mt-1 bg-yellow-400/20 rounded-md px-1.5 py-0.5 w-fit">
                            <i class="fas fa-tags text-yellow-300 text-sm"></i>
                            <span class="text-yellow-100 text-base font-extrabold"><?= $product['deal_qty'] ?> pcs = ฿<?= number_format($product['deal_price'], 0) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex flex-col items-center ml-2 flex-shrink-0">
                        <?php if ($canBuy): ?>
                        <button type="button" onclick="addToCart(<?= $product['id'] ?>)"
                                data-track="add_to_cart" data-track-id="<?= (int) $product['id'] ?>" data-track-value="<?= (float) $product['price'] ?>"
                                class="w-8 h-8 bg-white hover:bg-yellow-50 text-red-600 rounded-full flex items-center justify-center shadow-md transition-all active:scale-90 hover:scale-110">
                            <i class="fas fa-plus text-sm font-bold"></i>
                        </button>
                        <?php else: ?>
                        <span class="w-8 h-8 bg-white/40 text-white/80 rounded-full flex items-center justify-center text-[10px] font-bold">—</span>
                        <?php endif; ?>
                        <span class="text-white font-extrabold text-base mt-1">1pc</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
