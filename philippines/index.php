<?php
require_once __DIR__ . '/includes/bootstrap.php';

$activePage        = 'home';
$pageTitle         = 'Philippines Ambassador Program | Thailand 100 Baht Shop';
$pageDescription   = 'Join the Thailand 100 Baht Shop Philippines Ambassador Program. Share your Thailand haul videos, climb the leaderboard, and earn exclusive rewards!';
$analyticsPageType = 'campaign_landing';
?>
<!DOCTYPE html>
<html lang="en">
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="bg-background text-on-background overflow-x-hidden" style="font-family:'Be Vietnam Pro',sans-serif;">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="pb-24">

    <!-- ── HERO ─────────────────────────────────────────────── -->
    <section class="bg-primary text-on-primary hero-pattern relative overflow-hidden pt-8 pb-10 px-container-margin">
        <!-- floating circle decorations -->
        <div class="absolute top-4 right-4 w-32 h-32 rounded-full bg-white/5"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 rounded-full bg-white/5 translate-y-1/2 -translate-x-1/4"></div>

        <!-- Ambassador badge -->
        <div class="inline-flex items-center gap-1 gold-shimmer text-on-secondary-fixed text-xs font-bold px-3 py-1 rounded-full mb-4 relative z-10">
            <span class="material-symbols-outlined text-sm">stars</span>
            100+ AMBASSADORS WORLDWIDE
        </div>

        <h1 class="text-display-lg font-black text-on-primary leading-tight mb-3 relative z-10">
            BECOME A<br>
            <span class="text-secondary-container">Philippines Ambassador</span><br>
            ChangSiam 100 Baht Shop Thailand Program
        </h1>

        <p class="text-body-md text-on-primary/80 mb-6 max-w-xs relative z-10">
            Share your Thailand shopping experience, go viral, and earn exclusive rewards — just for being you!
        </p>

        <!-- CTA buttons -->
        <div class="flex gap-3 flex-wrap relative z-10">
            <a href="apply.php"
               class="gold-shimmer text-on-secondary-fixed font-bold px-6 py-3 rounded-full shadow-lg active:scale-95 transition-transform text-sm"
               data-track="click_apply_hero">
                APPLY NOW ✨
            </a>
            <a href="ranking.php"
               class="border-2 border-on-primary/30 text-on-primary font-bold px-6 py-3 rounded-full hover:bg-white/10 active:scale-95 transition-all text-sm"
               data-track="click_view_ranking">
                VIEW RANKING
            </a>
        </div>

        <!-- Top 3 preview avatars -->
        <div class="flex items-center gap-4 mt-8 relative z-10">
            <?php foreach (array_slice($phCreators, 0, 3) as $i => $c): ?>
            <a href="profile.php?handle=<?= ph_e($c['handle']) ?>" class="flex flex-col items-center gap-1.5">
                <div class="relative">
                    <img src="<?= ph_e($c['avatar']) ?>" alt="<?= ph_e($c['name']) ?>"
                         class="<?= $i === 0 ? 'w-20 h-20' : 'w-16 h-16' ?> rounded-full border-2 object-cover
                                <?= $i === 0 ? 'border-secondary-container gold-glow' : ($i === 1 ? 'border-surface-variant' : 'border-[#CD7F32]/60') ?>"
                         loading="lazy">
                    <span class="absolute -bottom-1 -right-1 w-6 h-6 bg-primary-container text-on-primary-container text-[11px] font-black rounded-full flex items-center justify-center border-2 border-white"><?= $i + 1 ?></span>
                </div>
                <span class="text-[11px] text-on-primary/70 font-medium truncate max-w-[72px] text-center">@<?= ph_e($c['handle']) ?></span>
            </a>
            <?php endforeach; ?>
            <div class="ml-auto text-right">
                <p class="text-[10px] text-on-primary/60">Updated</p>
                <p class="text-xs text-on-primary/80 font-bold">Weekly</p>
            </div>
        </div>
    </section>

    <?php if (!empty($phHomeVideos)): ?>
    <!-- ── FEATURED TIKTOKS ──────────────────────────────────── -->
    <section class="mb-section-gap">
        <div class="px-container-margin flex items-center justify-between mb-4">
            <div>
                <h2 class="text-headline-sm font-bold text-on-surface">FEATURED TIKTOKS</h2>
                <p class="text-xs text-on-surface-variant mt-0.5">Real hauls from our ambassadors</p>
            </div>
            <a href="ranking.php" class="text-primary text-xs font-bold" data-track="click_view_all_tiktoks">SEE ALL →</a>
        </div>
        <div class="flex gap-3 overflow-x-auto hide-scrollbar px-container-margin pb-2 snap-x snap-mandatory">
            <?php foreach ($phHomeVideos as $video):
                $tiktokUrl = ph_normalize_tiktok_url($video['tiktok_url'] ?? '');
                $videoId   = $tiktokUrl ? ph_tiktok_video_id($tiktokUrl) : '';
                $thumb     = trim($video['thumb'] ?? '');
                $embedUrl  = ($tiktokUrl && $thumb === '') ? ph_tiktok_embed_url($tiktokUrl) : '';
                $profileUrl = 'profile.php?handle=' . urlencode($video['handle'] ?? '');
            ?>
            <div class="flex-shrink-0 w-[148px] snap-start">
                <?php if ($embedUrl): ?>
                <div class="relative aspect-[9/16] rounded-2xl overflow-hidden bg-black border border-outline-variant ph-card">
                    <iframe src="<?= ph_e($embedUrl) ?>" title="<?= ph_e($video['title'] ?? 'TikTok video') ?>"
                            class="absolute top-0 left-0 border-0 pointer-events-auto"
                            style="width:325px;height:575px;transform:scale(0.455);transform-origin:top left;"
                            allow="encrypted-media; fullscreen" loading="lazy" scrolling="no"></iframe>
                    <a href="<?= ph_e($tiktokUrl) ?>" target="_blank" rel="noopener noreferrer"
                       class="absolute bottom-0 left-0 right-0 p-2.5 bg-gradient-to-t from-black/80 to-transparent z-10"
                       data-track="click_tiktok_<?= ph_e($video['handle'] ?? '') ?>">
                        <p class="text-white text-[11px] font-bold truncate"><?= ph_e($video['title'] ?? '') ?></p>
                        <p class="text-white/70 text-[10px] truncate">@<?= ph_e($video['handle'] ?? '') ?> · <?= ph_fmt_views((int)($video['views'] ?? 0)) ?></p>
                    </a>
                </div>
                <?php elseif ($tiktokUrl && $videoId): ?>
                <a href="<?= ph_e($tiktokUrl) ?>" target="_blank" rel="noopener noreferrer"
                   class="block relative aspect-[9/16] rounded-2xl overflow-hidden bg-surface-container border border-outline-variant ph-card group"
                   data-track="click_tiktok_<?= ph_e($video['handle'] ?? '') ?>">
                    <img src="<?= ph_e($thumb) ?>"
                         alt="<?= ph_e($video['title'] ?? 'TikTok video') ?>"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                         loading="lazy"
                         onerror="this.src='https://placehold.co/148x263/af101a/ffffff?text=TikTok'">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-black/20"></div>
                    <div class="absolute top-2 right-2 w-7 h-7 rounded-full bg-black/60 flex items-center justify-center">
                        <i class="fab fa-tiktok text-white text-xs"></i>
                    </div>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <span class="material-symbols-outlined text-white text-4xl drop-shadow-lg" style="font-variation-settings:'FILL' 1;">play_circle</span>
                    </div>
                    <div class="absolute bottom-0 left-0 right-0 p-2.5">
                        <p class="text-white text-[11px] font-bold truncate"><?= ph_e($video['title'] ?? '') ?></p>
                        <p class="text-white/70 text-[10px] truncate">@<?= ph_e($video['handle'] ?? '') ?> · <?= ph_fmt_views((int)($video['views'] ?? 0)) ?></p>
                    </div>
                </a>
                <?php else: ?>
                <a href="<?= ph_e($profileUrl) ?>"
                   class="block relative aspect-[9/16] rounded-2xl overflow-hidden bg-surface-container border border-outline-variant ph-card group"
                   data-track="click_video_card_<?= ph_e($video['handle'] ?? '') ?>">
                    <img src="<?= ph_e($thumb ?: 'https://placehold.co/148x263/af101a/ffffff?text=Video') ?>"
                         alt="<?= ph_e($video['title'] ?? 'Video') ?>"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                         loading="lazy"
                         onerror="this.src='https://placehold.co/148x263/af101a/ffffff?text=Video'">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent"></div>
                    <div class="absolute inset-0 flex items-center justify-center opacity-80">
                        <span class="material-symbols-outlined text-white text-4xl" style="font-variation-settings:'FILL' 1;">play_circle</span>
                    </div>
                    <div class="absolute bottom-0 left-0 right-0 p-2.5">
                        <p class="text-white text-[11px] font-bold truncate"><?= ph_e($video['title'] ?? '') ?></p>
                        <p class="text-white/70 text-[10px] truncate">@<?= ph_e($video['handle'] ?? '') ?> · <?= ph_fmt_views((int)($video['views'] ?? 0)) ?></p>
                    </div>
                </a>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ── HOW IT WORKS ──────────────────────────────────────── -->
    <section class="px-container-margin py-section-gap">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-headline-md font-bold text-on-surface">HOW IT WORKS</h2>
            <a href="how-to-play.php" class="text-primary text-xs font-bold whitespace-nowrap" data-track="click_how_to_play">FULL GUIDE →</a>
        </div>
        <div class="space-y-4">
            <?php
            $steps = [
                ['num' => '01', 'icon' => 'videocam',      'title' => 'SHOOT YOUR HAUL',    'desc' => 'Film yourself shopping at Thailand 100 Baht Shop and share the joy with the world.'],
                ['num' => '02', 'icon' => 'upload',         'title' => 'SHARE YOUR VIDEO',   'desc' => 'Post on TikTok or Instagram with #Thailand100Haul and tag us @Thailand100BahtShop.'],
                ['num' => '03', 'icon' => 'workspace_premium','title' => 'EARN REWARDS',     'desc' => 'Get views, gain badges, and unlock exclusive gifts — the more you share, the more you earn!'],
            ];
            foreach ($steps as $s):
            ?>
            <div class="bg-surface-container-low rounded-2xl p-4 flex items-start gap-4 border border-outline-variant ph-card">
                <div class="gold-shimmer w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-on-secondary-fixed"><?= $s['icon'] ?></span>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-primary mb-0.5"><?= $s['num'] ?></p>
                    <p class="font-bold text-on-surface text-sm mb-1"><?= $s['title'] ?></p>
                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= $s['desc'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── COMMUNITY STATS ──────────────────────────────────── -->
    <section class="mx-container-margin rounded-2xl bg-primary text-on-primary py-6 px-4 mb-section-gap">
        <h2 class="text-center text-xs font-bold text-on-primary/60 mb-4 tracking-widest">COMMUNITY STATS</h2>
        <div class="grid grid-cols-2 gap-3">
            <?php foreach ($phStats as $stat): ?>
            <div class="bg-white/10 rounded-xl p-3 flex flex-col items-center text-center">
                <span class="material-symbols-outlined text-secondary-container mb-1"><?= $stat['icon'] ?></span>
                <p class="text-headline-md font-black text-secondary-container"><?= $stat['value'] ?></p>
                <p class="text-[10px] font-bold text-on-primary/70 tracking-wider"><?= $stat['label'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── TOP CREATORS PREVIEW ─────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-headline-sm font-bold text-on-surface">TOP CREATORS THIS WEEK</h2>
            <a href="ranking.php" class="text-primary text-xs font-bold" data-track="click_view_all_ranking">SEE ALL →</a>
        </div>
        <div class="space-y-3">
            <?php foreach (array_slice($phCreators, 0, 3) as $c): ?>
            <a href="profile.php?handle=<?= ph_e($c['handle']) ?>"
               class="flex items-center gap-3 bg-surface-container-low rounded-2xl p-3 border border-outline-variant ph-card"
               data-track="click_creator_preview_<?= ph_e($c['handle']) ?>">
                <span class="text-headline-sm font-black text-on-surface-variant w-5 text-center"><?= $c['rank'] ?></span>
                <div class="relative flex-shrink-0">
                    <img src="<?= ph_e($c['avatar']) ?>" alt="<?= ph_e($c['name']) ?>"
                         class="w-11 h-11 rounded-full object-cover border-2 <?= ph_rank_border($c['rank']) ?>"
                         loading="lazy">
                    <?php if ($c['badge']): ?>
                    <span class="absolute -bottom-1 -right-1 material-symbols-outlined text-sm <?= $c['badge'] === 'gold' ? 'text-secondary-container' : ($c['badge'] === 'silver' ? 'text-surface-variant' : 'text-[#CD7F32]') ?>"
                          style="font-variation-settings:'FILL' 1;">workspace_premium</span>
                    <?php endif; ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-on-surface text-sm truncate"><?= ph_e($c['name']) ?></p>
                    <p class="text-xs text-on-surface-variant">@<?= ph_e($c['handle']) ?> · <?= ph_e($c['city']) ?></p>
                </div>
                <div class="text-right flex-shrink-0">
                    <p class="font-bold text-on-surface text-sm"><?= ph_fmt_views($c['views']) ?></p>
                    <p class="text-xs text-on-surface-variant">views</p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── BENEFITS ─────────────────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <h2 class="text-headline-sm font-bold text-on-surface mb-4">WHAT YOU GET</h2>
        <div class="grid grid-cols-2 gap-3">
            <?php
            $benefits = [
                ['icon' => 'redeem',           'color' => 'bg-[#fce4ec]', 'ic_color' => 'text-primary', 'title' => 'Free Gifts',        'desc' => 'Exclusive souvenirs & merchandise'],
                ['icon' => 'flight',           'color' => 'bg-[#e3f2fd]', 'ic_color' => 'text-tertiary', 'title' => 'Flight Vouchers',   'desc' => 'Top creators win trip vouchers'],
                ['icon' => 'hotel',            'color' => 'bg-[#f3e5f5]', 'ic_color' => 'text-[#6a1b9a]', 'title' => 'Luxury Stays',   'desc' => 'Complimentary hotel nights'],
                ['icon' => 'workspace_premium','color' => 'bg-[#fff9c4]', 'ic_color' => 'text-[#f57f17]', 'title' => 'VIP Access',      'desc' => 'Thailand exclusive events & previews'],
            ];
            foreach ($benefits as $b):
            ?>
            <div class="<?= $b['color'] ?> rounded-2xl p-4 flex flex-col gap-2 ph-card">
                <span class="material-symbols-outlined <?= $b['ic_color'] ?> text-2xl" style="font-variation-settings:'FILL' 1;"><?= $b['icon'] ?></span>
                <p class="font-bold text-on-surface text-sm"><?= $b['title'] ?></p>
                <p class="text-xs text-on-surface-variant leading-relaxed"><?= $b['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── CTA BANNER ───────────────────────────────────────── -->
    <section class="mx-container-margin rounded-2xl overflow-hidden mb-6 relative">
        <div class="bg-primary py-8 px-6 text-center relative z-10">
            <p class="text-on-primary/70 text-xs font-bold tracking-widest mb-2">LIMITED SPOTS AVAILABLE</p>
            <h2 class="text-headline-lg font-black text-on-primary mb-2">READY TO JOIN?</h2>
            <p class="text-on-primary/80 text-sm mb-5">Apply now and start your ambassador journey today!</p>
            <a href="apply.php"
               class="inline-block gold-shimmer text-on-secondary-fixed font-black px-8 py-3 rounded-full shadow-lg active:scale-95 transition-transform"
               data-track="click_apply_cta_bottom">
                APPLY NOW →
            </a>
        </div>
    </section>

</main>

<?php require __DIR__ . '/includes/footer-nav.php'; ?>
