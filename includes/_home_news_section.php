<?php
/** @var list<array<string,mixed>> $homePosts */
if (empty($homePosts)) {
    return;
}
?>
<!-- News & Announcements (homepage) -->
<section class="py-6 md:py-8 bg-gray-50 border-t border-gray-100">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div class="flex items-center gap-2.5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm">
                    <i class="fas fa-bullhorn text-lg"></i>
                </span>
                <h2 class="font-heading font-black text-lg md:text-xl text-brand-600 heading-scale"><?= e(t('home_news_title')) ?></h2>
            </div>
            <a href="<?= htmlspecialchars(baseUrl() . '/news.php', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-sm font-bold text-brand-600 hover:text-brand-700 hover:underline shrink-0">
                <?= e(t('home_news_view_all')) ?> <i class="fas fa-chevron-right text-xs"></i>
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($homePosts as $p):
                $ptitle = post_localized_field($p, 'title');
                $pex = post_localized_field($p, 'excerpt');
                if ($pex === '') {
                    $body = post_localized_field($p, 'body');
                    $pex = $body !== '' ? mb_substr(strip_tags($body), 0, 140) . (mb_strlen(strip_tags($body)) > 140 ? '…' : '') : '';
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
            <article class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition-shadow">
                <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="block aspect-[1200/630] bg-gray-100 overflow-hidden shrink-0">
                    <?php if ($img !== ''): ?>
                    <img src="<?= htmlspecialchars(storefront_asset_src($img), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover">
                    <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                        <i class="fas fa-newspaper text-4xl"></i>
                    </div>
                    <?php endif; ?>
                </a>
                <div class="p-4 flex flex-col flex-1 min-h-0">
                    <div class="flex items-center justify-between gap-2 text-[11px] mb-2">
                        <span class="inline-flex items-center rounded-full bg-brand-50 text-brand-700 font-bold px-2 py-0.5 max-w-[58%] truncate"><?= e($typeLabel) ?></span>
                        <?php if ($dateStr !== ''): ?>
                        <span class="text-gray-400 whitespace-nowrap"><?= e($dateStr) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3 class="font-heading font-bold text-gray-900 text-sm leading-snug line-clamp-2 mb-2">
                        <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="hover:text-brand-600"><?= e($ptitle) ?></a>
                    </h3>
                    <?php if ($pex !== ''): ?>
                    <p class="text-gray-500 text-xs leading-relaxed line-clamp-2 mb-3 flex-1"><?= e($pex) ?></p>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-brand-600 font-semibold text-xs hover:underline mt-auto">
                        <?= e(t('news_read_more')) ?> <i class="fas fa-chevron-right text-[10px]"></i>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
