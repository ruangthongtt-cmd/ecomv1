<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$pageTitle = t('news_page_title');
$typeFilter = trim($_GET['type'] ?? '');
if ($typeFilter !== '' && !in_array($typeFilter, ['news', 'pr', 'seo'], true)) {
    $typeFilter = '';
}

$posts = [];
if (posts_table_exists()) {
    $posts = getPublishedPosts($typeFilter === '' ? null : $typeFilter, 100, 0);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 py-8 md:py-12">
    <h1 class="font-heading font-bold text-2xl md:text-3xl text-gray-800 mb-2"><?= e(t('news_page_title')) ?></h1>
    <p class="text-gray-500 text-sm mb-6"><?= e(t('news_page_subtitle')) ?></p>

    <div class="flex flex-wrap gap-2 mb-8">
        <?php
        $types = [
            '' => t('news_filter_all'),
            'news' => t('news_type_news'),
            'pr' => t('news_type_pr'),
            'seo' => t('news_type_seo'),
        ];
        foreach ($types as $tk => $label):
            $active = $typeFilter === $tk;
            $href = $tk === '' ? 'news.php' : 'news.php?type=' . urlencode($tk);
        ?>
        <a href="<?= htmlspecialchars(baseUrl() . '/' . $href, ENT_QUOTES, 'UTF-8') ?>"
            class="px-4 py-2 rounded-full text-sm font-semibold transition <?= $active ? 'bg-brand-600 text-white shadow' : 'bg-white border border-gray-200 text-gray-600 hover:border-brand-300' ?>">
            <?= e($label) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (!posts_table_exists()): ?>
    <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-4 text-sm">
        <?= e(t('news_db_missing')) ?>
    </div>
    <?php elseif (empty($posts)): ?>
    <div class="text-center py-16 text-gray-400">
        <i class="fas fa-newspaper text-4xl mb-3 opacity-50"></i>
        <p><?= e(t('news_empty')) ?></p>
    </div>
    <?php else: ?>
    <div class="space-y-4">
        <?php foreach ($posts as $p):
            $ptitle = post_localized_field($p, 'title');
            $pex = post_localized_field($p, 'excerpt');
            if ($pex === '') {
                $body = post_localized_field($p, 'body');
                $pex = $body !== '' ? mb_substr(strip_tags($body), 0, 180) . (mb_strlen(strip_tags($body)) > 180 ? '…' : '') : '';
            }
            $img = trim($p['featured_image'] ?? '');
            $href = baseUrl() . '/post.php?slug=' . urlencode($p['slug']);
            $typeLabel = match ($p['type'] ?? 'news') {
                'pr' => t('news_type_pr'),
                'seo' => t('news_type_seo'),
                default => t('news_type_news'),
            };
            $dateStr = '';
            if (!empty($p['published_at'])) {
                $dateStr = date('j M Y', strtotime($p['published_at']));
            } elseif (!empty($p['created_at'])) {
                $dateStr = date('j M Y', strtotime($p['created_at']));
            }
            ?>
        <article class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-md transition flex flex-col sm:flex-row">
            <?php if ($img !== ''): ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="sm:w-48 h-44 sm:h-auto shrink-0 bg-gray-100">
                <img src="<?= htmlspecialchars(storefront_asset_src($img), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover">
            </a>
            <?php endif; ?>
            <div class="p-5 flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-400 mb-2">
                    <span class="font-bold text-brand-600"><?= e($typeLabel) ?></span>
                    <?php if ($dateStr !== ''): ?><span><?= e($dateStr) ?></span><?php endif; ?>
                </div>
                <h2 class="font-heading font-bold text-lg text-gray-900 mb-2 line-clamp-2">
                    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-brand-600"><?= e($ptitle) ?></a>
                </h2>
                <?php if ($pex !== ''): ?>
                <p class="text-gray-600 text-sm line-clamp-3 mb-3"><?= e($pex) ?></p>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-1 text-brand-600 font-semibold text-sm hover:underline">
                    <?= e(t('news_read_more')) ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
