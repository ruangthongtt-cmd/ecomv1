<?php
/**
 * cron/seo_booster.php
 *
 * Auto-fills meta_title / meta_description / meta_keywords for products
 * that don't have them yet, prioritizing the current top sellers in ERP.
 * Human-edited rows are protected: only rows with
 * `meta_auto_generated = 1` are eligible for refresh; rows with no meta
 * at all are eligible for initial fill.
 *
 * Every change is journaled to `marketing_seo_log` so the editorial team
 * can audit / roll back.
 *
 *   0 3 * * 1 php /path/to/cron/seo_booster.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/erp_widgets.php';

if ((string) setting('marketing_seo_booster_enabled', '0') !== '1') {
    fwrite(STDOUT, "[seo-booster] disabled.\n");
    exit(0);
}

$topN = max(5, (int) setting('marketing_seo_booster_top_n', '20'));
$periodDays = max(3, (int) setting('marketing_seo_booster_period_days', '14'));

$topSellers = erp_widgets_enabled() ? erp_top_sellers($periodDays, $topN) : [];
fwrite(STDOUT, "[seo-booster] erp_top_sellers count=" . count($topSellers) . "\n");

// Pick local products. If ERP returned data, match them by erp_product_id /
// erp_sku; otherwise fall back to "products with no meta yet, most popular
// by views in the last 30 days" so the booster works even without ERP.
$products = [];
if (!empty($topSellers)) {
    $ids = array_values(array_filter(array_map(static fn ($r) => (int) ($r['id'] ?? 0), $topSellers)));
    $skus = array_values(array_filter(array_map(static fn ($r) => trim((string) ($r['sku'] ?? '')), $topSellers)));
    if ($ids || $skus) {
        $place1 = $ids ? implode(',', array_fill(0, count($ids), '?')) : 'NULL';
        $place2 = $skus ? implode(',', array_fill(0, count($skus), '?')) : 'NULL';
        $sql = "SELECT p.id, p.name, p.name_en, p.name_th, p.slug, p.price, p.erp_sku, p.meta_title, p.meta_description,
                       p.meta_keywords, p.meta_auto_generated, c.name AS category_name
                  FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.is_active = 1
                   AND (p.erp_product_id IN ($place1) OR p.erp_sku IN ($place2))";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($ids, $skus));
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
if (empty($products)) {
    fwrite(STDOUT, "[seo-booster] falling back to local 'popular by views'.\n");
    $stmt = $pdo->prepare("SELECT p.id, p.name, p.name_en, p.name_th, p.slug, p.price, p.erp_sku,
                                  p.meta_title, p.meta_description, p.meta_keywords, p.meta_auto_generated,
                                  c.name AS category_name
                             FROM products p
                        LEFT JOIN categories c ON c.id = p.category_id
                            WHERE p.is_active = 1
                              AND (p.meta_title IS NULL OR p.meta_title = ''
                                   OR p.meta_description IS NULL OR p.meta_description = '')
                            ORDER BY p.views DESC, p.id DESC
                            LIMIT ?");
    $stmt->bindValue(1, $topN, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$updated = 0; $skippedHuman = 0; $skippedNoChange = 0;
$logStmt = $pdo->prepare("INSERT INTO marketing_seo_log (product_id, field, old_value, new_value, reason) VALUES (?, ?, ?, ?, ?)");
$updateStmt = $pdo->prepare("UPDATE products SET meta_title = ?, meta_description = ?, meta_keywords = ?, meta_auto_generated = 1 WHERE id = ?");

foreach ($products as $p) {
    $name = trim((string) ($p['name_en'] ?: $p['name'])) ?: 'Product';
    $category = trim((string) ($p['category_name'] ?? '')) ?: 'Thailand shop';
    $price = (float) ($p['price'] ?? 0);
    $sku = trim((string) ($p['erp_sku'] ?? ''));

    $hasHumanMeta = !empty($p['meta_title']) && (int) $p['meta_auto_generated'] !== 1;
    if ($hasHumanMeta) { $skippedHuman++; continue; }

    $newTitle = buildSeoTitle($name, $category, $price);
    $newDesc  = buildSeoDescription($name, $category, $price, $sku);
    $newKw    = buildSeoKeywords($name, $category);

    $oldTitle = trim((string) ($p['meta_title'] ?? ''));
    $oldDesc = trim((string) ($p['meta_description'] ?? ''));
    $oldKw = trim((string) ($p['meta_keywords'] ?? ''));

    if ($newTitle === $oldTitle && $newDesc === $oldDesc && $newKw === $oldKw) { $skippedNoChange++; continue; }

    $updateStmt->execute([$newTitle, $newDesc, $newKw, (int) $p['id']]);
    if ($newTitle !== $oldTitle) $logStmt->execute([(int) $p['id'], 'meta_title', $oldTitle, $newTitle, 'top_seller']);
    if ($newDesc !== $oldDesc)   $logStmt->execute([(int) $p['id'], 'meta_description', $oldDesc, $newDesc, 'top_seller']);
    if ($newKw !== $oldKw)       $logStmt->execute([(int) $p['id'], 'meta_keywords', $oldKw, $newKw, 'top_seller']);

    $updated++;
    fwrite(STDOUT, "[seo-booster] #{$p['id']} · " . substr($newTitle, 0, 80) . "\n");
}

fwrite(STDOUT, "[seo-booster] updated=$updated skipped_human=$skippedHuman skipped_no_change=$skippedNoChange\n");
exit(0);


// ── Helpers ─────────────────────────────────────────────────────────────

function buildSeoTitle(string $name, string $category, float $price): string
{
    $priceStr = $price > 0 ? ' ฿' . number_format($price, 0) : '';
    // Title goal: 50-60 chars.
    $base = $name . $priceStr . ' | 100 Baht Shop Thailand';
    if (mb_strlen($base) > 70) {
        $base = mb_substr($name, 0, 35) . $priceStr . ' | 100 Baht Shop';
    }
    return $base;
}

function buildSeoDescription(string $name, string $category, float $price, string $sku): string
{
    $priceStr = $price > 0 ? ' Only ฿' . number_format($price, 0) . '.' : '';
    $skuStr = $sku !== '' ? " SKU {$sku}." : '';
    $desc = "Buy {$name} at 100 Baht Shop Thailand.{$priceStr} Premium {$category} products with mix & match deals, wholesale pricing, and worldwide shipping.{$skuStr} Visit our stores in Phuket, Pattaya & online.";
    // SEO sweet spot: 140-160 chars.
    if (mb_strlen($desc) > 300) $desc = mb_substr($desc, 0, 297) . '…';
    return $desc;
}

function buildSeoKeywords(string $name, string $category): string
{
    $parts = [
        trim($name),
        trim($category),
        '100 baht shop',
        '100bahtshop',
        'thailand souvenir',
        'mix and match',
        strtolower($category) . ' thailand',
    ];
    $parts = array_unique(array_filter(array_map('trim', $parts)));
    return implode(', ', $parts);
}
