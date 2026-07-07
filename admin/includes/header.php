<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/admin_lang.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Admin';
$adminRole = $_SESSION['admin_role'] ?? 'staff';

function adminBaseUrl() {
    return rtrim(baseUrl(), '/') . '/admin';
}
function siteUrl() {
    return baseUrl();
}
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

$pendingOrderCount = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$newWholesaleCount = $pdo->query("SELECT COUNT(*) FROM wholesale_inquiries WHERE status = 'new'")->fetchColumn();
$totalCustomerCount = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$unreadChatCount = $pdo->query("SELECT COUNT(*) FROM chat_messages WHERE sender = 'customer' AND is_read = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="<?= $adLang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php $favHref = storefront_favicon_url(); ?>
    <?php if ($favHref): ?>
    <link rel="icon" href="<?= htmlspecialchars($favHref, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> | Admin - 100 Baht Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                colors: {
                    brand: { 50:'#fef2f2', 100:'#fee2e2', 200:'#fecaca', 500:'#ef4444', 600:'#E30613', 700:'#C8102E', 800:'#991b1b', 900:'#7f1d1d' },
                    sidebar: { bg: '#1e1b2e', hover: '#2d2a3e', active: '#3d3a4e' }
                }
            }}
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php $adminFontHref = admin_ui_font_stylesheet_url(); ?>
    <?php if ($adminFontHref): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($adminFontHref, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php $storefrontFontHref = storefront_font_stylesheet_url(); ?>
    <?php if ($storefrontFontHref): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($storefrontFontHref, ENT_QUOTES, 'UTF-8') ?>" id="storefront-font-preview-link">
    <?php endif; ?>
    <style>
        html { font-size: <?= admin_ui_font_size_px() ?>px !important; }
        body { font-family: <?= admin_ui_font_family_css() ?>; }
        .sidebar-link { transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-link:hover, .sidebar-link.active { background: rgba(255,255,255,0.08); border-left-color: #E30613; }
        .sidebar-link.active { background: rgba(255,255,255,0.12); font-weight: 600; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .sidebar-sub { padding-left: 2.5rem; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<div class="flex">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed lg:static inset-y-0 left-0 w-64 bg-sidebar-bg text-white transform -translate-x-full lg:translate-x-0 transition-transform z-40 overflow-y-auto flex flex-col">
        <div class="p-4 border-b border-white/10 flex-shrink-0">
            <div class="flex items-center gap-2.5">
                <img src="<?= htmlspecialchars(storefront_logo_url()) ?>" alt="Logo" class="h-10 w-auto rounded-lg">
                <div>
                    <div class="font-bold text-sm tracking-wide">ช้างสยาม</div>
                    <div class="text-gray-400 text-[10px] font-medium">100 Baht Shop Admin</div>
                </div>
            </div>
        </div>
        <nav class="flex-1 p-3 space-y-0.5 text-[13px]">
            <!-- ───────── 1. MAIN ───────── -->
            <div class="text-gray-500 text-[10px] font-bold uppercase tracking-wider px-4 pt-3 pb-1"><?= at('main') ?></div>
            <a href="<?= adminBaseUrl() ?>/index.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'index' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-chart-pie w-5 text-center text-sm"></i> <?= at('dashboard') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/orders.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'orders' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-shopping-bag w-5 text-center text-sm"></i> <?= at('orders') ?>
                <?php if ($pendingOrderCount > 0): ?><span class="ml-auto bg-brand-600 text-white text-[10px] font-bold rounded-full px-1.5 py-0.5 min-w-[18px] text-center"><?= $pendingOrderCount ?></span><?php endif; ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/customers.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'customers' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-users w-5 text-center text-sm"></i> <?= at('customers') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/livechat.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'livechat' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-comments w-5 text-center text-sm"></i> <?= at('livechat') ?>
                <span id="sidebar-chat-badge" class="<?= $unreadChatCount > 0 ? '' : 'hidden' ?> ml-auto bg-green-500 text-white text-[10px] font-bold rounded-full px-1.5 py-0.5 min-w-[18px] text-center animate-pulse"><?= $unreadChatCount ?></span>
            </a>

            <!-- ───────── 2. ANALYTICS ───────── -->
            <div class="text-gray-500 text-[10px] font-bold uppercase tracking-wider px-4 pt-4 pb-1"><?= at('nav_analytics') ?></div>
            <a href="<?= adminBaseUrl() ?>/analytics-dashboard.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= in_array($currentPage, ['analytics-dashboard','upload-data','erp-sales-sync']) ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-chart-line w-5 text-center text-sm"></i> Analytics Dashboard
            </a>
            <a href="<?= adminBaseUrl() ?>/erp-sales-sync.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'erp-sales-sync' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-tower-cell w-5 text-center text-[10px]"></i> ERP Sales Sync
            </a>
            <a href="<?= adminBaseUrl() ?>/upload-data.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'upload-data' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-file-upload w-5 text-center text-[10px]"></i> Upload Data (fallback)
            </a>
            <a href="<?= adminBaseUrl() ?>/sales-report.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'sales-report' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-table w-5 text-center text-sm"></i> Sales Report
            </a>
            <a href="<?= adminBaseUrl() ?>/branch-warroom.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'branch-warroom' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-chart-column w-5 text-center text-sm"></i> Branch War Room
            </a>
            <a href="<?= adminBaseUrl() ?>/web-analytics.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'web-analytics' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-globe w-5 text-center text-sm"></i> <?= at('web_analytics') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/short-links.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'short-links' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-link w-5 text-center text-sm"></i> Short Links
            </a>

            <!-- ───────── 3. CATALOG ───────── -->
            <div class="text-gray-500 text-[10px] font-bold uppercase tracking-wider px-4 pt-4 pb-1"><?= at('catalog') ?></div>
            <a href="<?= adminBaseUrl() ?>/products.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'products' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-box w-5 text-center text-sm"></i> <?= at('products') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/categories.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'categories' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-layer-group w-5 text-center text-sm"></i> <?= at('categories') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/deals.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'deals' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-fire w-5 text-center text-sm"></i> <?= at('deal_groups') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/banners.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'banners' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-images w-5 text-center text-sm"></i> <?= at('banners') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/brochure.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'brochure' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-book-open w-5 text-center text-sm"></i> E-Brochure
            </a>
            <a href="<?= adminBaseUrl() ?>/media.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'media' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-photo-film w-5 text-center text-sm"></i> <?= at('media_library') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/posts.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'posts' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-newspaper w-5 text-center text-sm"></i> <?= at('posts') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/locations.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= in_array($currentPage, ['locations','location-provinces']) ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-map-marker-alt w-5 text-center text-sm"></i> <?= at('store_locations') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/location-provinces.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'location-provinces' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-map w-5 text-center text-[10px]"></i> <?= at('location_provinces') ?>
            </a>

            <!-- ───────── 4. ERP & DATA ───────── -->
            <div class="text-gray-500 text-[10px] font-bold uppercase tracking-wider px-4 pt-4 pb-1"><?= at('erp_data') ?></div>
            <a href="<?= adminBaseUrl() ?>/erp-status.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= in_array($currentPage, ['erp-status','erp-category-map']) ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-cloud-arrow-down w-5 text-center text-sm"></i> ERP Sync
            </a>
            <a href="<?= adminBaseUrl() ?>/erp-category-map.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'erp-category-map' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-link w-5 text-center text-[10px]"></i> Category Mapping
            </a>
            <a href="<?= adminBaseUrl() ?>/erp-promotions.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'erp-promotions' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-tags w-5 text-center text-sm"></i> ERP Promotions
            </a>
            <a href="<?= adminBaseUrl() ?>/upload-products.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'upload-products' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-file-import w-5 text-center text-sm"></i> Upload Products (Excel)
            </a>
            <a href="<?= adminBaseUrl() ?>/branch-menu.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'branch-menu' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-qrcode w-5 text-center text-sm"></i> PTN Menu (QR)
            </a>

            <!-- ───────── 5. MARKETING ───────── -->
            <div class="text-gray-500 text-[10px] font-bold uppercase tracking-wider px-4 pt-4 pb-1"><?= at('marketing') ?></div>
            <a href="<?= adminBaseUrl() ?>/promotions.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= in_array($currentPage, ['promotions','promotion-products']) ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-percent w-5 text-center text-sm"></i> Promotion Engine
            </a>
            <a href="<?= adminBaseUrl() ?>/coupons.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'coupons' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-ticket w-5 text-center text-sm"></i> <?= at('coupons') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/review-campaigns.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= in_array($currentPage, ['review-campaigns','review-campaign-staff','review-campaign-feedback','review-campaign-dashboard','review-campaign-verify']) ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-star w-5 text-center text-sm"></i> <?= at('review_campaigns') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/review-campaign-dashboard.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'review-campaign-dashboard' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-chart-bar w-5 text-center text-[10px]"></i> Dashboard
            </a>
            <a href="<?= adminBaseUrl() ?>/review-campaign-verify.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'review-campaign-verify' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-ticket-alt w-5 text-center text-[10px]"></i> <?= at('verify_claim') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/survey-campaigns.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= in_array($currentPage, ['survey-campaigns','survey-dashboard','survey-responses']) ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-clipboard-question w-5 text-center text-sm"></i> <?= at('survey_campaigns') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/survey-dashboard.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'survey-dashboard' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-chart-pie w-5 text-center text-[10px]"></i> <?= at('survey_dashboard') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/survey-responses.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'survey-responses' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-list-check w-5 text-center text-[10px]"></i> <?= at('survey_responses') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/philippines-campaign.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= in_array($currentPage, ['philippines-campaign','philippines-applications','philippines-creators']) ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-flag w-5 text-center text-sm"></i> 🇵🇭 Philippines Ambassador
            </a>
            <a href="<?= adminBaseUrl() ?>/philippines-applications.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'philippines-applications' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-paper-plane w-5 text-center text-[10px]"></i> Applications
            </a>
            <a href="<?= adminBaseUrl() ?>/philippines-creators.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'philippines-creators' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-users w-5 text-center text-[10px]"></i> Creators & Ranking
            </a>
            <a href="<?= adminBaseUrl() ?>/marketing-broadcasts.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= in_array($currentPage, ['marketing-broadcasts','branch-alerts']) ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-bullhorn w-5 text-center text-sm"></i> Marketing Automation
            </a>
            <a href="<?= adminBaseUrl() ?>/marketing-broadcasts.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'marketing-broadcasts' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-paper-plane w-5 text-center text-[10px]"></i> Broadcasts
            </a>
            <a href="<?= adminBaseUrl() ?>/branch-alerts.php" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg <?= $currentPage == 'branch-alerts' ? 'active text-white' : 'text-gray-500 text-[12px]' ?>">
                <i class="fas fa-bell w-5 text-center text-[10px]"></i> Alert Subscribers
            </a>
            <a href="<?= adminBaseUrl() ?>/wholesale.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'wholesale' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-boxes-stacked w-5 text-center text-sm"></i> <?= at('wholesale') ?>
                <?php if ($newWholesaleCount > 0): ?><span class="ml-auto bg-purple-500 text-white text-[10px] font-bold rounded-full px-1.5 py-0.5 min-w-[18px] text-center"><?= $newWholesaleCount ?></span><?php endif; ?>
            </a>

            <!-- ───────── 6. SYSTEM ───────── -->
            <div class="text-gray-500 text-[10px] font-bold uppercase tracking-wider px-4 pt-4 pb-1"><?= at('system') ?></div>
            <a href="<?= adminBaseUrl() ?>/cron-dashboard.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'cron-dashboard' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-clock-rotate-left w-5 text-center text-sm"></i> Cron Hub
            </a>
            <a href="<?= adminBaseUrl() ?>/seo.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'seo' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-search w-5 text-center text-sm"></i> <?= at('seo') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/reports.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'reports' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-chart-bar w-5 text-center text-sm"></i> <?= at('reports') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/settings.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'settings' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-cog w-5 text-center text-sm"></i> <?= at('settings') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/settings.php?tab=payment" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg text-gray-500 text-[12px]">
                <i class="fas fa-credit-card w-5 text-center text-[10px]"></i> <?= at('payment') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/settings.php?tab=contact" class="sidebar-link sidebar-sub flex items-center gap-3 px-4 py-2 rounded-r-lg text-gray-500 text-[12px]">
                <i class="fas fa-address-book w-5 text-center text-[10px]"></i> <?= at('contact_us') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/admins.php" class="sidebar-link flex items-center gap-3 px-4 py-2.5 rounded-r-lg <?= $currentPage == 'admins' ? 'active text-white' : 'text-gray-400' ?>">
                <i class="fas fa-user-shield w-5 text-center text-sm"></i> <?= at('admin_users') ?>
            </a>
        </nav>
        <div class="p-3 border-t border-white/10 flex-shrink-0 space-y-0.5">
            <a href="<?= siteUrl() ?>/" target="_blank" class="sidebar-link flex items-center gap-3 px-4 py-2 rounded-r-lg text-gray-400 text-[13px]">
                <i class="fas fa-external-link-alt w-5 text-center text-sm"></i> <?= at('view_shop') ?>
            </a>
            <a href="<?= adminBaseUrl() ?>/logout.php" class="sidebar-link flex items-center gap-3 px-4 py-2 rounded-r-lg text-red-400 hover:text-red-300 text-[13px]">
                <i class="fas fa-sign-out-alt w-5 text-center text-sm"></i> <?= at('logout') ?>
            </a>
        </div>
    </aside>

    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden" onclick="toggleSidebar()"></div>

    <div class="flex-1 min-h-screen flex flex-col">
        <header class="bg-white border-b border-gray-200 px-4 lg:px-6 py-3 flex items-center justify-between sticky top-0 z-20 shadow-sm">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-brand-600 p-1">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <h1 class="text-base lg:text-lg font-bold text-gray-800 flex items-center gap-2">
                    <?= htmlspecialchars($pageTitle ?? 'Dashboard') ?>
                </h1>
            </div>
            <div class="flex items-center gap-3">
                <!-- Language Toggle -->
                <div class="flex items-center bg-gray-100 rounded-lg overflow-hidden text-xs">
                    <a href="<?= adminLangUrl('th') ?>" class="px-2.5 py-1.5 font-bold transition <?= $adLang === 'th' ? 'bg-brand-600 text-white' : 'text-gray-500 hover:bg-gray-200' ?>">
                        <svg class="w-4 h-3 inline-block rounded-sm mr-0.5" viewBox="0 0 900 600"><rect fill="#ED1C24" width="900" height="600"/><rect fill="#FFF" y="100" width="900" height="400"/><rect fill="#241D4F" y="200" width="900" height="200"/></svg>TH
                    </a>
                    <a href="<?= adminLangUrl('en') ?>" class="px-2.5 py-1.5 font-bold transition <?= $adLang === 'en' ? 'bg-brand-600 text-white' : 'text-gray-500 hover:bg-gray-200' ?>">
                        <svg class="w-4 h-3 inline-block rounded-sm mr-0.5" viewBox="0 0 60 30"><rect fill="#012169" width="60" height="30"/><path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/><path d="M0,0 L60,30" stroke="#C8102E" stroke-width="2"/><path d="M60,0 L0,30" stroke="#C8102E" stroke-width="2"/><path d="M30,0 v30 M0,15 h60" stroke="#fff" stroke-width="10"/><path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6"/></svg>EN
                    </a>
                </div>

                <a href="<?= adminBaseUrl() ?>/livechat.php" class="relative text-gray-400 hover:text-green-600 transition" title="Live Chat">
                    <i class="fas fa-comments text-lg"></i>
                    <span id="header-chat-badge" class="<?= $unreadChatCount > 0 ? '' : 'hidden' ?> absolute -top-1 -right-2 bg-green-500 text-white text-[9px] font-bold rounded-full min-w-[16px] h-4 flex items-center justify-center px-1 animate-pulse"><?= $unreadChatCount ?></span>
                </a>
                <a href="<?= adminBaseUrl() ?>/orders.php?status=pending" class="relative text-gray-400 hover:text-brand-600 transition" title="Orders">
                    <i class="fas fa-bell text-lg"></i>
                    <?php if ($pendingOrderCount > 0): ?><span class="absolute -top-1 -right-1 bg-brand-600 text-white text-[9px] font-bold rounded-full w-4 h-4 flex items-center justify-center"><?= $pendingOrderCount ?></span><?php endif; ?>
                </a>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-brand-600 rounded-lg flex items-center justify-center text-white text-sm font-bold shadow">
                        <?= strtoupper(substr($adminName, 0, 1)) ?>
                    </div>
                    <div class="hidden sm:block">
                        <div class="text-sm font-semibold text-gray-700"><?= htmlspecialchars($adminName) ?></div>
                        <div class="text-[10px] text-gray-400 capitalize"><?= htmlspecialchars($adminRole) ?></div>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 p-4 lg:p-6">
