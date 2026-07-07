<?php if (!isset($pdo)) require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/lang.php';
/** PTN branch pages: hide main-store cart, category bars, mobile bottom nav (set before including this file). */
if (!isset($ptnHideMainSiteCart)) {
    $ptnHideMainSiteCart = false;
}
$ptnHideMainSiteCart = !empty($ptnHideMainSiteCart);
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php $favHref = storefront_favicon_url(); ?>
    <?php if ($favHref): ?>
    <link rel="icon" href="<?= htmlspecialchars($favHref, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <?php
    // First-party analytics page context (read by assets/js/analytics.js).
    $__aType = $analyticsPageType ?? null;
    if ($__aType === null) {
        $__bn = basename($_SERVER['PHP_SELF'] ?? '');
        $__map = [
            'index.php' => 'home', 'products.php' => 'products', 'product-detail.php' => 'product',
            'cart.php' => 'cart', 'checkout.php' => 'checkout', 'location.php' => 'location',
            'locations.php' => 'locations', 'post.php' => 'post', 'news.php' => 'news',
            'contact.php' => 'contact', 'wholesale.php' => 'wholesale', 'order-tracking.php' => 'order_tracking',
        ];
        $__aType = $__map[$__bn] ?? 'other';
    }
    ?>
    <script>window.__ANALYTICS={pageType:<?= json_encode($__aType, JSON_UNESCAPED_UNICODE) ?>,refId:<?= (int) ($analyticsRefId ?? 0) ?>,lang:<?= json_encode(currentLang(), JSON_UNESCAPED_UNICODE) ?>};</script>
    <?php
    // ---- SEO bootstrap: fill from seo_pages, then defaults (canonical/keywords) ----
    $__seoName = $seoPageName ?? null;
    if ($__seoName === null) {
        $__seoMap = ['index.php' => 'home', 'products.php' => 'products', 'wholesale.php' => 'wholesale', 'contact.php' => 'contact', 'cart.php' => 'cart'];
        $__seoName = $__seoMap[basename($_SERVER['PHP_SELF'] ?? '')] ?? '';
    }
    if ($__seoName !== '') {
        try {
            $__seoStmt = $pdo->prepare('SELECT * FROM seo_pages WHERE page_name = ? LIMIT 1');
            $__seoStmt->execute([$__seoName]);
            $__seoRow = $__seoStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            $__seoRow = null;
        }
        if ($__seoRow) {
            if (empty($pageTitle) && !empty($__seoRow['meta_title'])) $pageTitle = $__seoRow['meta_title'];
            if (empty($pageMetaDescription) && !empty($__seoRow['meta_description'])) $pageMetaDescription = $__seoRow['meta_description'];
            if (empty($pageMetaKeywords) && !empty($__seoRow['meta_keywords'])) $pageMetaKeywords = $__seoRow['meta_keywords'];
            if (empty($pageOgTitle) && !empty($__seoRow['og_title'])) $pageOgTitle = $__seoRow['og_title'];
            if (empty($pageOgDescription) && !empty($__seoRow['og_description'])) $pageOgDescription = $__seoRow['og_description'];
            if (empty($pageOgImage) && !empty($__seoRow['og_image'])) $pageOgImage = $__seoRow['og_image'];
            if (empty($pageCanonicalUrl) && !empty($__seoRow['canonical_url'])) $pageCanonicalUrl = $__seoRow['canonical_url'];
            if (empty($pageRobots) && !empty($__seoRow['robots'])) $pageRobots = $__seoRow['robots'];
            if (empty($pageCustomHeadCode) && !empty($__seoRow['custom_head_code'])) $pageCustomHeadCode = $__seoRow['custom_head_code'];
        }
    }
    // Default canonical from current path (strip lang / tracking params).
    $__qsClean = $_GET;
    foreach (['lang', 'utm_source', 'utm_medium', 'utm_campaign', 'fbclid', 'gclid'] as $__drop) {
        unset($__qsClean[$__drop]);
    }
    $__pathOnly = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    if (empty($pageCanonicalUrl)) {
        $pageCanonicalUrl = rtrim(baseUrl(), '/') . $__pathOnly . (!empty($__qsClean) ? '?' . http_build_query($__qsClean) : '');
    }
    // Fallback OG image (share image / logo).
    if (empty($pageOgImage) && function_exists('storefront_share_image_url') && function_exists('storefront_logo_url')) {
        $__share = storefront_share_image_url(storefront_logo_url());
        if ($__share !== '') $pageOgImage = $__share;
    }
    ?>
    <title><?= e($pageTitle ?? '100 Baht Shop Thailand') ?> | Mix & Match Deals</title>
    <?php if (!empty($pageMetaDescription)): ?>
    <meta name="description" content="<?= e($pageMetaDescription) ?>">
    <?php endif; ?>
    <?php if (!empty($pageMetaKeywords)): ?>
    <meta name="keywords" content="<?= e($pageMetaKeywords) ?>">
    <?php endif; ?>
    <?php if (!empty($pageRobots)): ?>
    <meta name="robots" content="<?= e($pageRobots) ?>">
    <?php endif; ?>
    <?php if (!empty($pageCanonicalUrl)): ?>
    <link rel="canonical" href="<?= e($pageCanonicalUrl) ?>">
    <?php endif; ?>
    <?php
    // hreflang alternates (th/en/cn) + x-default.
    foreach (['th', 'en', 'cn'] as $__lc):
        $__altQs = array_merge($__qsClean, ['lang' => $__lc]);
        $__altHref = rtrim(baseUrl(), '/') . $__pathOnly . '?' . http_build_query($__altQs);
    ?>
    <link rel="alternate" hreflang="<?= $__lc ?>" href="<?= e($__altHref) ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($pageCanonicalUrl) ?>">
    <?php
    $__ogLocaleMap = ['th' => 'th_TH', 'en' => 'en_US', 'cn' => 'zh_CN'];
    $__curLocale = $__ogLocaleMap[currentLang()] ?? 'th_TH';
    ?>
    <meta property="og:locale" content="<?= e($__curLocale) ?>">
    <?php foreach ($__ogLocaleMap as $__lc => $__loc): if ($__lc === currentLang()) continue; ?>
    <meta property="og:locale:alternate" content="<?= e($__loc) ?>">
    <?php endforeach; ?>
    <?php
    $__pu = isset($pageOgUrl) ? trim((string) $pageOgUrl) : '';
    $__ogUrl = $__pu !== '' ? $__pu : (!empty($pageCanonicalUrl) ? $pageCanonicalUrl : '');
    if ($__ogUrl !== ''):
    ?>
    <meta property="og:url" content="<?= e($__ogUrl) ?>">
    <?php endif; ?>
    <?php if (!empty($pageOgTitle)): ?>
    <meta property="og:title" content="<?= e($pageOgTitle) ?>">
    <?php endif; ?>
    <?php if (!empty($pageOgDescription)): ?>
    <meta property="og:description" content="<?= e($pageOgDescription) ?>">
    <?php endif; ?>
    <?php if (!empty($pageOgImage)): ?>
    <meta property="og:image" content="<?= e($pageOgImage) ?>">
    <?php if (str_starts_with(strtolower($pageOgImage), 'https://')): ?>
    <meta property="og:image:secure_url" content="<?= e($pageOgImage) ?>">
    <?php endif; ?>
    <?php endif; ?>
    <?php $siteOgName = storefront_display_site_name(); ?>
    <?php if ($siteOgName !== ''): ?>
    <meta property="og:site_name" content="<?= e($siteOgName) ?>">
    <?php endif; ?>
    <meta property="og:type" content="<?= !empty($pageOgType) ? e($pageOgType) : 'website' ?>">
    <?php if (!empty($pageArticlePublishedTime) && isset($pageOgType) && $pageOgType === 'article'): ?>
    <meta property="article:published_time" content="<?= e($pageArticlePublishedTime) ?>">
    <?php endif; ?>
    <?php if (!empty($pageOgImage)): ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e(!empty($pageOgTitle) ? $pageOgTitle : ($pageTitle ?? '')) ?>">
    <?php if (!empty($pageOgDescription)): ?>
    <meta name="twitter:description" content="<?= e($pageOgDescription) ?>">
    <?php endif; ?>
    <meta name="twitter:image" content="<?= e($pageOgImage) ?>">
    <?php endif; ?>
    <?php $sfFontHref = storefront_combined_font_stylesheet_url(); ?>
    <?php if ($sfFontHref): ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="<?= htmlspecialchars($sfFontHref, ENT_QUOTES, 'UTF-8') ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="<?= htmlspecialchars($sfFontHref, ENT_QUOTES, 'UTF-8') ?>"></noscript>
    <?php endif; ?>
    <?php $sfTwStack = storefront_font_tailwind_stack(); ?>
    <link rel="stylesheet" href="<?= baseUrl() ?>/assets/css/tailwind.css?v=<?= e(asset_version('assets/css/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= baseUrl() ?>/assets/css/custom.css?v=<?= e(asset_version('assets/css/custom.css')) ?>">
    <?php $faCss = storefront_fontawesome_css_url(); ?>
    <?php if (str_starts_with($faCss, 'http')): ?>
    <?php endif; ?>
    <link rel="preload" href="<?= htmlspecialchars($faCss, ENT_QUOTES, 'UTF-8') ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="<?= htmlspecialchars($faCss, ENT_QUOTES, 'UTF-8') ?>"></noscript>
    <?php
    $fontBase = intval(setting('font_size_base', 16));
    $headingScale = setting('font_heading_scale', 'normal');
    $priceScale = setting('font_price_scale', 'normal');
    $hScale = $headingScale === 'xlarge' ? 1.4 : ($headingScale === 'large' ? 1.2 : 1.0);
    $pScale = $priceScale === 'xlarge' ? 1.5 : ($priceScale === 'large' ? 1.25 : 1.0);
    ?>
    <style>
        html {
            font-size: <?= $fontBase ?>px !important;
        }
        :root {
            --heading-scale: <?= $hScale ?>;
            --price-scale: <?= $pScale ?>;
        }
        .heading-scale { transform: scale(var(--heading-scale)); transform-origin: left center; }
        .price-scale   { transform: scale(var(--price-scale)); transform-origin: left bottom; }
        body.font-body { font-family: <?= htmlspecialchars(storefront_font_family_css(), ENT_QUOTES, 'UTF-8') ?> !important; }
    </style>
    <?php
    // ---- JSON-LD: Organization (site-wide) + any per-page graph ----
    $__orgName = function_exists('storefront_display_site_name') ? storefront_display_site_name() : '100 Baht Shop';
    $__orgLogo = (function_exists('storefront_share_image_url') && function_exists('storefront_logo_url')) ? storefront_share_image_url(storefront_logo_url()) : '';
    $__org = [
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        'name'     => $__orgName !== '' ? $__orgName : '100 Baht Shop',
        'url'      => rtrim(baseUrl(), '/') . '/',
    ];
    if ($__orgLogo !== '') {
        $__org['logo'] = $__orgLogo;
    }
    $__sameAs = array_values(array_filter([
        trim((string) setting('contact_facebook', '')),
        trim((string) setting('contact_instagram', '')),
        trim((string) setting('contact_tiktok', '')),
    ], fn ($u) => preg_match('#^https?://#i', $u)));
    if ($__sameAs) {
        $__org['sameAs'] = $__sameAs;
    }
    $__jsonLdGraph = [$__org];
    if (!empty($pageJsonLd) && is_array($pageJsonLd)) {
        // Allow either a single object or a list of objects.
        if (isset($pageJsonLd['@type'])) {
            $__jsonLdGraph[] = $pageJsonLd;
        } else {
            foreach ($pageJsonLd as $__node) {
                if (is_array($__node)) $__jsonLdGraph[] = $__node;
            }
        }
    }
    foreach ($__jsonLdGraph as $__node):
    ?>
    <script type="application/ld+json"><?= json_encode($__node, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php endforeach; ?>
    <?php if (!empty($pageCustomHeadCode)): ?>
    <?= $pageCustomHeadCode ?>

    <?php endif; ?>
</head>
<body class="font-body bg-gray-50 text-gray-800 min-h-screen flex flex-col <?= $ptnHideMainSiteCart ? 'pb-0' : 'pb-16 md:pb-0' ?>">
<?php
$hdrPhone = trim(setting('contact_phone', ''));
$hdrEmail = trim(setting('contact_email', ''));
$hdrLine = trim(setting('contact_line', ''));
$hdrLineUrl = '';
if ($hdrLine !== '') {
    $hdrLineUrl = preg_match('#^https?://#i', $hdrLine) ? $hdrLine : 'https://line.me/R/ti/p/@' . ltrim($hdrLine, '@');
}
$siteName = storefront_display_site_name();
$siteTagline = storefront_display_site_tagline();
$headerCategories = getCategories(true);
$langOrder = ['th', 'en', 'cn'];
$cartCount = getCartCount();
$selfBase = basename($_SERVER['PHP_SELF'] ?? '');
$catId = isset($_GET['category']) ? (int) $_GET['category'] : 0;
?>

<header class="sticky top-0 z-50 shadow-lg font-body">
    <!-- Tier 1: utility (dark red) — desktop/tablet only; mobile uses bottom nav + hamburger -->
    <div class="hidden md:block bg-[#6b0f14] text-white/95 text-[11px] lg:text-xs border-b border-black/10">
        <div class="max-w-7xl mx-auto px-3 lg:px-4 py-2">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2 lg:gap-4">
                <div class="flex flex-wrap items-center justify-center lg:justify-start gap-x-4 gap-y-1">
                    <?php if ($hdrPhone !== ''): ?>
                    <a href="tel:<?= preg_replace('/\s+/', '', $hdrPhone) ?>" class="inline-flex items-center gap-1.5 hover:text-amber-300 transition shrink-0">
                        <i class="fas fa-phone text-[10px] opacity-90"></i><span><?= htmlspecialchars($hdrPhone) ?></span>
                    </a>
                    <?php endif; ?>
                    <?php if ($hdrEmail !== ''): ?>
                    <a href="mailto:<?= htmlspecialchars($hdrEmail) ?>" class="inline-flex items-center gap-1.5 hover:text-amber-300 transition shrink-0 max-w-[220px] truncate" title="<?= htmlspecialchars($hdrEmail) ?>">
                        <i class="fas fa-envelope text-[10px] opacity-90"></i><span class="truncate"><?= htmlspecialchars($hdrEmail) ?></span>
                    </a>
                    <?php endif; ?>
                </div>
                <div class="flex justify-center order-first lg:order-none lg:flex-1 lg:px-4 px-1">
                    <span class="inline-flex items-center gap-1.5 font-medium text-white text-center leading-snug">
                        <i class="fas fa-truck text-amber-400/90 shrink-0"></i><span class="break-words"><?= t('header_free_ship_full') ?></span>
                    </span>
                </div>
                <div class="flex flex-wrap items-center justify-center lg:justify-end gap-x-3 gap-y-1.5">
                    <?php if ($hdrLineUrl !== ''): ?>
                    <a href="<?= htmlspecialchars($hdrLineUrl) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 hover:text-[#06C755] transition font-medium">
                        <i class="fab fa-line"></i><span class="max-w-[120px] truncate"><?= htmlspecialchars(ltrim($hdrLine, '@')) ?></span>
                    </a>
                    <?php endif; ?>
                    <a href="<?= baseUrl() ?>/order-tracking.php" class="inline-flex items-center gap-1 hover:text-amber-300 transition">
                        <i class="fas fa-truck-fast"></i><span><?= t('header_track_order') ?></span>
                    </a>
                    <a href="<?= baseUrl() ?>/contact.php" class="inline-flex items-center gap-1 hover:text-amber-300 transition">
                        <i class="fas fa-rotate-left"></i><span><?= t('header_claim_return') ?></span>
                    </a>
                    <span class="hidden lg:inline text-white/40">|</span>
                    <div class="inline-flex items-center gap-1 pl-1">
                        <span class="text-white/70 mr-0.5"><?= t('header_language') ?></span>
                        <?php foreach ($langOrder as $code):
                            if (!isset($languages[$code])) {
                                continue;
                            }
                            $info = $languages[$code];
                            $active = currentLang() === $code;
                            ?>
                        <a href="<?= langUrl($code) ?>" class="px-1.5 py-0.5 rounded font-semibold transition <?= $active ? 'text-amber-300 bg-white/10' : 'text-white/85 hover:text-amber-200' ?>"><?= $info['short'] ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tier 2: logo + search + actions (red gradient) -->
    <div class="bg-gradient-to-b from-[#ff2a2a] via-[#e30613] to-[#b8070f] text-white">
        <div class="max-w-7xl mx-auto px-3 md:px-4 py-2 md:py-4">
            <div class="flex items-center gap-2 md:gap-5">
                <a href="<?= baseUrl() ?>/" class="flex items-center gap-2 md:gap-3 min-w-0 flex-shrink-0 md:flex-initial md:max-w-[min(100%,22rem)] lg:max-w-md group">
                    <div class="flex-shrink-0 w-9 h-9 md:w-14 md:h-14 rounded-full bg-white/15 ring-2 ring-white/35 flex items-center justify-center overflow-hidden shadow-md group-hover:ring-amber-400/50 transition">
                        <img src="<?= e(storefront_logo_url()) ?>" alt="<?= e($siteName) ?>" class="w-full h-full object-cover rounded-full" width="56" height="56" decoding="async">
                    </div>
                    <div class="min-w-0 leading-tight flex-1 hidden sm:block md:block">
                        <div class="font-heading font-bold text-sm md:text-xl text-white tracking-tight truncate"><?= e($siteName) ?></div>
                        <div class="font-heading text-[10px] md:text-xs font-medium text-amber-300/95 truncate"><?= e($siteTagline) ?></div>
                    </div>
                </a>

                <form action="<?= baseUrl() ?>/products.php" method="GET" class="hidden md:flex flex-1 max-w-2xl mx-auto relative">
                    <input type="text" name="search" placeholder="<?= t('search') ?>" value="<?= e($_GET['search'] ?? '') ?>"
                        class="w-full pl-5 pr-14 py-2.5 rounded-full border-0 text-sm text-gray-800 placeholder:text-gray-400 shadow-inner bg-white focus:outline-none focus:ring-2 focus:ring-amber-400/80">
                    <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-[#ff9500] hover:bg-[#e68600] text-white flex items-center justify-center shadow-md transition" aria-label="<?= t('search') ?>">
                        <i class="fas fa-search text-sm"></i>
                    </button>
                </form>

                <div class="flex items-center gap-1 md:gap-2 flex-shrink-0 ml-auto">
                    <!-- Mobile: site name inline -->
                    <div class="sm:hidden leading-tight mr-1 min-w-0 flex-1 overflow-hidden">
                        <div class="font-heading font-bold text-sm text-white tracking-tight truncate"><?= e($siteName) ?></div>
                    </div>

                    <div class="md:hidden relative">
                        <button type="button" class="p-1.5 text-white/90 hover:text-white" id="lang-toggle" aria-label="<?= t('header_language') ?>">
                            <span class="text-base leading-none"><?= $languages[currentLang()]['flag'] ?></span>
                        </button>
                        <div id="lang-dropdown" class="hidden absolute right-0 top-full mt-1 bg-white shadow-xl rounded-xl border border-gray-100 py-1 w-40 z-[60]">
                            <?php foreach ($langOrder as $code):
                                if (!isset($languages[$code])) {
                                    continue;
                                }
                                $info = $languages[$code]; ?>
                            <a href="<?= langUrl($code) ?>" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-50 text-sm text-gray-800 <?= currentLang() === $code ? 'font-bold text-brand-600' : '' ?>">
                                <span class="text-base leading-none"><?= $info['flag'] ?></span> <?= $info['name'] ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <a href="<?= baseUrl() ?>/order-tracking.php" class="hidden lg:flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg hover:bg-white/10 transition text-[10px] font-semibold text-center leading-tight max-w-[72px]">
                        <i class="fas fa-truck text-lg"></i><span><?= t('header_track_order') ?></span>
                    </a>
                    <a href="<?= baseUrl() ?>/contact.php" class="hidden lg:flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg hover:bg-white/10 transition text-[10px] font-semibold text-center leading-tight max-w-[72px]">
                        <i class="fas fa-rotate-left text-lg"></i><span><?= t('header_claim_return') ?></span>
                    </a>

                    <?php if (isLoggedIn()): ?>
                    <a href="<?= baseUrl() ?>/account.php" class="hidden md:flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg hover:bg-white/10 transition text-[10px] font-semibold text-center leading-tight max-w-[76px]">
                        <i class="fas fa-user-circle text-lg"></i><span class="truncate max-w-full"><?= e($_SESSION['customer_name'] ?? t('account')) ?></span>
                    </a>
                    <?php else: ?>
                    <a href="<?= baseUrl() ?>/login.php" class="hidden md:flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg hover:bg-white/10 transition text-[10px] font-semibold text-center leading-tight">
                        <i class="fas fa-user text-lg"></i><span><?= t('login') ?></span>
                    </a>
                    <?php endif; ?>

                    <?php if (!$ptnHideMainSiteCart): ?>
                    <!-- Mobile cart icon prominent -->
                    <a href="<?= baseUrl() ?>/cart.php" class="md:hidden relative p-1.5 text-white" aria-label="<?= t('cart') ?>">
                        <i class="fas fa-shopping-cart text-[22px]"></i>
                        <span class="cart-badge absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-gold-400 text-red-900 text-[10px] font-extrabold rounded-full <?= $cartCount > 0 ? 'flex' : 'hidden' ?> items-center justify-center ring-2 ring-brand-600 shadow-sm" id="cart-badge-mobile"><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
                    </a>
                    <a href="<?= baseUrl() ?>/cart.php" class="hidden md:inline-flex relative p-2 md:p-2.5 text-white hover:text-amber-200 transition items-center justify-center" aria-label="<?= t('cart') ?>">
                        <i class="fas fa-shopping-cart text-xl md:text-2xl"></i>
                        <?php if ($cartCount > 0): ?>
                        <span class="absolute top-0 right-0 min-w-[1.25rem] h-5 px-1 bg-amber-400 text-red-900 text-[10px] font-extrabold rounded-full flex items-center justify-center ring-2 ring-white/90 shadow-sm cart-badge" id="cart-badge"><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>

                    <button type="button" id="mobile-menu-btn" class="md:hidden p-1.5 text-white hover:text-amber-200" aria-label="Menu">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
            <!-- Mobile search bar (pill style, Stitch) -->
            <form action="<?= baseUrl() ?>/products.php" method="GET" class="mt-2 md:hidden relative w-full">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"><i class="fas fa-search text-sm"></i></span>
                <input type="text" name="search" placeholder="<?= t('search') ?> <?= number_format(setting('total_products_count', 10000)) ?>+ items..." value="<?= e($_GET['search'] ?? '') ?>"
                    class="w-full pl-9 pr-11 py-2.5 rounded-full border-0 text-sm text-gray-800 placeholder:text-gray-400 bg-white shadow focus:outline-none focus:ring-2 focus:ring-amber-400/80">
                <button type="submit" class="absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#ff9500] hover:bg-[#e68600] text-white flex items-center justify-center shadow-md transition" aria-label="<?= t('search') ?>">
                    <i class="fas fa-search text-xs"></i>
                </button>
            </form>
        </div>
    </div>

    <?php if (!$ptnHideMainSiteCart): ?>
    <!-- Tier 3: categories (dark red) -->
    <nav class="hidden md:block bg-[#5c0d12] border-t border-black/15 text-white text-xs font-semibold tracking-wide">
        <div class="max-w-7xl mx-auto px-2">
            <ul class="flex items-stretch overflow-x-auto scrollbar-hide gap-0">
                <li class="flex-shrink-0">
                    <a href="<?= baseUrl() ?>/products.php" class="flex flex-row items-center justify-center gap-2 px-3 py-2.5 hover:bg-white/10 transition whitespace-nowrap <?= $selfBase === 'products.php' && $catId === 0 && empty($_GET['deal']) ? 'bg-white/15' : '' ?>">
                        <i class="fas fa-th-large text-sm text-amber-300/90"></i><span><?= t('all_products') ?></span>
                    </a>
                </li>
                <?php foreach ($headerCategories as $hc):
                    if ((int) ($hc['product_count'] ?? 0) < 1) {
                        continue;
                    }
                    $cname = category_display_name($hc);
                    $cicon = trim((string) ($hc['icon'] ?? ''));
                    if ($cicon === '') {
                        $cicon = 'fas fa-tag';
                    }
                    $isCat = $selfBase === 'products.php' && $catId === (int) $hc['id'];
                    ?>
                <li class="flex-shrink-0 border-l border-white/10">
                    <a href="<?= baseUrl() ?>/products.php?category=<?= (int) $hc['id'] ?>" class="flex flex-row items-center justify-center gap-2 px-3 py-2.5 hover:bg-white/10 transition whitespace-nowrap max-w-[200px] lg:max-w-none <?= $isCat ? 'bg-white/15' : '' ?>" title="<?= e($cname) ?>">
                        <i class="<?= htmlspecialchars($cicon) ?> text-sm text-amber-300/90 shrink-0"></i><span class="leading-tight line-clamp-2"><?= e($cname) ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
                <li class="flex-shrink-0 border-l border-white/10">
                    <a href="<?= baseUrl() ?>/locations.php" class="flex flex-row items-center justify-center gap-2 px-3 py-2.5 hover:bg-white/10 transition whitespace-nowrap <?= ($selfBase === 'locations.php' || $selfBase === 'location.php') ? 'bg-white/15' : '' ?>">
                        <i class="fas fa-map-marker-alt text-sm text-amber-300/90"></i><span><?= t('locations_nav') ?></span>
                    </a>
                </li>
                <li class="flex-shrink-0 border-l border-white/10">
                    <a href="<?= baseUrl() ?>/news.php" class="flex flex-row items-center justify-center gap-2 px-3 py-2.5 hover:bg-white/10 transition whitespace-nowrap <?= ($selfBase === 'news.php' || $selfBase === 'post.php') ? 'bg-white/15' : '' ?>">
                        <i class="fas fa-newspaper text-sm text-amber-300/90"></i><span><?= t('news_nav') ?></span>
                    </a>
                </li>
                <li class="flex-shrink-0 border-l border-white/10">
                    <a href="<?= baseUrl() ?>/wholesale.php" class="flex flex-row items-center justify-center gap-2 px-3 py-2.5 hover:bg-white/10 transition whitespace-nowrap <?= $selfBase === 'wholesale.php' ? 'bg-white/15' : '' ?>">
                        <i class="fas fa-boxes-stacked text-sm text-amber-300/90"></i><span><?= t('wholesale') ?></span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Mobile: horizontal pill category chips (Stitch style — white bg, clean) -->
    <div class="md:hidden bg-white border-t border-gray-100 overflow-x-auto scrollbar-hide shadow-sm">
        <div class="flex items-center gap-2 py-2.5 px-3 min-w-min">
            <a href="<?= baseUrl() ?>/products.php"
               class="flex-shrink-0 flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition whitespace-nowrap border <?= $selfBase === 'products.php' && $catId === 0 && empty($_GET['deal']) ? 'bg-brand-600 text-white border-brand-600' : 'bg-gray-50 text-gray-600 border-gray-200 hover:border-brand-400' ?>">
                <i class="fas fa-th-large text-[10px]"></i><?= t('all_products') ?>
            </a>
            <?php foreach (array_slice($headerCategories, 0, 12) as $hc):
                if ((int) ($hc['product_count'] ?? 0) < 1) {
                    continue;
                }
                $cname = category_display_name($hc);
                $cicon = trim((string) ($hc['icon'] ?? '')) ?: 'fas fa-tag';
                $isCat = $selfBase === 'products.php' && $catId === (int) $hc['id'];
                ?>
            <a href="<?= baseUrl() ?>/products.php?category=<?= (int) $hc['id'] ?>"
               class="flex-shrink-0 flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition whitespace-nowrap border <?= $isCat ? 'bg-brand-600 text-white border-brand-600' : 'bg-gray-50 text-gray-600 border-gray-200 hover:border-brand-400' ?>">
                <i class="<?= htmlspecialchars($cicon) ?> text-[10px]"></i><span><?= e($cname) ?></span>
            </a>
            <?php endforeach; ?>
            <a href="<?= baseUrl() ?>/locations.php"
               class="flex-shrink-0 flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition whitespace-nowrap border <?= ($selfBase === 'locations.php' || $selfBase === 'location.php') ? 'bg-brand-600 text-white border-brand-600' : 'bg-gray-50 text-gray-600 border-gray-200 hover:border-brand-400' ?>">
                <i class="fas fa-map-marker-alt text-[10px]"></i><?= t('locations_nav') ?>
            </a>
        </div>
    </div>
    <?php endif; ?>
</header>

<!-- Mobile Side Menu -->
<div id="mobile-menu" class="fixed inset-0 bg-black/50 z-[60] hidden">
    <div class="absolute right-0 top-0 h-full w-80 max-w-full bg-white shadow-2xl overflow-y-auto" id="mobile-menu-panel">
        <div class="bg-gradient-to-r from-[#ff2a2a] to-[#b8070f] text-white p-4 flex items-center justify-between">
            <span class="font-heading font-bold text-sm truncate pr-2"><?= e($siteName) ?></span>
            <button type="button" id="mobile-menu-close" class="p-1 shrink-0 hover:text-amber-300" aria-label="Close"><i class="fas fa-times text-xl"></i></button>
        </div>
        <?php if (isLoggedIn()): ?>
        <div class="px-4 py-3 bg-gray-50 border-b flex items-center gap-3">
            <div class="w-10 h-10 bg-brand-100 rounded-full flex items-center justify-center">
                <span class="text-brand-600 font-bold"><?= strtoupper(substr($_SESSION['customer_name'], 0, 1)) ?></span>
            </div>
            <div>
                <div class="font-semibold text-sm"><?= e($_SESSION['customer_name']) ?></div>
                <a href="<?= baseUrl() ?>/account.php" class="text-brand-600 text-xs">View Profile →</a>
            </div>
        </div>
        <?php endif; ?>
        <div class="p-3 border-b">
            <form action="<?= baseUrl() ?>/products.php" method="GET" class="relative">
                <input type="text" name="search" placeholder="<?= t('search') ?>" class="w-full pl-4 pr-10 py-2.5 border border-gray-200 rounded-xl text-sm">
                <button type="submit" class="absolute right-3 top-2.5 text-brand-600"><i class="fas fa-search"></i></button>
            </form>
        </div>
        <nav class="p-3 space-y-0.5">
            <a href="<?= baseUrl() ?>/" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-home text-brand-600 w-5 text-center"></i> <?= t('home') ?></a>
            <a href="<?= baseUrl() ?>/products.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-th-large text-brand-600 w-5 text-center"></i> <?= t('all_products') ?></a>
            <p class="px-4 pt-2 pb-1 text-[11px] font-bold text-gray-400 uppercase tracking-wide"><?= t('mix_match') ?></p>
            <?php foreach (getDealGroups() as $dg):
                if ((int) $dg['id'] === 5) {
                    continue;
                } ?>
            <a href="<?= baseUrl() ?>/products.php?deal=<?= (int) $dg['id'] ?>" class="flex items-center gap-3 px-4 py-2 rounded-xl hover:bg-gray-50 text-sm font-medium pl-8"><i class="fas fa-fire text-orange-500 w-5 text-center"></i> <?= e($dg['badge_text'] ?: $dg['name']) ?></a>
            <?php endforeach; ?>
            <a href="<?= baseUrl() ?>/products.php?deal=5" class="flex items-center gap-3 px-4 py-2 rounded-xl hover:bg-gray-50 text-sm font-medium pl-8"><i class="fas fa-crown text-amber-500 w-5 text-center"></i> <?= t('premium') ?></a>
            <a href="<?= baseUrl() ?>/locations.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-map-marker-alt text-brand-600 w-5 text-center"></i> <?= t('locations_nav') ?></a>
            <a href="<?= baseUrl() ?>/news.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-newspaper text-brand-600 w-5 text-center"></i> <?= t('news_nav') ?></a>
            <a href="<?= baseUrl() ?>/wholesale.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-boxes-stacked text-brand-600 w-5 text-center"></i> <?= t('wholesale') ?></a>
            <a href="<?= baseUrl() ?>/order-tracking.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-truck text-brand-600 w-5 text-center"></i> <?= t('order_tracking') ?></a>
            <a href="<?= baseUrl() ?>/contact.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-envelope text-brand-600 w-5 text-center"></i> <?= t('contact') ?></a>
            <hr class="my-2">
            <?php if (isLoggedIn()): ?>
            <a href="<?= baseUrl() ?>/account.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-user text-brand-600 w-5 text-center"></i> <?= t('my_profile') ?></a>
            <a href="<?= baseUrl() ?>/account.php?logout=1" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-red-50 text-sm font-medium text-red-500"><i class="fas fa-sign-out-alt w-5 text-center"></i> <?= t('logout') ?></a>
            <?php else: ?>
            <a href="<?= baseUrl() ?>/login.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-sign-in-alt text-brand-600 w-5 text-center"></i> <?= t('login') ?></a>
            <a href="<?= baseUrl() ?>/register.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium"><i class="fas fa-user-plus text-brand-600 w-5 text-center"></i> <?= t('register') ?></a>
            <?php endif; ?>
        </nav>
    </div>
</div>

<!-- Flash Messages -->
<?php if (isset($_SESSION['flash'])): ?>
<div class="max-w-7xl mx-auto px-4 mt-3">
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl flex items-center gap-2 text-sm animate-fade-in shadow-sm">
        <i class="fas fa-check-circle text-green-500"></i>
        <span class="font-medium"><?= e($_SESSION['flash']) ?></span>
        <button onclick="this.parentElement.remove()" class="ml-auto text-green-400 hover:text-green-600"><i class="fas fa-times"></i></button>
    </div>
</div>
<?php unset($_SESSION['flash']); endif; ?>

<main class="flex-1">
