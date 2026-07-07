<?php
declare(strict_types=1);

/**
 * Storefront homepage — "Top sellers (last 7 days)" pulled live from ERP.
 *
 * Renders nothing if ERP API is disabled, down, or returns no data
 * (silent fallback — never breaks the homepage). Each card links to the
 * corresponding product on the web when an erp_sku match exists, otherwise
 * the card is non-clickable but still shows the ERP image + stats.
 */

if (!function_exists('erp_top_sellers')) {
    require_once __DIR__ . '/erp_widgets.php';
}

$topSellers = erp_top_sellers(7, 8);
if (empty($topSellers)) {
    return;
}

global $pdo;
$erpIds = array_values(array_filter(array_map(static fn ($r) => (int) ($r['id'] ?? 0), $topSellers)));
$skus = array_values(array_filter(array_map(static fn ($r) => trim((string) ($r['sku'] ?? '')), $topSellers)));

// Look up web slugs in one query (by erp_product_id OR erp_sku).
$slugMap = [];
if ($erpIds || $skus) {
    try {
        $place1 = $erpIds ? implode(',', array_fill(0, count($erpIds), '?')) : 'NULL';
        $place2 = $skus ? implode(',', array_fill(0, count($skus), '?')) : 'NULL';
        $sql = "SELECT id, slug, erp_sku, erp_product_id
                  FROM products
                 WHERE is_active = 1 AND (erp_product_id IN ($place1) OR erp_sku IN ($place2))";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($erpIds, $skus));
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!empty($r['erp_product_id'])) {
                $slugMap['id:' . (int) $r['erp_product_id']] = $r['slug'];
            }
            if (!empty($r['erp_sku'])) {
                $slugMap['sku:' . $r['erp_sku']] = $r['slug'];
            }
        }
    } catch (Throwable $e) {
        $slugMap = [];
    }
}
?>

<section class="py-5 md:py-6 bg-gradient-to-br from-red-50 to-amber-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-0">
                <div class="bg-gradient-to-r from-red-600 to-orange-500 text-white px-4 py-2 font-heading font-black text-sm md:text-base flex items-center gap-2 rounded-l-lg shadow-md heading-scale">
                    <i class="fas fa-fire-flame-curved text-amber-200"></i> Top sellers · last 7 days
                </div>
                <div class="w-0 h-0 border-t-[18px] border-b-[18px] border-l-[12px] border-t-orange-500 border-b-orange-500 border-l-transparent rotate-180"></div>
                <span class="ml-3 bg-white text-red-600 px-2.5 py-0.5 rounded-full font-bold text-[10px] uppercase shadow border border-red-100">Live from store</span>
            </div>
            <span class="text-xs text-gray-400 hidden sm:flex items-center gap-1"><i class="fas fa-tower-cell text-emerald-500"></i> ERP live</span>
        </div>

        <div class="border-2 border-red-600/20 rounded-xl p-3 bg-white">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 md:gap-4">
                <?php foreach ($topSellers as $idx => $row):
                    $erpId = (int) ($row['id'] ?? 0);
                    $sku = trim((string) ($row['sku'] ?? ''));
                    $slug = $slugMap['id:' . $erpId] ?? $slugMap['sku:' . $sku] ?? '';
                    $hrefAttr = $slug ? 'href="' . baseUrl() . '/product-detail.php?slug=' . htmlspecialchars((string) $slug, ENT_QUOTES, 'UTF-8') . '"' : '';
                    $name = htmlspecialchars(trim((string) ($row['name'] ?? '')), ENT_QUOTES, 'UTF-8');
                    $price = (float) ($row['price'] ?? 0);
                    $qty = (int) round((float) ($row['qty_sold'] ?? 0));
                    $orders = (int) ($row['orders'] ?? 0);
                    $img = (string) ($row['image_url'] ?? $row['image'] ?? '');
                ?>
                <div class="relative bg-white rounded-2xl border border-red-100 hover:border-red-300 hover:shadow-lg transition overflow-hidden">
                    <span class="absolute top-0 left-0 z-10 px-2 py-1 rounded-br-xl bg-gradient-to-r from-red-600 to-orange-500 text-white text-xs font-black">#<?= $idx + 1 ?></span>
                    <div class="aspect-square bg-gradient-to-b from-gray-50 to-white flex items-center justify-center p-3">
                        <?php if ($slug): ?><a <?= $hrefAttr ?> class="block w-full h-full"><?php endif; ?>
                            <?php if ($img !== ''): ?>
                            <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>" class="w-full h-full object-contain drop-shadow" loading="lazy">
                            <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-300"><i class="fas fa-image text-5xl"></i></div>
                            <?php endif; ?>
                        <?php if ($slug): ?></a><?php endif; ?>
                    </div>
                    <div class="px-3 pt-2 pb-3">
                        <div class="text-[10px] text-gray-400 font-mono uppercase tracking-wider"><?= htmlspecialchars($sku) ?></div>
                        <?php if ($slug): ?>
                        <a <?= $hrefAttr ?> class="block font-semibold text-sm text-gray-800 hover:text-red-600 line-clamp-2 min-h-[2.5em] leading-snug mt-0.5"><?= $name ?></a>
                        <?php else: ?>
                        <div class="font-semibold text-sm text-gray-800 line-clamp-2 min-h-[2.5em] leading-snug mt-0.5" title="Not yet on web (sell_online=N in ERP)"><?= $name ?></div>
                        <?php endif; ?>
                        <div class="flex items-center justify-between mt-2">
                            <span class="text-lg font-black text-red-600">฿<?= number_format($price, 0) ?></span>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">
                                <i class="fas fa-bolt mr-0.5"></i> <?= number_format($qty) ?> sold
                            </span>
                        </div>
                        <?php if ($orders > 0): ?>
                        <div class="mt-1 text-[10px] text-gray-400"><?= number_format($orders) ?> bills · 7 days</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
