<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('all_products');

$categories = getCategories(true);
$dealGroups = getDealGroups();
$selectedCategory = intval($_GET['category'] ?? 0);
$selectedDeal = intval($_GET['deal'] ?? 0);
$searchQuery = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

$where = ['p.is_active = 1'];
$params = [];

if ($selectedCategory > 0) { $where[] = 'p.category_id = ?'; $params[] = $selectedCategory; }
if ($selectedDeal > 0) { $where[] = 'p.deal_group_id = ?'; $params[] = $selectedDeal; }
if ($searchQuery) {
    $searchCols = ['p.name', 'p.name_en', 'p.name_th', 'p.name_cn', 'p.description', 'p.description_en', 'p.description_th', 'p.description_cn'];
    $searchClauses = [];
    $searchParams = [];
    foreach ($searchCols as $col) {
        $searchClauses[] = $col . ' LIKE ?';
        $searchParams[] = "%$searchQuery%";
    }
    $where[] = '(' . implode(' OR ', $searchClauses) . ')';
    $params = array_merge($params, $searchParams);
}

$orderBy = 'p.created_at DESC';
if ($sort === 'price_low') $orderBy = 'p.price ASC';
elseif ($sort === 'price_high') $orderBy = 'p.price DESC';
elseif ($sort === 'name') $orderBy = 'p.name ASC';

$whereStr = implode(' AND ', $where);

/**
 * Cross-language search columns may not exist on older schemas — try the
 * full multi-lang COUNT first and fall back to a plain name/description
 * filter if the query errors out.
 */
$totalProducts = 0;
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereStr");
    $countStmt->execute($params);
    $totalProducts = (int) $countStmt->fetchColumn();
} catch (PDOException $e) {
    $where = ['p.is_active = 1'];
    $params = [];
    if ($selectedCategory > 0) { $where[] = 'p.category_id = ?'; $params[] = $selectedCategory; }
    if ($selectedDeal > 0) { $where[] = 'p.deal_group_id = ?'; $params[] = $selectedDeal; }
    if ($searchQuery) {
        $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
        $params[] = "%$searchQuery%";
        $params[] = "%$searchQuery%";
    }
    $whereStr = implode(' AND ', $where);
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereStr");
    $countStmt->execute($params);
    $totalProducts = (int) $countStmt->fetchColumn();
}
$totalPages = ceil($totalProducts / $perPage);
$offset = ($page - 1) * $perPage;

$tail = " FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id WHERE $whereStr ORDER BY $orderBy LIMIT $perPage OFFSET $offset";
$selectVariants = [
    'SELECT p.*, c.name as category_name, c.name_th as category_name_th, c.name_cn as category_name_cn, c.slug as category_slug,
        dg.name as deal_name, dg.name_en as deal_name_en, dg.name_th as deal_name_th, dg.name_cn as deal_name_cn,
        dg.badge_text, dg.badge_text_en, dg.badge_text_th, dg.badge_text_cn,
        dg.quantity as deal_qty, dg.price as deal_price' . $tail,
    'SELECT p.*, c.name as category_name, c.name_th as category_name_th, NULL AS category_name_cn, c.slug as category_slug, dg.badge_text, dg.quantity as deal_qty, dg.price as deal_price' . $tail,
    'SELECT p.*, c.name as category_name, c.name_th as category_name_th, NULL AS category_name_cn, NULL AS category_slug, dg.badge_text, dg.quantity as deal_qty, dg.price as deal_price' . $tail,
];
$products = [];
foreach ($selectVariants as $sql) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();
        break;
    } catch (PDOException $e) {
        continue;
    }
}

$categoryName = '';
if ($selectedCategory > 0) {
    foreach ($categories as $c) {
        if ((int) $c['id'] === $selectedCategory) {
            $categoryName = category_display_name($c);
            break;
        }
    }
}
$dealName = '';
if ($selectedDeal > 0) {
    foreach ($dealGroups as $dg) {
        if ($dg['id'] == $selectedDeal) {
            $dealName = localized_field($dg, 'badge_text');
            if ($dealName === '') {
                $dealName = localized_field($dg, 'name');
            }
            break;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumb -->
<div class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 py-2.5">
        <div class="flex items-center gap-1.5 text-xs text-gray-400">
            <a href="<?= baseUrl() ?>/" class="hover:text-brand-600"><i class="fas fa-home"></i></a>
            <i class="fas fa-chevron-right text-[8px]"></i>
            <span class="text-gray-600 font-medium"><?= $categoryName ?: ($dealName ?: ($searchQuery ? "\"$searchQuery\"" : t('all_products'))) ?></span>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 py-6">

    <!-- MOBILE: Horizontal category chip scroll (Stitch style) -->
    <div class="md:hidden mb-4 -mx-4 px-4">
        <div class="flex gap-2 overflow-x-auto scrollbar-hide pb-1 snap-x">
            <?php
            $baseParams = [];
            if ($searchQuery) $baseParams['search'] = $searchQuery;
            if ($sort && $sort !== 'newest') $baseParams['sort'] = $sort;
            ?>
            <a href="<?= baseUrl() ?>/products.php<?= $baseParams ? '?' . http_build_query($baseParams) : '' ?>"
               class="flex-shrink-0 snap-start px-4 py-2 rounded-full text-xs font-semibold border transition whitespace-nowrap <?= !$selectedCategory && !$selectedDeal ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-600 border-gray-200 hover:border-brand-400' ?>">
                All
            </a>
            <?php foreach ($categories as $cat):
                $chipParams = $baseParams + ['category' => $cat['id']];
                $chipActive = $selectedCategory == $cat['id'] && !$selectedDeal;
            ?>
            <a href="<?= baseUrl() ?>/products.php?<?= http_build_query($chipParams) ?>"
               class="flex-shrink-0 snap-start px-4 py-2 rounded-full text-xs font-semibold border transition whitespace-nowrap <?= $chipActive ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-600 border-gray-200 hover:border-brand-400' ?>">
                <?= e(category_display_name($cat)) ?>
            </a>
            <?php endforeach; ?>
            <?php foreach ($dealGroups as $dg):
                $dealParams = $baseParams + ['deal' => $dg['id']];
                $dealActive = $selectedDeal == $dg['id'];
            ?>
            <a href="<?= baseUrl() ?>/products.php?<?= http_build_query($dealParams) ?>"
               class="flex-shrink-0 snap-start px-4 py-2 rounded-full text-xs font-semibold border transition whitespace-nowrap <?= $dealActive ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-600 border-gray-200 hover:border-brand-400' ?>">
                <i class="fas fa-fire text-orange-400 mr-0.5"></i><?= e(localized_field($dg, 'badge_text') ?: localized_field($dg, 'name')) ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="grid md:grid-cols-4 gap-6">
        <!-- Sidebar Filters (desktop only) -->
        <div class="hidden md:block md:col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sticky top-20">
                <!-- Search -->
                <form action="" method="GET" class="mb-4">
                    <div class="relative">
                        <input type="text" name="search" value="<?= e($searchQuery) ?>" placeholder="<?= t('search') ?>"
                            class="w-full border border-gray-200 rounded-lg pl-4 pr-9 py-2 text-sm">
                        <button type="submit" class="absolute right-2 top-2 text-gray-400"><i class="fas fa-search"></i></button>
                    </div>
                </form>

                <!-- Categories -->
                <h4 class="font-bold text-sm text-gray-800 mb-2 flex items-center gap-1.5"><i class="fas fa-th-large text-brand-500"></i> <?= t('categories') ?></h4>
                <ul class="space-y-0.5 text-sm mb-4 max-h-60 overflow-y-auto">
                    <li><a href="<?= baseUrl() ?>/products.php" class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-gray-50 <?= !$selectedCategory ? 'bg-brand-50 text-brand-600 font-semibold' : 'text-gray-600' ?>"><i class="fas fa-border-all w-4 text-xs"></i> <?= t('filter_all_categories') ?></a></li>
                    <?php foreach ($categories as $cat): ?>
                    <li><a href="<?= baseUrl() ?>/products.php?category=<?= $cat['id'] ?>" class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-gray-50 <?= $selectedCategory == $cat['id'] ? 'bg-brand-50 text-brand-600 font-semibold' : 'text-gray-600' ?>">
                        <?php $ic = e($cat['icon']) ?: 'fa-tag'; if (!str_contains($ic, 'fas ')) $ic = 'fas ' . $ic; ?><i class="<?= $ic ?> w-4 text-xs"></i> <?= e(category_display_name($cat)) ?>
                    </a></li>
                    <?php endforeach; ?>
                </ul>

                <!-- Deals -->
                <h4 class="font-bold text-sm text-gray-800 mb-2 flex items-center gap-1.5"><i class="fas fa-fire text-shopee-orange"></i> <?= t('deals_nav') ?></h4>
                <ul class="space-y-0.5 text-sm">
                    <?php foreach ($dealGroups as $dg): ?>
                    <li><a href="<?= baseUrl() ?>/products.php?deal=<?= $dg['id'] ?>" class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-gray-50 <?= $selectedDeal == $dg['id'] ? 'bg-brand-50 text-brand-600 font-semibold' : 'text-gray-600' ?>">
                        <span class="w-5 h-5 bg-brand-100 text-brand-600 rounded flex items-center justify-center text-[10px] font-bold"><?= $dg['quantity'] ?></span> <?= e(localized_field($dg, 'badge_text') ?: localized_field($dg, 'name')) ?>
                    </a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="md:col-span-3">
            <div class="flex items-center justify-between mb-4 bg-white rounded-xl px-4 py-2.5 border border-gray-100">
                <span class="text-sm text-gray-500"><?= number_format($totalProducts) ?> products</span>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-400 hidden sm:block">Sort:</span>
                    <select onchange="location.href=this.value" class="border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs text-gray-600">
                        <?php
                        $makeUrl = function($s) use ($selectedCategory, $selectedDeal, $searchQuery) {
                            $p = ['sort' => $s];
                            if ($selectedCategory) $p['category'] = $selectedCategory;
                            if ($selectedDeal) $p['deal'] = $selectedDeal;
                            if ($searchQuery) $p['search'] = $searchQuery;
                            return baseUrl() . '/products.php?' . http_build_query($p);
                        };
                        ?>
                        <option value="<?= $makeUrl('newest') ?>" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="<?= $makeUrl('price_low') ?>" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low</option>
                        <option value="<?= $makeUrl('price_high') ?>" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High</option>
                        <option value="<?= $makeUrl('name') ?>" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                    </select>
                </div>
            </div>

            <?php if (empty($products)): ?>
            <div class="bg-white rounded-2xl p-12 text-center border border-gray-100">
                <i class="fas fa-search text-4xl text-gray-200 mb-3"></i>
                <p class="text-gray-400 font-medium">No products found</p>
                <a href="<?= baseUrl() ?>/products.php" class="text-brand-600 text-sm font-semibold mt-2 inline-block">View all products →</a>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 md:gap-4">
                <?php foreach ($products as $product): ?>
                    <?php include __DIR__ . '/includes/_product_card.php'; ?>
                <?php endforeach; ?>
            </div>

            <!-- Pagination: standard on desktop, pill "load more" on mobile -->
            <?php if ($totalPages > 1): ?>
            <?php
            $makePageParams = function(int $p) use ($selectedCategory, $selectedDeal, $searchQuery, $sort): string {
                $ps = ['page' => $p];
                if ($selectedCategory) $ps['category'] = $selectedCategory;
                if ($selectedDeal) $ps['deal'] = $selectedDeal;
                if ($searchQuery) $ps['search'] = $searchQuery;
                if ($sort && $sort !== 'newest') $ps['sort'] = $sort;
                return baseUrl() . '/products.php?' . http_build_query($ps);
            };
            ?>
            <!-- Desktop pagination -->
            <div class="hidden md:flex justify-center mt-6 gap-1.5">
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                <a href="<?= $makePageParams($p) ?>" class="w-9 h-9 flex items-center justify-center rounded-lg text-sm font-medium transition <?= $p === $page ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
            <!-- Mobile: prev/next pill -->
            <div class="md:hidden flex justify-center gap-3 mt-6">
                <?php if ($page > 1): ?>
                <a href="<?= $makePageParams($page - 1) ?>" class="flex-1 max-w-[160px] py-2.5 rounded-full border border-gray-300 text-center text-sm font-semibold text-gray-600 hover:border-brand-500 hover:text-brand-600 transition">
                    <i class="fas fa-chevron-left text-xs mr-1"></i> Previous
                </a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                <a href="<?= $makePageParams($page + 1) ?>" class="flex-1 max-w-[160px] py-2.5 rounded-full border border-brand-600 text-center text-sm font-semibold text-brand-600 hover:bg-brand-600 hover:text-white transition">
                    Load More <i class="fas fa-chevron-down text-xs ml-1"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
