<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('home');

$categories = getCategories(true);
$dealGroups = getDealGroups();
$featuredProducts = getFeaturedProducts(8);
$newProducts = getNewProducts(8);

/** Mix & match ฿100: show 2 / 3 / 4 / 5 pcs in that order (matches deal_groups.quantity + price 100). */
$homeMixDealBlocks = [];
$mixQtyOrder = [2, 3, 4, 5];
$mixDealIds = [];
foreach ($mixQtyOrder as $targetQty) {
    foreach ($dealGroups as $dg) {
        if ((int) $dg['quantity'] !== $targetQty) {
            continue;
        }
        if (abs((float) $dg['price'] - 100.0) > 0.005) {
            continue;
        }
        $mixDealIds[] = (int) $dg['id'];
        break;
    }
}
$homeDealProductBatch = getProductsByDealBatch(array_merge($mixDealIds, [5]), 8);
foreach ($mixQtyOrder as $targetQty) {
    foreach ($dealGroups as $dg) {
        if ((int) $dg['quantity'] !== $targetQty) {
            continue;
        }
        if (abs((float) $dg['price'] - 100.0) > 0.005) {
            continue;
        }
        $dgId = (int) $dg['id'];
        $prods = $homeDealProductBatch[$dgId] ?? [];
        if ($prods === []) {
            break;
        }
        $homeMixDealBlocks[] = [
            'deal_id'   => $dgId,
            'quantity'  => $targetQty,
            'name_th'   => trim((string) ($dg['name_th'] ?? '')),
            'name'      => trim(localized_field($dg, 'name')),
            'badge'     => trim(localized_field($dg, 'badge_text')),
            'products'  => $prods,
        ];
        break;
    }
}

$premiumProducts = $homeDealProductBatch[5] ?? [];

$homeBannerGrouped = getActiveBannersGrouped();
$heroBanners = $homeBannerGrouped['hero'] ?? [];
$promoBanners = array_values(array_filter($homeBannerGrouped['promo'] ?? [], static function (array $b): bool {
    return trim((string) ($b['image_url'] ?? '')) !== '';
}));
$homeBannerFilter = static function (array $b): bool {
    return trim((string) ($b['image_url'] ?? '')) !== '';
};
$topBanners = array_values(array_filter($homeBannerGrouped['top'] ?? [], $homeBannerFilter));
$middleBanners = array_values(array_filter($homeBannerGrouped['middle'] ?? [], $homeBannerFilter));
$bottomBanners = array_values(array_filter($homeBannerGrouped['bottom'] ?? [], $homeBannerFilter));
$availableCoupons = getAvailableCoupons();

$homePosts = posts_table_exists() ? getPublishedPosts(null, 4, 0) : [];

$homeProductLists = [&$featuredProducts, &$newProducts, &$premiumProducts];
foreach ($homeMixDealBlocks as &$mixBlock) {
    $homeProductLists[] = &$mixBlock['products'];
}
unset($mixBlock);
$homeStockIds = [];
foreach ($homeProductLists as $plist) {
    foreach ($plist as $p) {
        $homeStockIds[] = (int) ($p['id'] ?? 0);
    }
}
$homeStockMap = batchEffectiveStockForProducts($homeStockIds);
foreach ($homeProductLists as &$plist) {
    applyBatchStockToProducts($plist, $homeStockMap);
}
unset($plist);

$homeCategoryProductThumbs = !empty($categories)
    ? batch_category_product_thumbs(array_column(array_slice($categories, 0, 8), 'id'))
    : [];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero + E-Brochure — card stack (Stitch mobile style on all breakpoints) -->
<?php $brochureCtaImgEarly = brochure_home_cta_visible() ? brochure_home_cta_image_url() : ''; ?>
<div class="home-promo-stack">
<section class="relative overflow-hidden home-promo-card home-promo-card--hero" id="hero-slider">
    <div class="hero-slides relative w-full overflow-hidden touch-pan-y">
        <div class="hero-slides-track flex h-full transition-transform duration-300 ease-out md:transform-none md:block" id="hero-slides-track">
        <?php if (!empty($heroBanners)): ?>
            <?php foreach ($heroBanners as $bi => $banner):
                $bannerTitle = localized_field($banner, 'title');
                $bannerLink = trim((string) ($banner['link_url'] ?? ''));
                $hasImage = trim((string) ($banner['image_url'] ?? '')) !== '';
                $slideTag = ($hasImage && $bannerLink !== '') ? 'a' : 'div';
            ?>
            <<?= $slideTag ?>
                <?php if ($slideTag === 'a'): ?>href="<?= e($bannerLink) ?>"<?php endif; ?>
                class="hero-slide flex-shrink-0 w-full h-full relative md:absolute md:inset-0 md:w-auto transition-opacity duration-700 block <?= $bi === 0 ? 'opacity-100 active' : 'opacity-0' ?><?= $slideTag === 'a' ? ' cursor-pointer' : '' ?>"
                <?= !$hasImage ? 'style="background-color: ' . e($banner['bg_color'] ?: '#dc2626') . '"' : '' ?>>
                <?php if ($hasImage): ?>
                <img src="<?= e(storefront_asset_src($banner['image_url'])) ?>" alt="<?= e($bannerTitle) ?>"
                     class="hero-banner-img absolute inset-0 w-full h-full" width="1200" height="420"<?= $bi === 0 ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"' ?>>
                <?php endif; ?>
            </<?= $slideTag ?>>
            <?php endforeach; ?>
        <?php else: ?>
            <!-- Fallback: default slide when no banners in DB -->
            <div class="hero-slide flex-shrink-0 w-full h-full relative md:absolute md:inset-0 md:w-auto flex items-end md:items-center transition-opacity duration-700 opacity-100 active bg-gradient-to-br from-brand-700 to-brand-600 pb-8 md:pb-0">
                <div class="max-w-7xl mx-auto px-4 md:px-8 w-full">
                    <div class="grid md:grid-cols-2 gap-4 items-center">
                        <div class="text-white">
                            <div class="inline-block bg-gold-500 text-gray-900 text-[10px] font-bold px-2 py-0.5 rounded-full mb-2 animate-pulse">MIX & MATCH DEAL</div>
                            <h1 class="font-heading font-black text-2xl md:text-5xl leading-tight mb-2">
                                <?= t('hero_title') ?>
                                <span class="text-gold-400 block text-3xl md:text-6xl">฿100</span>
                            </h1>
                            <p class="text-white/80 text-xs md:text-base mb-3"><?= t('hero_subtitle') ?></p>
                            <a href="<?= baseUrl() ?>/products.php" class="inline-flex items-center gap-2 bg-white text-brand-600 hover:bg-gray-100 px-5 py-2 md:px-6 md:py-2.5 rounded-lg font-bold text-xs md:text-sm transition shadow-md">
                                <i class="fas fa-shopping-bag"></i> <?= t('shop_now') ?>
                            </a>
                        </div>
                        <div class="hidden md:flex justify-center gap-3">
                            <div class="bg-white/10 backdrop-blur rounded-xl p-5 text-center text-white transform rotate-3 hover:rotate-0 transition">
                                <div class="text-4xl font-black text-gold-400">3</div>
                                <div class="text-sm font-bold"><?= t('pieces') ?></div>
                                <div class="text-2xl font-black mt-1">฿100</div>
                            </div>
                            <div class="bg-white/10 backdrop-blur rounded-xl p-5 text-center text-white transform -rotate-2 hover:rotate-0 transition mt-6">
                                <div class="text-4xl font-black text-gold-400">5</div>
                                <div class="text-sm font-bold"><?= t('pieces') ?></div>
                                <div class="text-2xl font-black mt-1">฿100</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        </div><!-- hero-slides-track -->
    </div>

    <!-- Slider Controls (dots always; arrows only if > 1 banner) -->
    <?php if (count($heroBanners) > 1): ?>
    <div class="absolute bottom-2.5 left-1/2 -translate-x-1/2 flex gap-1.5 z-10">
        <?php for ($di = 0; $di < count($heroBanners); $di++): ?>
        <button class="slider-dot w-6 h-1.5 rounded-full <?= $di === 0 ? 'bg-white/90' : 'bg-white/35' ?> transition" data-slide="<?= $di ?>"></button>
        <?php endfor; ?>
    </div>
    <button class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 hidden md:flex bg-white/20 hover:bg-white/40 text-white rounded-full items-center justify-center transition z-10" id="slider-prev"><i class="fas fa-chevron-left text-sm"></i></button>
    <button class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 hidden md:flex bg-white/20 hover:bg-white/40 text-white rounded-full items-center justify-center transition z-10" id="slider-next"><i class="fas fa-chevron-right text-sm"></i></button>
    <?php endif; ?>
</section>

<!-- E-Brochure CTA -->
<?php if (brochure_home_cta_visible()): ?>
<?php $brochureCtaImg = $brochureCtaImgEarly !== '' ? $brochureCtaImgEarly : brochure_home_cta_image_url(); ?>
<?php if ($brochureCtaImg): ?>
<section class="brochure-home-cta-section">
    <a href="<?= baseUrl() ?>/brochure.php" class="brochure-home-cta block">
        <img src="<?= e(storefront_asset_src($brochureCtaImg)) ?>" alt="<?= e(brochure_home_cta_title()) ?>" class="brochure-home-cta__img w-full block" loading="lazy" decoding="async" width="1200" height="340">
    </a>
</section>
<?php else: ?>
<section class="brochure-home-cta-section brochure-home-cta-section--fallback">
    <a href="<?= baseUrl() ?>/brochure.php" class="brochure-home-cta brochure-home-cta--pill group relative flex overflow-hidden rounded-xl bg-gradient-to-r from-brand-700 via-brand-600 to-[#ff2a2a] px-3 py-2.5 md:px-4 md:py-3 shadow-sm ring-1 ring-black/5">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,149,0,0.32),transparent_28%)]"></div>
            <div class="relative z-10 flex flex-1 items-center gap-3 min-w-0">
                <div class="relative z-10 flex h-9 w-9 md:h-10 md:w-10 flex-shrink-0 items-center justify-center rounded-xl bg-white/12 text-gold-400 ring-1 ring-white/15">
                    <i class="fas fa-book-open text-base md:text-lg"></i>
                </div>
                <div class="min-w-0">
                    <p class="brochure-home-cta__title font-heading text-xs md:text-sm font-extrabold text-white leading-tight"><?= e(brochure_home_cta_title()) ?></p>
                    <p class="brochure-home-cta__subtitle text-[10px] md:text-xs text-white/80 truncate hidden sm:block"><?= e(brochure_home_cta_subtitle()) ?></p>
                </div>
            </div>
            <div class="relative z-10 ml-2 flex flex-shrink-0 items-center gap-1 rounded-full bg-white px-2.5 py-1.5 text-[11px] md:text-xs font-extrabold text-brand-700 shadow-sm transition group-hover:bg-gold-400 group-hover:text-gray-900">
                <?= t('brochure_cta_open') ?> <i class="fas fa-chevron-right text-[9px]"></i>
            </div>
        </a>
</section>
<?php endif; ?>
<?php endif; ?>
</div><!-- /.home-promo-stack -->

<!-- Deal Quick Links - Red bar -->
<section class="bg-brand-600 border-b-4 border-brand-800">
    <div class="max-w-7xl mx-auto px-4 py-2.5 flex items-center gap-2 overflow-x-auto scrollbar-hide text-sm">
        <span class="text-white flex-shrink-0 font-bold"><i class="fas fa-fire text-gold-400 mr-1"></i> DEALS:</span>
        <?php foreach ($dealGroups as $dg): ?>
        <a href="<?= baseUrl() ?>/products.php?deal=<?= $dg['id'] ?>" class="flex-shrink-0 bg-white hover:bg-gold-400 hover:text-gray-900 text-brand-700 px-3 py-1 rounded-full font-bold transition text-xs shadow-sm">
            <?= e(localized_field($dg, 'badge_text')) ?>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- MOBILE: Daily Gold Deals — full section with product scroll (Stitch) -->
<?php
$cdEndHour = (int) date('G') >= 20 ? strtotime('tomorrow midnight') + 8 * 3600 : strtotime('today') + 20 * 3600;
// Use featuredProducts for the deal cards (already loaded + stock applied)
$dealCardProducts = array_slice($featuredProducts, 0, 8);
?>
<div class="md:hidden bg-white border-b border-gray-100 pb-3">
    <!-- Section header -->
    <div class="flex items-center justify-between px-4 pt-4 pb-2">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 bg-brand-600 rounded-lg flex items-center justify-center shadow-sm">
                <i class="fas fa-bolt text-gold-400 text-sm"></i>
            </div>
            <div>
                <p class="font-heading font-extrabold text-sm text-gray-900 leading-tight">Daily Gold Deals</p>
                <div class="flex items-center gap-1 mt-0.5">
                    <span class="text-[10px] text-gray-400">ENDS IN</span>
                    <span id="deal-countdown" class="font-manrope font-extrabold text-xs text-brand-600 tabular-nums">00:00:00</span>
                </div>
            </div>
        </div>
        <a href="<?= baseUrl() ?>/products.php?sort=newest" class="text-brand-600 text-xs font-semibold flex items-center gap-0.5">
            View All <i class="fas fa-chevron-right text-[9px]"></i>
        </a>
    </div>

    <!-- Horizontal product scroll (Stitch card style) -->
    <?php if (!empty($dealCardProducts)): ?>
    <div class="flex gap-2.5 overflow-x-auto scrollbar-hide px-4 snap-x snap-mandatory pb-1">
        <?php foreach ($dealCardProducts as $dcProd):
            $dcOrigPrice = $dcProd['price'] * 1.4;
            $dcDisc = round((1 - $dcProd['price'] / $dcOrigPrice) * 100);
            $dcStock = isset($dcProd['effective_stock']) ? (int) $dcProd['effective_stock'] : 0;
            $maxRef = 50;
            $soldPct = $dcStock > 0 ? max(10, 100 - min(100, (int) round($dcStock / $maxRef * 100))) : 95;
            $dcName = localized_field($dcProd, 'name');
        ?>
        <div class="flex-shrink-0 snap-start w-[140px] bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <!-- Image -->
            <div class="relative aspect-square bg-gray-50">
                <?php if ($dcDisc > 0): ?>
                <span class="absolute top-1.5 left-1.5 z-10 bg-brand-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">-<?= $dcDisc ?>%</span>
                <?php endif; ?>
                <a href="<?= baseUrl() ?>/product-detail.php?slug=<?= e($dcProd['slug']) ?>">
                    <img src="<?= product_image_for_row($dcProd) ?>" alt="<?= e($dcName) ?>"
                         class="w-full h-full object-contain p-2" loading="lazy" decoding="async">
                </a>
                <?php if ($dcStock > 0): ?>
                <button type="button" onclick="addToCart(<?= (int) $dcProd['id'] ?>)"
                        class="absolute bottom-1.5 right-1.5 z-10 w-7 h-7 bg-white rounded-full border border-gray-200 shadow-sm flex items-center justify-center text-brand-600 hover:bg-brand-600 hover:text-white transition-colors active:scale-90">
                    <i class="fas fa-plus text-[11px] font-bold"></i>
                </button>
                <?php endif; ?>
            </div>
            <!-- Info -->
            <div class="px-2 pt-1.5 pb-2">
                <div class="font-manrope font-extrabold text-[15px] text-brand-600 leading-none">฿<?= number_format($dcProd['price'], 0) ?></div>
                <div class="text-[10px] text-gray-400 line-through mt-0.5">฿<?= number_format($dcOrigPrice, 0) ?></div>
                <p class="text-[11px] text-gray-700 leading-tight mt-1 line-clamp-2 min-h-[2.4em]"><?= e($dcName) ?></p>
                <!-- Stock bar -->
                <div class="mt-1.5">
                    <div class="h-1.5 bg-red-100 rounded-full overflow-hidden">
                        <div class="h-full bg-brand-600 rounded-full" style="width: <?= $soldPct ?>%"></div>
                    </div>
                    <p class="text-[9px] text-gray-400 mt-0.5"><?= $soldPct ?>% sold</p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<script>
(function(){
    var endTs = <?= $cdEndHour ?> * 1000;
    function pad(n){return String(n).padStart(2,'0');}
    function tick(){
        var now = Date.now();
        var diff = Math.max(0, Math.floor((endTs - now) / 1000));
        var h = Math.floor(diff / 3600);
        var m = Math.floor((diff % 3600) / 60);
        var s = diff % 60;
        var el = document.getElementById('deal-countdown');
        if (el) el.textContent = pad(h) + ':' + pad(m) + ':' + pad(s);
    }
    tick();
    setInterval(tick, 1000);
})();
</script>

<!-- MOBILE: 4-col Category Grid (Stitch) -->
<?php if (!empty($categories)): ?>
<div class="md:hidden bg-white px-3 pt-4 pb-2 border-b border-gray-100">
    <div class="flex items-center justify-between mb-3">
        <h2 class="font-heading font-bold text-sm text-gray-900"><?= t('home_categories_heading') ?></h2>
        <a href="<?= baseUrl() ?>/products.php" class="text-brand-600 text-xs font-semibold flex items-center gap-0.5"><?= t('view_all') ?> <i class="fas fa-chevron-right text-[9px]"></i></a>
    </div>
    <div class="grid grid-cols-4 gap-2">
        <?php foreach (array_slice($categories, 0, 8) as $cat):
            $catName = category_display_name($cat);
            $catIcon = trim((string) ($cat['icon'] ?? '')) ?: 'fas fa-tag';
            $catProductImg = $homeCategoryProductThumbs[(int) $cat['id']] ?? '';
        ?>
        <a href="<?= baseUrl() ?>/products.php?category=<?= (int) $cat['id'] ?>"
           class="flex flex-col items-center gap-1.5 p-2 rounded-xl hover:bg-red-50 active:bg-red-100 transition-colors">
            <div class="category-thumb<?= $catProductImg !== '' ? ' category-thumb--product' : ' category-thumb--icon' ?>">
                <?php if ($catProductImg !== ''): ?>
                <img src="<?= e(productImage($catProductImg, 200)) ?>" alt="<?= e($catName) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                <i class="<?= htmlspecialchars($catIcon) ?> text-brand-600 text-xl"></i>
                <?php endif; ?>
            </div>
            <span class="text-[10px] text-gray-700 font-medium text-center leading-tight line-clamp-2"><?= e($catName) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- MOBILE: Flash Store + Vouchers 2-col promo cards (Stitch) -->
<div class="md:hidden grid grid-cols-2 gap-3 px-3 py-3 bg-white border-b border-gray-100">
    <!-- Flash Store -->
    <a href="<?= baseUrl() ?>/products.php?sort=popular"
       class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#E30613] to-[#7f0000] text-white p-3.5 flex flex-col justify-between min-h-[80px] shadow-sm active:opacity-90 transition-opacity">
        <div>
            <p class="font-heading font-extrabold text-sm leading-tight">Flash</p>
            <p class="font-heading font-extrabold text-sm leading-tight text-gold-400">Store</p>
        </div>
        <p class="text-[10px] text-white/80 mt-1">Top sellers daily</p>
        <i class="fas fa-bolt absolute right-3 bottom-2 text-3xl text-white/10"></i>
    </a>
    <!-- Vouchers / Coupons -->
    <a href="<?= baseUrl() ?>/coupons.php"
       class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white p-3.5 flex flex-col justify-between min-h-[80px] shadow-sm active:opacity-90 transition-opacity">
        <div>
            <p class="font-heading font-extrabold text-sm leading-tight">My</p>
            <p class="font-heading font-extrabold text-sm leading-tight">Vouchers</p>
        </div>
        <p class="text-[10px] text-white/80 mt-1">Claim & save</p>
        <i class="fas fa-ticket absolute right-3 bottom-2 text-3xl text-white/10"></i>
    </a>
</div>

<?php
if ($topBanners !== []) {
    $slot = 'top';
    $slotBanners = $topBanners;
    $headingKey = 'home_banner_top_title';
    $sectionClass = 'py-4 md:py-5 bg-white border-b border-gray-100';
    require __DIR__ . '/includes/_home_position_banner_slider.php';
}
?>

<?php if (!empty($availableCoupons)): ?>
<?php include __DIR__ . '/includes/_home_coupons_section.php'; ?>
<?php endif; ?>

<?php if (!empty($promoBanners)): ?>
<!-- Home promotion slider (position=promo in Admin → Banners) -->
<section class="py-5 md:py-6 bg-gray-50 border-y border-gray-100" aria-labelledby="home-promo-heading">
    <div class="max-w-7xl mx-auto px-4">
        <h2 id="home-promo-heading" class="font-heading font-black text-base md:text-lg text-gray-900 mb-3"><?= e(t('home_promo_title')) ?></h2>
        <div id="home-promo-slider" class="relative rounded-2xl overflow-hidden border border-gray-200 bg-gray-100 shadow-sm">
            <div class="relative w-full aspect-[1024/722]">
                <?php foreach ($promoBanners as $pi => $pb):
                    $pImg = trim((string) ($pb['image_url'] ?? ''));
                    $pLink = trim((string) ($pb['link_url'] ?? ''));
                    $pAlt = trim((string) ($pb['title'] ?? ''));
                    $slideClass = 'home-promo-slide absolute inset-0 transition-opacity duration-700 flex items-center justify-center p-2 md:p-4 '
                        . ($pi === 0 ? 'opacity-100 z-[1] pointer-events-auto' : 'opacity-0 z-0 pointer-events-none');
                    ?>
                <div class="<?= $slideClass ?>" data-promo-slide="<?= (int) $pi ?>">
                    <?php if ($pLink !== ''): ?>
                    <a href="<?= htmlspecialchars($pLink, ENT_QUOTES, 'UTF-8') ?>" class="block w-full h-full focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 rounded-xl">
                        <img src="<?= htmlspecialchars(storefront_asset_src($pImg), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($pAlt, ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-contain object-center max-h-full">
                    </a>
                    <?php else: ?>
                    <img src="<?= htmlspecialchars(storefront_asset_src($pImg), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($pAlt, ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-contain object-center max-h-full">
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($promoBanners) > 1): ?>
            <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-2 z-10">
                <?php for ($pdi = 0; $pdi < count($promoBanners); $pdi++): ?>
                <button type="button" class="promo-slider-dot w-8 h-1.5 rounded-full <?= $pdi === 0 ? 'bg-brand-600' : 'bg-gray-300' ?> transition hover:bg-brand-500" data-promo-slide="<?= $pdi ?>" aria-label="Slide <?= $pdi + 1 ?>"></button>
                <?php endfor; ?>
            </div>
            <button type="button" class="absolute left-2 md:left-3 top-1/2 -translate-y-1/2 w-9 h-9 bg-white/95 text-brand-700 border border-gray-200 rounded-full flex items-center justify-center shadow-md hover:bg-brand-50 transition z-10" id="promo-slider-prev" aria-label="Previous"><i class="fas fa-chevron-left text-sm"></i></button>
            <button type="button" class="absolute right-2 md:right-3 top-1/2 -translate-y-1/2 w-9 h-9 bg-white/95 text-brand-700 border border-gray-200 rounded-full flex items-center justify-center shadow-md hover:bg-brand-50 transition z-10" id="promo-slider-next" aria-label="Next"><i class="fas fa-chevron-right text-sm"></i></button>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Recommended -->
<section class="py-5 md:py-6">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-0">
                <div class="bg-brand-600 text-white px-4 py-2 font-heading font-black text-sm md:text-base flex items-center gap-2 rounded-l-lg shadow-md heading-scale">
                    <i class="fas fa-thumbs-up"></i> <?= t('recommend') ?>
                </div>
                <div class="w-0 h-0 border-t-[18px] border-b-[18px] border-l-[12px] border-t-brand-600 border-b-brand-600 border-l-transparent rotate-180"></div>
            </div>
            <a href="<?= baseUrl() ?>/products.php" class="text-brand-600 text-sm font-bold hover:underline flex items-center gap-1"><?= t('view_all') ?> <i class="fas fa-chevron-right text-xs"></i></a>
        </div>
        <div class="border-2 border-brand-600/30 rounded-xl p-3 bg-white">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 md:gap-4">
                <?php foreach ($featuredProducts as $product): ?>
                    <?php include __DIR__ . '/includes/_product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php /* Top sellers loaded async — see api/home_top_sellers.php + app.js */ ?>
<div id="home-top-sellers-mount" class="min-h-0" data-endpoint="<?= htmlspecialchars(baseUrl() . '/api/home_top_sellers.php', ENT_QUOTES, 'UTF-8') ?>" aria-busy="true"></div>

<?php if (!empty($homePosts)) {
    include __DIR__ . '/includes/_home_news_section.php';
} ?>

<?php
$homeMixStyles = [
    2 => ['section' => 'py-5 md:py-6 bg-rose-50', 'head' => 'bg-rose-600', 'tri' => 'border-t-rose-600 border-b-rose-600', 'card' => 'border-rose-600/30', 'icon' => 'fa-heart', 'headline' => 'BUY 2 FOR ฿100!'],
    3 => ['section' => 'py-5 md:py-6 bg-brand-50', 'head' => 'bg-brand-600', 'tri' => 'border-t-brand-600 border-b-brand-600', 'card' => 'border-brand-600/30', 'icon' => 'fa-fire', 'headline' => 'BUY 3 SAVE MORE!'],
    4 => ['section' => 'py-5 md:py-6 bg-amber-50', 'head' => 'bg-amber-600', 'tri' => 'border-t-amber-600 border-b-amber-600', 'card' => 'border-amber-600/30', 'icon' => 'fa-layer-group', 'headline' => 'BUY 4 VALUE PACK!'],
    5 => ['section' => 'py-5 md:py-6', 'head' => 'bg-brand-700', 'tri' => 'border-t-brand-700 border-b-brand-700', 'card' => 'border-brand-700/30', 'icon' => 'fa-bolt', 'headline' => 'BUY 5 SUPER VALUE!'],
];
foreach ($homeMixDealBlocks as $block):
    $q = (int) $block['quantity'];
    $hs = $homeMixStyles[$q] ?? $homeMixStyles[3];
    $chip = $q . ' = ฿100';
    $headline = !empty($block['name']) ? (string) $block['name'] : (!empty($block['name_th']) ? (string) $block['name_th'] : (string) $hs['headline']);
    ?>
<!-- Mix deal: <?= (int) $q ?> for ฿100 (deal_group #<?= (int) $block['deal_id'] ?>) -->
<section class="<?= e($hs['section']) ?>">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-0 flex-wrap">
                <div class="<?= e($hs['head']) ?> text-white px-4 py-2 font-heading font-black text-sm md:text-base flex items-center gap-2 rounded-l-lg shadow-md heading-scale">
                    <i class="fas <?= e($hs['icon']) ?> text-gold-400"></i> <?= e($headline) ?>
                </div>
                <div class="w-0 h-0 border-t-[18px] border-b-[18px] border-l-[12px] <?= e($hs['tri']) ?> border-l-transparent rotate-180"></div>
                <span class="ml-3 bg-gold-400 text-gray-900 px-3 py-1 rounded-full font-black text-xs animate-pulse shadow"><?= e($chip) ?></span>
            </div>
            <a href="<?= baseUrl() ?>/products.php?deal=<?= (int) $block['deal_id'] ?>" class="text-brand-600 text-sm font-bold hover:underline flex items-center gap-1 shrink-0"><?= t('view_all') ?> <i class="fas fa-chevron-right text-xs"></i></a>
        </div>
        <div class="border-2 <?= e($hs['card']) ?> rounded-xl p-3 bg-white">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 md:gap-4">
                <?php foreach ($block['products'] as $product): ?>
                    <?php include __DIR__ . '/includes/_product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php
endforeach;
?>

<!-- BUY 1 GET 1 FREE Banner -->
<section class="bg-brand-600 py-4">
    <div class="max-w-7xl mx-auto px-4">
        <div class="bg-white rounded-xl p-4 md:p-6 flex flex-col md:flex-row items-center justify-between gap-4 border-2 border-brand-700">
            <div class="text-center md:text-left">
                <h3 class="font-heading font-black text-xl md:text-2xl text-brand-600 heading-scale">BUY 1 GET 1 FREE!</h3>
                <p class="text-gray-500 text-sm mt-1">Selected items only. Limited time offer!</p>
            </div>
            <a href="<?= baseUrl() ?>/products.php?deal=3" class="bg-brand-600 hover:bg-brand-700 text-white px-8 py-3 rounded-xl font-bold text-sm transition shadow-lg flex items-center gap-2">
                <i class="fas fa-shopping-bag"></i> <?= t('shop_now') ?>
            </a>
        </div>
    </div>
</section>

<?php
if ($middleBanners !== []) {
    $slot = 'middle';
    $slotBanners = $middleBanners;
    $headingKey = 'home_banner_middle_title';
    $sectionClass = 'py-4 md:py-5 bg-gray-50 border-y border-gray-100';
    require __DIR__ . '/includes/_home_position_banner_slider.php';
}
?>

<!-- Categories -->
<section class="py-5 md:py-6 bg-white">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-0">
                <div class="bg-brand-600 text-white px-4 py-2 font-heading font-black text-sm md:text-base flex items-center gap-2 rounded-l-lg shadow-md heading-scale">
                    <i class="fas fa-th-large"></i> <?= t('categories') ?>
                </div>
                <div class="w-0 h-0 border-t-[18px] border-b-[18px] border-l-[12px] border-t-brand-600 border-b-brand-600 border-l-transparent rotate-180"></div>
            </div>
        </div>
        <?php
        $catColors = [
            ['from-red-500','to-red-700','bg-red-50','text-red-600','border-red-200'],
            ['from-pink-500','to-pink-700','bg-pink-50','text-pink-600','border-pink-200'],
            ['from-blue-500','to-blue-700','bg-blue-50','text-blue-600','border-blue-200'],
            ['from-amber-500','to-amber-700','bg-amber-50','text-amber-600','border-amber-200'],
            ['from-green-500','to-green-700','bg-green-50','text-green-600','border-green-200'],
            ['from-orange-500','to-orange-700','bg-orange-50','text-orange-600','border-orange-200'],
            ['from-teal-500','to-teal-700','bg-teal-50','text-teal-600','border-teal-200'],
            ['from-purple-500','to-purple-700','bg-purple-50','text-purple-600','border-purple-200'],
            ['from-indigo-500','to-indigo-700','bg-indigo-50','text-indigo-600','border-indigo-200'],
            ['from-rose-500','to-rose-700','bg-rose-50','text-rose-600','border-rose-200'],
            ['from-cyan-500','to-cyan-700','bg-cyan-50','text-cyan-600','border-cyan-200'],
            ['from-yellow-500','to-yellow-700','bg-yellow-50','text-yellow-600','border-yellow-200'],
        ];
        ?>
        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2 md:gap-3">
            <?php foreach (array_slice($categories, 0, 12) as $ci => $cat):
                $cc = $catColors[$ci % count($catColors)];
                $iconClass = e($cat['icon']) ?: 'fa-shopping-bag';
                if (!str_contains($iconClass, 'fas ') && !str_contains($iconClass, 'fa-solid ') && !str_contains($iconClass, 'fab ')) {
                    $iconClass = 'fas ' . $iconClass;
                }
            ?>
            <a href="<?= baseUrl() ?>/products.php?category=<?= $cat['id'] ?>" class="group <?= $cc[2] ?> hover:bg-white rounded-xl p-3 md:p-4 text-center transition border-2 <?= $cc[4] ?> hover:border-brand-500 shadow-sm hover:shadow-lg">
                <div class="w-12 h-12 mx-auto mb-2 bg-gradient-to-br <?= $cc[0] ?> <?= $cc[1] ?> rounded-xl flex items-center justify-center transition group-hover:scale-110 group-hover:rotate-3 shadow-md">
                    <i class="<?= $iconClass ?> text-white text-xl"></i>
                </div>
                <span class="text-xs font-bold <?= $cc[3] ?> group-hover:text-brand-600 line-clamp-1"><?= e(category_display_name($cat)) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- New Arrivals -->
<section class="py-5 md:py-6 bg-brand-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-0">
                <div class="bg-brand-600 text-white px-4 py-2 font-heading font-black text-sm md:text-base flex items-center gap-2 rounded-l-lg shadow-md heading-scale">
                    <i class="fas fa-sparkles text-gold-400"></i> NEW ARRIVAL
                </div>
                <div class="w-0 h-0 border-t-[18px] border-b-[18px] border-l-[12px] border-t-brand-600 border-b-brand-600 border-l-transparent rotate-180"></div>
            </div>
            <a href="<?= baseUrl() ?>/products.php?sort=newest" class="text-brand-600 text-sm font-bold hover:underline flex items-center gap-1"><?= t('view_all') ?> <i class="fas fa-chevron-right text-xs"></i></a>
        </div>
        <div class="border-2 border-brand-600/30 rounded-xl p-3 bg-white">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 md:gap-4">
                <?php foreach ($newProducts as $product): ?>
                    <?php include __DIR__ . '/includes/_product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php
if ($bottomBanners !== []) {
    $slot = 'bottom';
    $slotBanners = $bottomBanners;
    $headingKey = 'home_banner_bottom_title';
    $sectionClass = 'py-4 md:py-5 bg-white border-y border-gray-100';
    require __DIR__ . '/includes/_home_position_banner_slider.php';
}
?>

<!-- Premium -->
<?php if (!empty($premiumProducts)): ?>
<section class="py-5 md:py-6 bg-gray-900">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-0">
                <div class="bg-gold-500 text-gray-900 px-4 py-2 font-heading font-black text-sm md:text-base flex items-center gap-2 rounded-l-lg shadow-md heading-scale">
                    <i class="fas fa-crown"></i> PREMIUM
                </div>
                <div class="w-0 h-0 border-t-[18px] border-b-[18px] border-l-[12px] border-t-gold-500 border-b-gold-500 border-l-transparent rotate-180"></div>
            </div>
            <a href="<?= baseUrl() ?>/products.php?deal=5" class="text-gold-400 text-sm font-bold hover:underline flex items-center gap-1"><?= t('view_all') ?> <i class="fas fa-chevron-right text-xs"></i></a>
        </div>
        <div class="border-2 border-gold-400/30 rounded-xl p-3">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 md:gap-4">
                <?php foreach ($premiumProducts as $product): ?>
                    <?php include __DIR__ . '/includes/_product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Why Choose Us -->
<section class="py-6 md:py-8 bg-white">
    <div class="max-w-7xl mx-auto px-4">
        <div class="text-center mb-5">
            <h2 class="font-heading font-black text-lg md:text-xl text-brand-600 heading-scale"><?= t('why_choose') ?></h2>
            <div class="w-16 h-1 bg-brand-600 rounded-full mx-auto mt-2"></div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="text-center p-4 rounded-xl border-2 border-brand-100 hover:border-brand-500 transition bg-white shadow-sm">
                <div class="w-12 h-12 bg-brand-600 rounded-xl flex items-center justify-center mx-auto mb-2"><i class="fas fa-tags text-white text-xl"></i></div>
                <h4 class="font-bold text-sm text-gray-800"><?= t('best_value') ?></h4>
                <p class="text-xs text-gray-400 mt-1">Starting from ฿20/pc</p>
            </div>
            <div class="text-center p-4 rounded-xl border-2 border-brand-100 hover:border-brand-500 transition bg-white shadow-sm">
                <div class="w-12 h-12 bg-brand-600 rounded-xl flex items-center justify-center mx-auto mb-2"><i class="fas fa-truck-fast text-white text-xl"></i></div>
                <h4 class="font-bold text-sm text-gray-800"><?= t('worldwide_ship') ?></h4>
                <p class="text-xs text-gray-400 mt-1">200+ Countries</p>
            </div>
            <div class="text-center p-4 rounded-xl border-2 border-brand-100 hover:border-brand-500 transition bg-white shadow-sm">
                <div class="w-12 h-12 bg-brand-600 rounded-xl flex items-center justify-center mx-auto mb-2"><i class="fas fa-shield-check text-white text-xl"></i></div>
                <h4 class="font-bold text-sm text-gray-800"><?= t('quality') ?></h4>
                <p class="text-xs text-gray-400 mt-1">100% Thai Quality</p>
            </div>
            <div class="text-center p-4 rounded-xl border-2 border-brand-100 hover:border-brand-500 transition bg-white shadow-sm">
                <div class="w-12 h-12 bg-brand-600 rounded-xl flex items-center justify-center mx-auto mb-2"><i class="fas fa-headset text-white text-xl"></i></div>
                <h4 class="font-bold text-sm text-gray-800"><?= t('live_chat') ?></h4>
                <p class="text-xs text-gray-400 mt-1">24/7 Support</p>
            </div>
        </div>
    </div>
</section>

<!-- Wholesale CTA -->
<section class="py-6 bg-gradient-to-r from-brand-600 to-brand-700 text-white">
    <div class="max-w-4xl mx-auto px-4 text-center">
        <h2 class="font-heading font-black text-xl md:text-2xl mb-2 heading-scale"><?= t('wholesale') ?> — <?= t('save') ?> up to 40%</h2>
        <p class="text-white/70 text-sm mb-5">Order 50+ pieces and get massive discounts. Perfect for resellers!</p>
        <a href="<?= baseUrl() ?>/wholesale.php" class="inline-flex items-center gap-2 bg-white text-brand-600 hover:bg-gold-400 hover:text-gray-900 px-8 py-3 rounded-lg font-bold transition shadow-md">
            <i class="fas fa-boxes-stacked"></i> <?= t('wholesale') ?> Inquiry
        </a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
