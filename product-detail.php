<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/erp_widgets.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$id = (int) ($_GET['id'] ?? 0);
$product = null;
if ($slug !== '') {
    $product = getProductBySlug($slug);
} elseif ($id > 0) {
    $product = getProductById($id);
    if ($product && empty($product['is_active'])) {
        $product = null;
    }
}
if (!$product) {
    redirect(baseUrl() . '/products.php');
}

$detailProduct = $product;

$category = getCategoryById($product['category_id']);
$relatedProducts = getRelatedProducts($product['category_id'], $product['id'], 8);
$hasDeal = !empty($product['deal_qty']) && $product['deal_qty'] > 1;

$mockRating = 4.5 + (($product['id'] % 5) * 0.1);
$mockSold = 200 + ($product['id'] * 17) % 3000;
$mockReviewCount = 50 + ($product['id'] * 7) % 500;

$productVariants = getProductVariants($product['id']);
$hasVariants = count($productVariants) > 0;
$productPacks = getProductPacks($product['id']);
$hasPacks = count($productPacks) > 0;

// When a product has packs but no explicit "single unit" row (pack_size = 1),
// synthesize a virtual pack so customers can still buy by the piece at the
// base product price. pack_id = 0 is reserved for this virtual entry and
// is not sent to the API (the cart stores it as a plain product line).
$displayPacks = [];
if ($hasPacks) {
    $hasSinglePack = false;
    foreach ($productPacks as $pp) {
        if ((int) $pp['pack_size'] === 1) {
            $hasSinglePack = true;
            break;
        }
    }
    if (!$hasSinglePack) {
        $displayPacks[] = [
            'id'                 => 0,
            'label'              => t('pack_single_label'),
            'pack_size'          => 1,
            'pack_unit'          => t('pack_single_unit'),
            'price'              => (float) $product['price'],
            'wholesale_price'    => $product['wholesale_price'] ?? null,
            'wholesale_min_qty'  => $product['wholesale_min_qty'] ?? null,
            'is_default'         => 0,
            'is_active'          => 1,
            '_synthetic'         => true,
        ];
    }
    foreach ($productPacks as $pp) {
        $displayPacks[] = $pp + ['_synthetic' => false];
    }
}
$defaultPackId = 0;
$defaultPack = null;
if ($hasPacks) {
    foreach ($productPacks as $pp) {
        if ((int) $pp['is_default'] === 1) {
            $defaultPack = $pp;
            $defaultPackId = (int) $pp['id'];
            break;
        }
    }
    if (!$defaultPack) {
        $defaultPack = $productPacks[0];
        $defaultPackId = (int) $defaultPack['id'];
    }
}
$galleryImages = [];
if (!empty($product['image'])) {
    $galleryImages[] = $product['image'];
}
foreach (getProductImages($product['id']) as $er) {
    $im = trim((string) ($er['image'] ?? ''));
    if ($im !== '' && !in_array($im, $galleryImages, true)) {
        $galleryImages[] = $im;
    }
}
if ($galleryImages === []) {
    $galleryImages[] = $product['image'] ?? '';
}

$defaultV = null;
if ($hasVariants) {
    foreach ($productVariants as $v) {
        if ((int) $v['stock'] > 0) {
            $defaultV = $v;
            break;
        }
    }
    if (!$defaultV) {
        $defaultV = $productVariants[0];
    }
}
$stockBaseQty = $hasVariants && $defaultV ? (int) $defaultV['stock'] : (int) ($product['stock'] ?? 0);
$defaultPackSize = $hasPacks && $defaultPack ? max(1, (int) $defaultPack['pack_size']) : 1;
$stockQty = $hasPacks ? intdiv($stockBaseQty, $defaultPackSize) : $stockBaseQty;
if ($hasPacks && $defaultPack) {
    $unitPrice = (float) $defaultPack['price'];
} elseif ($hasVariants && $defaultV) {
    $unitPrice = (float) $product['price'] + (float) $defaultV['price_adjust'];
} else {
    $unitPrice = (float) $product['price'];
}
$canBuy = !empty($product['is_active']) && $stockQty > 0;

// Bundle discount vs buying the same number of base units (฿/ชิ้น × จำนวนในหน่วย) — ไม่ใช่ multiplier 1.4
$basePiecePrice = (float) $product['price'];
if ($hasVariants && $defaultV) {
    $basePiecePrice += (float) $defaultV['price_adjust'];
}
$originalPrice = $unitPrice;
$discountPct = 0;
if ($hasPacks && $defaultPack) {
    $ps = max(1, (int) $defaultPack['pack_size']);
    $packLinePrice = (float) $defaultPack['price'];
    if ($ps > 1) {
        $atPieceRate = $basePiecePrice * $ps;
        if ($atPieceRate > $packLinePrice && $atPieceRate > 0) {
            $originalPrice = $atPieceRate;
            $discountPct = (int) round((1 - $packLinePrice / $atPieceRate) * 100);
            $discountPct = max(0, min(99, $discountPct));
        }
    }
}

$productName = localized_field($product, 'name');
$productDescription = product_description_for_storefront($product);
// Prefer language-specific meta columns when present, else legacy, else name/desc.
$pageTitle = localized_field($product, 'meta_title', null, 'meta_title');
if ($pageTitle === '') {
    $pageTitle = $productName;
}
$pageMetaDescription = localized_field($product, 'meta_description', null, 'meta_description');
if ($pageMetaDescription === '' && $productDescription !== '') {
    $pageMetaDescription = mb_substr(strip_tags($productDescription), 0, 160);
}
$pageMetaKeywords = trim((string) ($product['meta_keywords'] ?? ''));
$pageOgTitle = $pageTitle;
$pageOgDescription = $pageMetaDescription;
$pageOgType = 'product';
if (!empty($product['image'])) {
    $pageOgImage = productImage($product['image']);
}
$pageCanonicalUrl = rtrim(baseUrl(), '/') . '/product-detail.php?slug=' . rawurlencode((string) ($product['slug'] ?? ''));
$pageOgUrl = $pageCanonicalUrl;
$analyticsPageType = 'product';
$analyticsRefId = (int) $product['id'];

// JSON-LD: Product offer + breadcrumb trail.
$__crumbs = [['name' => 'Home', 'url' => rtrim(baseUrl(), '/') . '/']];
if (!empty($category)) {
    $__crumbs[] = ['name' => category_display_name($category), 'url' => rtrim(baseUrl(), '/') . '/products.php?category=' . (int) $category['id']];
}
$__crumbs[] = ['name' => $productName, 'url' => $pageCanonicalUrl];
$__crumbItems = [];
foreach ($__crumbs as $__i => $__c) {
    $__crumbItems[] = [
        '@type' => 'ListItem',
        'position' => $__i + 1,
        'name' => $__c['name'],
        'item' => $__c['url'],
    ];
}
$pageJsonLd = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $productName,
        'image' => !empty($pageOgImage) ? $pageOgImage : '',
        'description' => $pageMetaDescription,
        'sku' => (string) ($product['erp_sku'] ?? $product['barcode'] ?? ('P' . $product['id'])),
        'offers' => [
            '@type' => 'Offer',
            'price' => number_format((float) $product['price'], 2, '.', ''),
            'priceCurrency' => 'THB',
            'availability' => (int) ($product['stock'] ?? 0) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url' => $pageCanonicalUrl,
        ],
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $__crumbItems,
    ],
];
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumb -->
<div class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 py-2.5">
        <div class="flex items-center gap-1.5 text-xs text-gray-400 overflow-x-auto whitespace-nowrap">
            <a href="<?= baseUrl() ?>/" class="hover:text-brand-600"><i class="fas fa-home"></i></a>
            <i class="fas fa-chevron-right text-[8px]"></i>
            <?php if ($category): ?><a href="<?= baseUrl() ?>/products.php?category=<?= $category['id'] ?>" class="hover:text-brand-600"><?= e(category_display_name($category)) ?></a><i class="fas fa-chevron-right text-[8px]"></i><?php endif; ?>
            <span class="text-gray-600 font-medium truncate max-w-[200px]"><?= e($productName) ?></span>
        </div>
    </div>
</div>

<!-- Product Main Section -->
<section class="bg-white pb-4">
    <div class="max-w-7xl mx-auto px-4 py-4 md:py-6">
        <div class="grid md:grid-cols-2 gap-6 md:gap-8">
            
            <!-- Image Gallery -->
            <div>
                <div class="relative rounded-xl overflow-hidden bg-gray-50 aspect-square border border-gray-100" id="main-image-wrapper">
                    <div id="product-image-discount-badge" class="absolute top-3 left-3 z-10 bg-brand-600 text-white text-sm font-bold px-2.5 py-1 rounded-lg <?= $discountPct > 0 ? '' : 'hidden' ?>"><?= $discountPct > 0 ? (int) $discountPct : '' ?>% OFF</div>
                    <?php if ($hasDeal): ?>
                    <div class="absolute top-3 right-3 z-10 bg-shopee-orange text-white text-xs font-bold px-2 py-1 rounded-lg"><?= e($product['badge_text']) ?></div>
                    <?php endif; ?>
                    <img src="<?= productImage($galleryImages[0] ?? $product['image']) ?>" alt="<?= e($productName) ?>" class="w-full h-full object-cover" id="main-product-image">
                </div>
                <!-- Thumbnails -->
                <div class="flex gap-2 mt-3 flex-wrap" id="product-gallery-thumbs">
                    <?php foreach ($galleryImages as $gi => $gimg): ?>
                    <button type="button" data-gallery-index="<?= (int) $gi ?>" class="gallery-thumb w-16 h-16 md:w-20 md:h-20 rounded-lg overflow-hidden border-2 cursor-pointer transition <?= $gi === 0 ? 'border-brand-600' : 'border-gray-200 hover:border-brand-300' ?> bg-gray-50 p-0 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <img src="<?= productImage($gimg) ?>" alt="" class="w-full h-full object-cover">
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Product Info -->
            <div>
                <!-- Title & Rating -->
                <div class="mb-3">
                    <?php if ($hasDeal): ?>
                    <div class="inline-flex items-center gap-1 bg-shopee-orange/10 text-shopee-orange text-xs font-semibold px-2 py-0.5 rounded mb-2">
                        <i class="fas fa-fire"></i> <?= e($product['badge_text']) ?>
                    </div>
                    <?php endif; ?>
                    <h1 class="font-heading font-bold text-lg md:text-xl text-gray-800 leading-snug"><?= e($productName) ?></h1>
                    <?php
                    $erpSku = trim((string) ($product['erp_sku'] ?? ''));
                    if ($erpSku !== ''):
                        $u = strtoupper(ltrim($erpSku));
                        $series = null;
                        foreach (['RT', 'SV', 'TS', 'PM'] as $pfx) {
                            if (str_starts_with($u, $pfx)) {
                                $series = $pfx;
                                break;
                            }
                        }
                        $seriesClass = match ($series) {
                            'RT' => 'border bg-rose-100 text-rose-800 border-rose-200',
                            'SV' => 'border bg-violet-100 text-violet-800 border-violet-200',
                            'TS' => 'border bg-sky-100 text-sky-800 border-sky-200',
                            'PM' => 'border bg-amber-100 text-amber-900 border-amber-200',
                            default => 'border bg-gray-100 text-gray-700 border-gray-200',
                        };
                        ?>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-gray-500"><?= e(t('product_code')) ?>:</span>
                        <?php if ($series): ?>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded border uppercase tracking-wide <?= $seriesClass ?>"><?= e($series) ?></span>
                        <?php endif; ?>
                        <span class="text-sm md:text-base font-mono font-semibold text-gray-900 tracking-tight"><?= e($erpSku) ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Rating / Sold -->
                <div class="flex items-center gap-4 text-sm mb-4 pb-4 border-b border-gray-100">
                    <div class="flex items-center gap-1">
                        <div class="flex text-yellow-400">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <?php if ($s <= floor($mockRating)): ?><i class="fas fa-star text-xs"></i>
                                <?php elseif ($s - $mockRating < 1): ?><i class="fas fa-star-half-alt text-xs"></i>
                                <?php else: ?><i class="far fa-star text-xs"></i><?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <span class="text-brand-600 font-semibold text-xs"><?= number_format($mockRating, 1) ?></span>
                    </div>
                    <span class="text-gray-300">|</span>
                    <span class="text-gray-400 text-xs"><?= number_format($mockReviewCount) ?> <?= t('reviews') ?></span>
                    <span class="text-gray-300">|</span>
                    <span class="text-gray-400 text-xs"><?= number_format($mockSold) ?> sold</span>
                </div>

                <!-- Price Box -->
                <div class="bg-gray-50 rounded-xl p-4 mb-4">
                    <?php if ($hasVariants): ?>
                    <div class="mb-3">
                        <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('quantity') ?> / Option</label>
                        <select id="product-variant-select" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm bg-white focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
                            <?php foreach ($productVariants as $v): ?>
                            <option value="<?= (int) $v['id'] ?>" data-stock="<?= (int) $v['stock'] ?>" data-adj="<?= (float) $v['price_adjust'] ?>" data-sku="<?= htmlspecialchars((string) ($v['sku'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $defaultV && (int) $v['id'] === (int) $defaultV['id'] ? 'selected' : '' ?>>
                                <?= e(localized_field($v, 'label')) ?><?= (int) $v['stock'] <= 0 ? ' (' . t('out_of_stock') . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <?php if ($hasPacks): ?>
                    <div class="mb-3">
                        <label class="block text-xs font-semibold text-gray-500 mb-2"><i class="fas fa-boxes-stacked text-emerald-500 mr-1"></i> <?= t('pack_select') ?></label>
                        <div class="grid grid-cols-1 sm:grid-cols-<?= min(3, max(1, count($displayPacks))) ?> gap-2" id="product-pack-group">
                            <?php foreach ($displayPacks as $pp):
                                $ppId = (int) $pp['id'];
                                $ppSize = max(1, (int) $pp['pack_size']);
                                $ppUnit = !empty($pp['_synthetic'])
                                    ? trim((string) ($pp['pack_unit'] ?? ''))
                                    : trim(localized_field($pp, 'pack_unit'));
                                $ppLabel = !empty($pp['_synthetic'])
                                    ? trim((string) ($pp['label'] ?? ''))
                                    : trim(localized_field($pp, 'label'));
                                if ($ppLabel === '') {
                                    $ppLabel = $ppUnit . ' ' . $ppSize;
                                }
                                $ppPrice = (float) $pp['price'];
                                $ppMaxPacks = intdiv((int) $stockBaseQty, $ppSize);
                                $ppUnitEquiv = $ppPrice > 0 && $ppSize > 0 ? $ppPrice / $ppSize : 0;
                                $isSel = ($ppId > 0 && $ppId === $defaultPackId);
                            ?>
                            <label class="pack-option cursor-pointer relative group <?= $ppMaxPacks <= 0 ? 'opacity-50' : '' ?>">
                                <input type="radio" name="pack_choice" value="<?= $ppId ?>"
                                    data-size="<?= $ppSize ?>" data-price="<?= htmlspecialchars((string) $ppPrice, ENT_QUOTES, 'UTF-8') ?>"
                                    data-max-packs="<?= $ppMaxPacks ?>" data-label="<?= htmlspecialchars($ppLabel, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $isSel ? 'checked' : '' ?> <?= $ppMaxPacks <= 0 ? 'disabled' : '' ?>
                                    class="peer sr-only">
                                <div class="border-2 rounded-xl p-3 bg-white peer-checked:border-brand-600 peer-checked:bg-brand-50 border-gray-200 hover:border-brand-400 transition">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex-1 min-w-0">
                                            <div class="font-semibold text-sm text-gray-800 truncate"><?= e($ppLabel) ?></div>
                                            <?php if ($ppSize > 1): ?>
                                            <div class="text-[11px] text-gray-400 mt-0.5"><?= number_format($ppSize) ?> <?= t('pieces') ?>/<?= e($ppUnit ?: t('unit')) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($ppMaxPacks <= 0): ?>
                                        <span class="text-[10px] font-bold text-red-500 bg-red-50 rounded-full px-1.5 py-0.5"><?= t('out_of_stock') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-1.5 flex items-baseline gap-1.5">
                                        <span class="text-brand-600 font-black text-base">฿<?= number_format($ppPrice, 0) ?></span>
                                        <?php if ($ppSize > 1 && $ppUnitEquiv > 0): ?>
                                        <span class="text-[10px] text-gray-400">≈ ฿<?= number_format($ppUnitEquiv, 2) ?>/<?= t('piece') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="flex items-end gap-3 flex-wrap">
                        <span class="text-brand-600 font-heading font-black text-3xl md:text-4xl" id="product-price-display">฿<?= number_format($unitPrice, 0) ?></span>
                        <span class="text-gray-300 line-through text-lg mb-1 <?= $discountPct > 0 ? '' : 'hidden' ?>" id="product-original-display"><?= $discountPct > 0 ? '฿' . number_format($originalPrice, 0) : '' ?></span>
                        <span id="product-discount-pct" class="bg-brand-600 text-white text-xs font-bold px-2 py-0.5 rounded mb-1 <?= $discountPct > 0 ? '' : 'hidden' ?>"><?= $discountPct > 0 ? (int) $discountPct . '% OFF' : '' ?></span>
                    </div>
                    <?php if ($hasDeal): ?>
                    <div class="mt-3 bg-shopee-orange/10 border border-shopee-orange/20 rounded-lg p-3">
                        <div class="flex items-center gap-2 text-shopee-orange font-bold text-sm">
                            <i class="fas fa-fire text-lg"></i>
                            <span>MIX & MATCH: <?= $product['deal_qty'] ?> <?= t('pieces') ?> = ฿<?= number_format($product['deal_price'], 0) ?></span>
                        </div>
                        <p class="text-shopee-orange/70 text-xs mt-1"><?= t('save') ?> ฿<?= number_format(((float) $product['price'] * (int) $product['deal_qty']) - (float) $product['deal_price'], 0) ?> when you buy <?= $product['deal_qty'] ?> or more!</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Guarantees -->
                <div class="flex gap-3 mb-4 text-xs">
                    <div class="flex items-center gap-1 text-gray-500"><i class="fas fa-shield-check text-green-500"></i> <?= t('authentic') ?></div>
                    <div class="flex items-center gap-1 text-gray-500"><i class="fas fa-undo text-blue-500"></i> <?= t('return_policy') ?></div>
                    <div class="flex items-center gap-1 text-gray-500"><i class="fas fa-truck-fast text-purple-500"></i> <?= t('free_shipping') ?> > ฿500</div>
                </div>

                <!-- Shipping -->
                <div class="border border-gray-100 rounded-xl p-3 mb-4">
                    <div class="flex items-center gap-3 text-sm">
                        <i class="fas fa-truck text-brand-500"></i>
                        <div>
                            <div class="text-gray-800 font-medium"><?= t('shipping_info') ?></div>
                            <div class="text-gray-400 text-xs">Domestic: 1-3 days · International: 5-15 days</div>
                        </div>
                    </div>
                </div>

                <!-- Quantity & Cart -->
                <div class="flex items-center gap-3 mb-4">
                    <span class="text-sm text-gray-500 font-medium"><?= t('quantity') ?></span>
                    <div class="flex items-center border border-gray-200 rounded-lg overflow-hidden <?= !$canBuy ? 'opacity-50 pointer-events-none' : '' ?>">
                        <button type="button" onclick="changeQty(-1)" class="w-9 h-9 flex items-center justify-center text-gray-500 hover:bg-gray-100 transition"><i class="fas fa-minus text-xs"></i></button>
                        <input type="number" id="product-qty" value="1" min="1" max="<?= max(0, $stockQty) ?>" <?= !$canBuy ? 'disabled' : '' ?> class="w-12 h-9 text-center text-sm font-semibold border-x border-gray-200 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" data-base-max="<?= max(0, $stockQty) ?>">
                        <button type="button" onclick="changeQty(1)" class="w-9 h-9 flex items-center justify-center text-gray-500 hover:bg-gray-100 transition"><i class="fas fa-plus text-xs"></i></button>
                    </div>
                    <?php if ($canBuy): ?>
                    <span class="text-xs font-semibold <?= $stockQty <= 5 ? 'text-amber-600' : 'text-gray-400' ?>" id="product-stock-label"><?= $stockQty ?> <?= t('in_stock') ?><?= $stockQty <= 5 ? ' · ' . t('only_left') . ' ' . $stockQty : '' ?></span>
                    <?php else: ?>
                    <span class="text-xs font-bold text-red-600"><i class="fas fa-times-circle mr-0.5"></i><?= t('out_of_stock') ?></span>
                    <?php endif; ?>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-2">
                    <?php if ($canBuy): ?>
                    <button type="button" id="btn-add-cart" data-track="add_to_cart" data-track-id="<?= (int) $product['id'] ?>" data-track-value="<?= (float) $product['price'] ?>" class="flex-1 bg-brand-100 hover:bg-brand-200 text-brand-600 border border-brand-600 py-3 rounded-lg font-bold text-sm transition flex items-center justify-center gap-2">
                        <i class="fas fa-cart-plus text-lg"></i> <?= t('add_to_cart') ?>
                    </button>
                    <button type="button" id="btn-buy-now" data-track="buy_now" data-track-id="<?= (int) $product['id'] ?>" data-track-value="<?= (float) $product['price'] ?>" class="flex-1 bg-brand-600 hover:bg-brand-700 text-white py-3 rounded-lg font-bold text-sm transition flex items-center justify-center gap-2 shadow-md">
                        <?= t('buy_now') ?>
                    </button>
                    <?php else: ?>
                    <div class="flex-1 py-3 rounded-lg font-bold text-sm text-center bg-gray-100 text-gray-500 border border-gray-200"><?= t('out_of_stock') ?></div>
                    <?php endif; ?>
                </div>

                <?php
                $erpBadges = erp_stock_badges_for_product($product);
                $erpBadgesShown = array_slice($erpBadges, 0, 6);
                if (!empty($erpBadgesShown)):
                ?>
                <div class="mt-4 bg-emerald-50 border border-emerald-100 rounded-xl p-3">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="font-bold text-emerald-800 text-sm flex items-center gap-2"><i class="fas fa-store"></i> Available at our branches</h4>
                        <span class="text-[10px] text-emerald-700 bg-white px-2 py-0.5 rounded-full font-bold"><?= count($erpBadges) ?> <?= count($erpBadges) === 1 ? 'branch' : 'branches' ?></span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach ($erpBadgesShown as $b):
                            $cls = $b['low'] ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-white text-emerald-800 border-emerald-200';
                        ?>
                        <?php if (!empty($b['web_slug'])): ?>
                        <a href="<?= baseUrl() ?>/location.php?slug=<?= e((string) $b['web_slug']) ?>" class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-lg border <?= $cls ?> hover:shadow transition">
                        <?php else: ?>
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-lg border <?= $cls ?>">
                        <?php endif; ?>
                            <i class="fas <?= $b['low'] ? 'fa-bolt' : 'fa-check' ?> text-[9px]"></i>
                            <span><?= e((string) $b['branch_name']) ?></span>
                            <span class="text-[10px] opacity-70">· <?= (int) $b['qty'] ?><?= $b['low'] ? ' left' : '' ?></span>
                        <?= !empty($b['web_slug']) ? '</a>' : '</span>' ?>
                        <?php endforeach; ?>
                        <?php if (count($erpBadges) > count($erpBadgesShown)): ?>
                        <span class="inline-flex items-center text-[11px] text-gray-500 px-2 py-1">+<?= count($erpBadges) - count($erpBadgesShown) ?> more</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Wholesale Info -->
                <?php if ($product['wholesale_price'] > 0): ?>
                <div class="mt-4 bg-blue-50 border border-blue-200 rounded-xl p-3">
                    <h4 class="font-bold text-blue-800 text-sm flex items-center gap-2 mb-2"><i class="fas fa-boxes-stacked"></i> <?= t('wholesale') ?></h4>
                    <p class="text-xs text-blue-600">Min <?= $product['wholesale_min_qty'] ?> <?= t('pieces') ?> @ ฿<?= number_format($product['wholesale_price'], 0) ?>/<?= t('piece') ?></p>
                    <a href="<?= baseUrl() ?>/wholesale.php" class="text-blue-700 text-xs font-semibold hover:underline mt-1 inline-block">Contact for wholesale →</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Product Details Tabs -->
<section class="bg-white border-t border-gray-100">
    <div class="max-w-7xl mx-auto px-4 py-6">
        <div class="flex border-b border-gray-200 mb-4 overflow-x-auto">
            <button class="product-tab active px-4 py-2.5 text-sm font-semibold border-b-2 border-brand-600 text-brand-600 flex-shrink-0" data-tab="desc"><i class="fas fa-info-circle mr-1"></i> <?= t('description') ?></button>
            <button class="product-tab px-4 py-2.5 text-sm font-semibold border-b-2 border-transparent text-gray-400 hover:text-gray-600 flex-shrink-0" data-tab="spec"><i class="fas fa-list-check mr-1"></i> <?= t('specifications') ?></button>
            <button class="product-tab px-4 py-2.5 text-sm font-semibold border-b-2 border-transparent text-gray-400 hover:text-gray-600 flex-shrink-0" data-tab="reviews"><i class="fas fa-star mr-1"></i> <?= t('reviews') ?> (<?= number_format($mockReviewCount) ?>)</button>
        </div>

        <!-- Description Tab -->
        <div class="tab-content" id="tab-desc">
            <div class="prose prose-sm max-w-none text-gray-600 leading-relaxed">
                <?= nl2br(e($productDescription !== '' ? $productDescription : 'Premium quality product from Thailand. Perfect for daily use. Made with care and attention to detail.')) ?>
                <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="bg-gray-50 rounded-lg p-3 text-center"><i class="fas fa-check-circle text-green-500 text-lg mb-1"></i><div class="text-xs text-gray-600 font-medium">Premium Quality</div></div>
                    <div class="bg-gray-50 rounded-lg p-3 text-center"><i class="fas fa-shield-check text-blue-500 text-lg mb-1"></i><div class="text-xs text-gray-600 font-medium">Safe Materials</div></div>
                    <div class="bg-gray-50 rounded-lg p-3 text-center"><i class="fas fa-award text-purple-500 text-lg mb-1"></i><div class="text-xs text-gray-600 font-medium">Thai Made</div></div>
                    <div class="bg-gray-50 rounded-lg p-3 text-center"><i class="fas fa-leaf text-green-500 text-lg mb-1"></i><div class="text-xs text-gray-600 font-medium">Eco Friendly</div></div>
                </div>
            </div>
        </div>

        <!-- Specs Tab -->
        <div class="tab-content hidden" id="tab-spec">
            <table class="w-full text-sm">
                <tr class="border-b border-gray-50"><td class="py-2.5 text-gray-400 w-1/3"><?= t('categories') ?></td><td class="py-2.5 font-medium"><?= e($category ? category_display_name($category) : '-') ?></td></tr>
                <tr class="border-b border-gray-50"><td class="py-2.5 text-gray-400">SKU</td><td class="py-2.5 font-medium" id="spec-sku"><?= $hasVariants && $defaultV && !empty($defaultV['sku']) ? e($defaultV['sku']) : e($product['slug']) ?></td></tr>
                <tr class="border-b border-gray-50"><td class="py-2.5 text-gray-400">Stock</td><td class="py-2.5 font-medium" id="spec-stock"><?= $hasVariants ? (string) getEffectiveStockForProduct((int) $product['id']) : (string) ($product['stock'] ?? 0) ?> <?= t('pieces') ?></td></tr>
                <tr class="border-b border-gray-50"><td class="py-2.5 text-gray-400">Origin</td><td class="py-2.5 font-medium">Thailand 🇹🇭</td></tr>
                <?php if ($hasDeal): ?>
                <tr class="border-b border-gray-50"><td class="py-2.5 text-gray-400">Deal</td><td class="py-2.5 font-medium text-shopee-orange"><?= e($product['badge_text']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>

        <!-- Reviews Tab -->
        <div class="tab-content hidden" id="tab-reviews">
            <div class="flex items-start gap-6 mb-6 bg-gray-50 rounded-xl p-4">
                <div class="text-center flex-shrink-0">
                    <div class="text-4xl font-black text-brand-600"><?= number_format($mockRating, 1) ?></div>
                    <div class="flex text-yellow-400 mt-1 justify-center">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <?php if ($s <= floor($mockRating)): ?><i class="fas fa-star text-sm"></i>
                            <?php elseif ($s - $mockRating < 1): ?><i class="fas fa-star-half-alt text-sm"></i>
                            <?php else: ?><i class="far fa-star text-sm"></i><?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <div class="text-xs text-gray-400 mt-1"><?= number_format($mockReviewCount) ?> reviews</div>
                </div>
                <div class="flex-1 space-y-1.5">
                    <?php for ($bar = 5; $bar >= 1; $bar--):
                        $pct = max(5, min(80, (6 - $bar) * 15 + rand(0, 10)));
                    ?>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-gray-400 w-3 text-right"><?= $bar ?></span>
                        <i class="fas fa-star text-yellow-400 text-[10px]"></i>
                        <div class="flex-1 bg-gray-200 rounded-full h-2"><div class="bg-yellow-400 rounded-full h-2" style="width: <?= $pct ?>%"></div></div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Mock Reviews -->
            <?php
            $reviewers = ['Sarah M.', 'Yuki T.', '小明', 'สมชาย ว.', 'Emma K.', 'Chen W.'];
            $reviewTexts = ['Great product! Exactly as described. Fast shipping too.', 'สินค้าคุณภาพดีมาก คุ้มค่าเงิน', 'Quality is amazing for this price. Will buy more!', '非常好的产品，值得购买', 'Love this! Already ordered more for my shop.', 'ดีมากค่ะ ซื้อซ้ำแน่นอน'];
            ?>
            <div class="space-y-4">
                <?php foreach (array_slice($reviewers, 0, 4) as $ri => $reviewer): ?>
                <div class="border-b border-gray-50 pb-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 bg-brand-100 rounded-full flex items-center justify-center text-brand-600 font-bold text-xs"><?= substr($reviewer, 0, 1) ?></div>
                        <div>
                            <span class="font-semibold text-sm"><?= $reviewer ?></span>
                            <div class="flex text-yellow-400 text-[10px]">
                                <?php for ($s = 0; $s < 5; $s++): ?><i class="fas fa-star"></i><?php endfor; ?>
                            </div>
                        </div>
                        <span class="text-xs text-gray-300 ml-auto"><?= date('M j', strtotime("-" . ($ri + 1) . " days")) ?></span>
                    </div>
                    <p class="text-sm text-gray-600"><?= $reviewTexts[$ri] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
<section class="py-6 md:py-8 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4">
        <h2 class="font-heading font-bold text-lg text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-heart text-brand-500"></i> <?= t('you_may_like') ?>
        </h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 md:gap-4">
            <?php foreach ($relatedProducts as $relatedProduct): ?>
                <?php $product = $relatedProduct; ?>
                <?php include __DIR__ . '/includes/_product_card.php'; ?>
            <?php endforeach; ?>
            <?php $product = $detailProduct; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
const PRODUCT_ID = <?= (int) $product['id'] ?>;
const BASE_PRODUCT_PRICE = <?= json_encode((float) $product['price']) ?>;
const HAS_VARIANTS = <?= $hasVariants ? 'true' : 'false' ?>;
const HAS_PACKS = <?= $hasPacks ? 'true' : 'false' ?>;
const SLUG_FALLBACK = <?= json_encode($product['slug']) ?>;

function selectedVariantId() {
    if (!HAS_VARIANTS) return null;
    const sel = document.getElementById('product-variant-select');
    if (!sel) return null;
    const v = parseInt(sel.value, 10);
    return v > 0 ? v : null;
}

function selectedPackRadio() {
    if (!HAS_PACKS) return null;
    return document.querySelector('input[name="pack_choice"]:checked');
}

function selectedPackId() {
    const r = selectedPackRadio();
    if (!r) return null;
    const v = parseInt(r.value, 10);
    return v > 0 ? v : null;
}

function refreshVariantUI() {
    const qtyInput = document.getElementById('product-qty');
    const wrap = qtyInput && qtyInput.closest('.flex.items-center.gap-3.mb-4');
    if (!qtyInput) return;

    /** ราคาต่อหน่วยฐาน (ต่อ 1 ชิ้น) รวม adjustment ตัวเลือก */
    let piece = BASE_PRODUCT_PRICE;
    let vStock = null;
    let vsku = '';

    if (HAS_VARIANTS) {
        const sel = document.getElementById('product-variant-select');
        if (sel) {
            const opt = sel.options[sel.selectedIndex];
            const adj = parseFloat(opt.getAttribute('data-adj')) || 0;
            piece = BASE_PRODUCT_PRICE + adj;
            vStock = parseInt(opt.getAttribute('data-stock'), 10) || 0;
            vsku = opt.getAttribute('data-sku') || '';
        }
    }

    let unit = piece;
    let stockInPackUnits;
    if (HAS_PACKS) {
        const packR = selectedPackRadio();
        if (packR) {
            const size = parseInt(packR.getAttribute('data-size'), 10) || 1;
            unit = parseFloat(packR.getAttribute('data-price')) || unit;
            stockInPackUnits = parseInt(packR.getAttribute('data-max-packs'), 10) || 0;
        } else {
            stockInPackUnits = 0;
        }
    } else {
        stockInPackUnits = HAS_VARIANTS ? (vStock ?? 0) : parseInt(qtyInput.getAttribute('data-base-max') || '0', 10);
    }

    // ส่วนลดแพ็ก: เทียบ ราคาแพ็ก กับ (ราคา/ชิ้น × จำนวนในแพ็ก)
    let orig = unit;
    let pct = 0;
    if (HAS_PACKS) {
        const packR = selectedPackRadio();
        if (packR) {
            const size = parseInt(packR.getAttribute('data-size'), 10) || 1;
            const packPrice = parseFloat(packR.getAttribute('data-price'));
            const line = Number.isFinite(packPrice) ? packPrice : unit;
            if (size > 1) {
                const atPiece = piece * size;
                if (atPiece > line && atPiece > 0) {
                    orig = atPiece;
                    pct = Math.round((1 - line / atPiece) * 100);
                    pct = Math.max(0, Math.min(99, pct));
                } else {
                    orig = line;
                    pct = 0;
                }
            } else {
                orig = line;
                pct = 0;
            }
        }
    } else {
        orig = unit;
        pct = 0;
    }

    document.getElementById('product-price-display').textContent = '฿' + Math.round(unit).toLocaleString();
    const od = document.getElementById('product-original-display');
    if (od) {
        if (pct > 0) {
            od.textContent = '฿' + Math.round(orig).toLocaleString();
            od.classList.remove('hidden');
        } else {
            od.textContent = '';
            od.classList.add('hidden');
        }
    }
    const pctp = document.getElementById('product-discount-pct');
    if (pctp) {
        if (pct > 0) {
            pctp.textContent = pct + '% OFF';
            pctp.classList.remove('hidden');
        } else {
            pctp.textContent = '';
            pctp.classList.add('hidden');
        }
    }
    const imgBd = document.getElementById('product-image-discount-badge');
    if (imgBd) {
        if (pct > 0) {
            imgBd.textContent = pct + '% OFF';
            imgBd.classList.remove('hidden');
        } else {
            imgBd.classList.add('hidden');
        }
    }
    const stock = stockInPackUnits;
    qtyInput.max = Math.max(0, stock);
    qtyInput.disabled = stock <= 0;
    if (wrap) wrap.classList.toggle('opacity-50', stock <= 0);
    if (wrap) wrap.classList.toggle('pointer-events-none', stock <= 0);
    let q = parseInt(qtyInput.value, 10) || 1;
    if (q > stock) q = Math.max(1, stock);
    if (stock <= 0) q = 1;
    qtyInput.value = q;
    const onlyLeft = <?= json_encode(t('only_left')) ?>;
    const inStock = <?= json_encode(t('in_stock')) ?>;
    const outStock = <?= json_encode(t('out_of_stock')) ?>;
    const label = document.getElementById('product-stock-label');
    if (label) {
        if (stock > 0) {
            label.className = 'text-xs font-semibold ' + (stock <= 5 ? 'text-amber-600' : 'text-gray-400');
            label.textContent = stock + ' ' + inStock + (stock <= 5 ? ' · ' + onlyLeft + ' ' + stock : '');
        } else {
            label.className = 'text-xs font-bold text-red-600';
            label.innerHTML = '<i class="fas fa-times-circle mr-0.5"></i>' + outStock;
        }
    }
    const skuEl = document.getElementById('spec-sku');
    if (skuEl && HAS_VARIANTS) skuEl.textContent = vsku || SLUG_FALLBACK;
    const can = stock > 0;
    ['btn-add-cart', 'btn-buy-now'].forEach(id => {
        const b = document.getElementById(id);
        if (b) { b.disabled = !can; b.classList.toggle('opacity-50', !can); b.classList.toggle('pointer-events-none', !can); }
    });
}

function changeQty(delta) {
    const input = document.getElementById('product-qty');
    let val = parseInt(input.value, 10) + delta;
    if (val < 1) val = 1;
    const max = parseInt(input.max, 10) || 9999;
    if (val > max) val = max;
    input.value = val;
}

document.querySelectorAll('.gallery-thumb').forEach(btn => {
    btn.addEventListener('click', () => {
        const idx = btn.getAttribute('data-gallery-index');
        const main = document.getElementById('main-product-image');
        const img = btn.querySelector('img');
        if (main && img) main.src = img.src;
        document.querySelectorAll('.gallery-thumb').forEach(b => {
            b.classList.toggle('border-brand-600', b === btn);
            b.classList.toggle('border-gray-200', b !== btn);
        });
    });
});

const variantSel = document.getElementById('product-variant-select');
if (variantSel) {
    variantSel.addEventListener('change', refreshVariantUI);
}

document.querySelectorAll('input[name="pack_choice"]').forEach(r => {
    r.addEventListener('change', refreshVariantUI);
});
if (HAS_VARIANTS || HAS_PACKS) refreshVariantUI();

const btnAdd = document.getElementById('btn-add-cart');
const btnBuy = document.getElementById('btn-buy-now');
if (btnAdd) btnAdd.addEventListener('click', () => {
    addToCart(PRODUCT_ID, document.getElementById('product-qty').value, selectedVariantId(), selectedPackId());
});
if (btnBuy) btnBuy.addEventListener('click', () => {
    addToCart(PRODUCT_ID, document.getElementById('product-qty').value, selectedVariantId(), selectedPackId());
    setTimeout(() => { window.location.href = <?= json_encode(baseUrl() . '/cart.php') ?>; }, 400);
});

document.querySelectorAll('.product-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.product-tab').forEach(t => { t.classList.remove('active', 'border-brand-600', 'text-brand-600'); t.classList.add('border-transparent', 'text-gray-400'); });
        tab.classList.add('active', 'border-brand-600', 'text-brand-600'); tab.classList.remove('border-transparent', 'text-gray-400');
        document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
        document.getElementById('tab-' + tab.dataset.tab).classList.remove('hidden');
    });
});
</script>

<!-- Mobile Sticky CTA Bar (Stitch style) — above bottom nav (bottom-14 = 56px) -->
<?php
$pdCanBuy = !empty($product['is_active']) && getEffectiveStockForProduct((int) $product['id']) > 0;
$pdHasDeal = !empty($product['deal_qty']) && $product['deal_qty'] > 1;
?>
<div class="md:hidden fixed bottom-[58px] left-0 right-0 bg-white border-t border-gray-200 z-40 shadow-[0_-2px_8px_rgba(0,0,0,0.08)]">
    <div class="flex items-stretch gap-2 px-3 py-2">
        <!-- Gift / Wishlist -->
        <button type="button" onclick="alert('ส่งเป็นของขวัญ')"
                class="flex flex-col items-center justify-center gap-0.5 w-14 px-1 py-1.5 rounded-xl border border-gray-200 text-gray-500 hover:border-brand-400 hover:text-brand-600 transition-colors flex-shrink-0">
            <i class="fas fa-gift text-base"></i>
            <span class="text-[9px] font-semibold leading-none">Gift</span>
        </button>
        <?php if ($pdCanBuy): ?>
        <!-- Add to Cart -->
        <button type="button"
                onclick="addToCart(<?= (int) $product['id'] ?>, document.getElementById('product-qty')?.value ?? 1, selectedVariantId?.() ?? null, selectedPackId?.() ?? null)"
                class="flex-1 py-2.5 rounded-xl border-2 border-brand-600 text-brand-600 font-bold text-sm text-center hover:bg-brand-50 transition-colors active:scale-95">
            <i class="fas fa-cart-plus mr-1"></i><?= t('add_to_cart') ?>
        </button>
        <!-- Buy Now -->
        <button type="button"
                onclick="addToCart(<?= (int) $product['id'] ?>, document.getElementById('product-qty')?.value ?? 1, selectedVariantId?.() ?? null, selectedPackId?.() ?? null); setTimeout(()=>{ window.location.href=<?= json_encode(baseUrl().'/cart.php') ?>; }, 400)"
                class="flex-1 py-2.5 rounded-xl bg-brand-600 text-white font-bold text-sm text-center hover:bg-brand-700 transition-colors active:scale-95 shadow-md">
            <?= t('buy_now') ?>
        </button>
        <?php else: ?>
        <div class="flex-1 py-2.5 rounded-xl bg-gray-200 text-gray-400 font-bold text-sm text-center">
            <?= t('out_of_stock') ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
