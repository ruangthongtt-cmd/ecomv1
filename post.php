<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$slug = trim($_GET['slug'] ?? '');
$post = ($slug !== '' && posts_table_exists()) ? getPostBySlugPublished($slug) : null;

$pageMetaDescription = '';
$pageRobots = 'index, follow';
$pageCanonicalUrl = '';
$pageOgTitle = '';
$pageOgDescription = '';
$pageOgImage = '';
$pageOgType = 'article';
$pageOgUrl = '';
$pageArticlePublishedTime = '';

if ($post) {
    $postTitle = post_localized_field($post, 'title');
    $metaTitleLoc = trim(localized_field($post, 'meta_title', null, 'meta_title'));
    $pageTitle = $metaTitleLoc !== '' ? $metaTitleLoc : $postTitle;
    $pageMetaKeywords = trim(localized_field($post, 'meta_keywords', null, 'meta_keywords'));
    $desc = trim(localized_field($post, 'meta_description', null, 'meta_description'));
    if ($desc === '') {
        $ex = post_localized_field($post, 'excerpt');
        if ($ex !== '') {
            $desc = mb_substr(strip_tags($ex), 0, 300);
        } else {
            $desc = mb_substr(strip_tags(post_localized_field($post, 'body')), 0, 300);
        }
    }
    $pageMetaDescription = $desc;
    $pageRobots = trim((string) ($post['robots'] ?? '')) ?: 'index, follow';
    $canon = trim((string) ($post['canonical_url'] ?? ''));
    $pageCanonicalUrl = $canon !== '' ? $canon : (rtrim(baseUrl(), '/') . '/post.php?slug=' . rawurlencode($post['slug']));
    $pageOgUrl = $pageCanonicalUrl;
    $pageOgTitle = $metaTitleLoc !== '' ? $metaTitleLoc : $postTitle;
    $pageOgDescription = $desc;
    $og = trim((string) ($post['og_image'] ?? ''));
    if ($og === '') {
        $og = trim((string) ($post['featured_image'] ?? ''));
    }
    if ($og !== '') {
        $pageOgImage = storefront_share_image_url($og);
    }
    if ($pageOgImage === '') {
        $pageOgImage = storefront_share_image_url(storefront_logo_url());
    }
    if (!empty($post['published_at'])) {
        $pageArticlePublishedTime = date('c', strtotime($post['published_at']));
    }

    $pageJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $postTitle,
        'description' => $desc,
        'image' => $pageOgImage,
        'mainEntityOfPage' => $pageCanonicalUrl,
        'datePublished' => $pageArticlePublishedTime ?: null,
        'dateModified' => !empty($post['updated_at']) ? date('c', strtotime($post['updated_at'])) : ($pageArticlePublishedTime ?: null),
        'publisher' => [
            '@type' => 'Organization',
            'name' => storefront_display_site_name() ?: '100 Baht Shop',
        ],
    ];
} else {
    http_response_code(404);
    $pageTitle = t('news_not_found');
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto px-4 py-8 md:py-12">
    <?php if (!$post): ?>
    <div class="text-center py-16">
        <i class="fas fa-file-circle-xmark text-5xl text-gray-300 mb-4"></i>
        <h1 class="font-heading font-bold text-xl text-gray-800 mb-2"><?= e(t('news_not_found')) ?></h1>
        <a href="<?= htmlspecialchars(baseUrl() . '/news.php', ENT_QUOTES, 'UTF-8') ?>" class="text-brand-600 font-semibold hover:underline"><?= e(t('news_back_list')) ?></a>
    </div>
    <?php else: ?>
    <nav class="text-sm text-gray-500 mb-6">
        <a href="<?= htmlspecialchars(baseUrl() . '/news.php', ENT_QUOTES, 'UTF-8') ?>" class="hover:text-brand-600"><?= e(t('news_page_title')) ?></a>
        <span class="mx-2">/</span>
        <span class="text-gray-800"><?= e(post_localized_field($post, 'title')) ?></span>
    </nav>
    <?php
    $typeLabel = match ($post['type'] ?? 'news') {
        'pr' => t('news_type_pr'),
        'seo' => t('news_type_seo'),
        default => t('news_type_news'),
    };
    $dateStr = '';
    if (!empty($post['published_at'])) {
        $dateStr = date('j F Y', strtotime($post['published_at']));
    }
    $feat = trim($post['featured_image'] ?? '');
    $bodyHtml = post_localized_field($post, 'body');
    ?>
    <header class="mb-8">
        <span class="inline-block text-xs font-bold text-brand-600 mb-2"><?= e($typeLabel) ?></span>
        <h1 class="font-heading font-bold text-2xl md:text-3xl text-gray-900 mb-3"><?= e(post_localized_field($post, 'title')) ?></h1>
        <?php if ($dateStr !== ''): ?>
        <p class="text-sm text-gray-400"><i class="far fa-calendar-alt mr-1"></i><?= e($dateStr) ?></p>
        <?php endif; ?>
    </header>
    <?php if ($feat !== ''): ?>
    <div class="mb-8 rounded-2xl overflow-hidden border border-gray-100 shadow-sm">
        <img src="<?= htmlspecialchars(storefront_asset_src($feat), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-auto object-cover max-h-[420px] object-center">
    </div>
    <?php endif; ?>
    <div class="prose prose-slate max-w-none post-body text-gray-800 leading-relaxed">
        <?= $bodyHtml !== '' ? $bodyHtml : '<p class="text-gray-500">' . e(t('news_no_content')) . '</p>' ?>
    </div>
    <?php
    $nearbySlugs = post_nearby_store_slugs_from_json($post['nearby_store_slugs'] ?? null);
    $nearbyStores = $nearbySlugs !== [] ? getPublishedStoreLocationsBySlugsOrdered($nearbySlugs) : [];
    ?>
    <?php if ($nearbyStores !== []): ?>
    <section class="mt-10 pt-8 border-t border-gray-100 not-prose" aria-labelledby="post-nearby-stores-heading">
        <h2 id="post-nearby-stores-heading" class="font-heading font-bold text-lg text-gray-900 mb-4"><?= e(t('post_nearby_stores')) ?></h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php foreach ($nearbyStores as $nloc):
                $nname = location_localized_field($nloc, 'name');
                $naddr = location_localized_field($nloc, 'address');
                $nprov = $nloc['province_key'] ?? 'other';
                $nprovLabel = store_location_province_label($nprov);
                $nimg = trim($nloc['featured_image'] ?? '');
                $nhref = baseUrl() . '/location.php?slug=' . urlencode($nloc['slug']);
                ?>
            <article class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition">
                <a href="<?= htmlspecialchars($nhref, ENT_QUOTES, 'UTF-8') ?>" class="relative block aspect-[16/10] bg-gray-100 overflow-hidden">
                    <?php if ($nimg !== ''): ?>
                    <img src="<?= htmlspecialchars(storefront_asset_src($nimg), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover">
                    <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-gray-300"><i class="fas fa-store text-3xl"></i></div>
                    <?php endif; ?>
                    <span class="absolute bottom-2 left-2 bg-brand-600/90 text-white text-[10px] font-bold px-2 py-0.5 rounded"><?= e($nprovLabel) ?></span>
                </a>
                <div class="p-4 flex flex-col flex-1">
                    <h3 class="font-heading font-bold text-gray-900 text-sm leading-snug line-clamp-2 mb-2">
                        <a href="<?= htmlspecialchars($nhref, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-brand-600"><?= e($nname) ?></a>
                    </h3>
                    <?php if ($naddr !== ''): ?>
                    <p class="text-gray-500 text-xs line-clamp-2 mb-3 flex-1"><?= e($naddr) ?></p>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($nhref, ENT_QUOTES, 'UTF-8') ?>" class="text-brand-600 font-semibold text-xs hover:underline"><?= e(t('loc_card_details')) ?> <i class="fas fa-chevron-right text-[10px]"></i></a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    <div class="mt-10 pt-8 border-t border-gray-100">
        <a href="<?= htmlspecialchars(baseUrl() . '/news.php', ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-2 text-brand-600 font-semibold hover:underline">
            <i class="fas fa-arrow-left"></i> <?= e(t('news_back_list')) ?>
        </a>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
