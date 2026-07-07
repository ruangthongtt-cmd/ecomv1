<?php
require_once __DIR__ . '/includes/bootstrap.php';

$handle  = ltrim($_GET['handle'] ?? 'mariasantos_', '@');
$creator = ph_creator_by_handle($handle, $phCreators) ?? $phCreators[0];

$activePage        = 'profile';
$pageTitle         = '@' . $creator['handle'] . ' — Philippines Ambassador | Thailand 100';
$pageDescription   = 'View ' . $creator['name'] . '\'s Thailand 100 Baht Shop ambassador profile, videos, and passport milestones.';
$analyticsPageType = 'campaign_profile';

$badgeLabel  = ph_badge_label($creator['badge']);
$totalPassport = count($phPassportLocations);
$unlockedCount = count($creator['passport_unlocked']);
$progressPct   = $totalPassport > 0 ? round(($unlockedCount / $totalPassport) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="bg-background text-on-background overflow-x-hidden" style="font-family:'Be Vietnam Pro',sans-serif;">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="pb-24">

    <!-- ── PROFILE HERO ─────────────────────────────────────── -->
    <div class="profile-gradient pt-6 pb-20 px-container-margin relative overflow-hidden">
        <!-- background circles -->
        <div class="absolute top-0 right-0 w-48 h-48 rounded-full bg-white/5"></div>
        <div class="absolute bottom-0 left-4 w-32 h-32 rounded-full bg-white/5"></div>

        <!-- back button -->
        <a href="ranking.php" class="inline-flex items-center gap-1 text-on-primary/70 hover:text-on-primary text-sm mb-4 transition-colors relative z-10">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            Rankings
        </a>

        <!-- avatar + info row -->
        <div class="flex items-start gap-4 relative z-10 mb-4">
            <div class="relative flex-shrink-0">
                <img src="<?= ph_e($creator['avatar']) ?>" alt="<?= ph_e($creator['name']) ?>"
                     class="w-20 h-20 rounded-2xl object-cover border-2 <?= ph_rank_border($creator['rank']) ?>"
                     loading="eager">
                <?php if ($creator['badge'] === 'gold'): ?>
                <div class="absolute -top-2 -right-2 gold-shimmer w-7 h-7 rounded-full flex items-center justify-center">
                    <span class="material-symbols-outlined text-on-secondary-fixed text-sm" style="font-variation-settings:'FILL' 1;">workspace_premium</span>
                </div>
                <?php endif; ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-1">
                    <h1 class="text-headline-md font-black text-on-primary truncate"><?= ph_e($creator['name']) ?></h1>
                    <?php if ($creator['badge']): ?>
                    <span class="<?= ph_badge_cls($creator['badge']) ?> text-[10px] font-black px-2 py-0.5 rounded-full flex-shrink-0">
                        <?= ph_e($badgeLabel) ?>
                    </span>
                    <?php endif; ?>
                </div>
                <p class="text-on-primary/70 text-sm mb-2">@<?= ph_e($creator['handle']) ?> · <?= ph_e($creator['city']) ?>, Philippines</p>
                <p class="text-on-primary/70 text-xs leading-relaxed line-clamp-2"><?= ph_e($creator['bio']) ?></p>
            </div>
        </div>

        <!-- stats row -->
        <div class="grid grid-cols-4 gap-2 relative z-10">
            <?php
            $profileStats = [
                ['label' => 'RANK',    'value' => '#' . $creator['rank']],
                ['label' => 'VIDEOS',  'value' => (string) $creator['video_count']],
                ['label' => 'VIEWS',   'value' => ph_fmt_views($creator['total_views'])],
                ['label' => 'LIKES',   'value' => ph_fmt_views($creator['total_likes'])],
            ];
            foreach ($profileStats as $s):
            ?>
            <div class="bg-white/10 rounded-xl py-2 text-center">
                <p class="font-black text-on-primary text-sm"><?= $s['value'] ?></p>
                <p class="text-on-primary/60 text-[9px] font-bold"><?= $s['label'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ── WHITE CARD CONTENT (overlaps hero bottom) ─────────── -->
    <div class="relative -mt-8 mx-container-margin bg-surface rounded-3xl shadow-xl pt-6 px-4 pb-4 mb-4">

        <!-- AMBASSADOR PASSPORT ─────────────────────────────── -->
        <div class="mb-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-on-surface text-sm">🗺️ Ambassador Passport</h2>
                <span class="text-xs text-on-surface-variant"><?= $unlockedCount ?>/<?= $totalPassport ?> locations</span>
            </div>
            <!-- progress bar -->
            <div class="h-2 bg-surface-container rounded-full mb-4 overflow-hidden">
                <div class="h-full gold-shimmer rounded-full transition-all duration-700" style="width:<?= $progressPct ?>%"></div>
            </div>
            <!-- location stamps -->
            <div class="grid grid-cols-4 gap-2">
                <?php foreach ($phPassportLocations as $loc):
                    $unlocked = in_array($loc, $creator['passport_unlocked']);
                ?>
                <div class="flex flex-col items-center gap-1">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center border-2
                                <?= $unlocked ? 'gold-shimmer border-secondary-container' : 'bg-surface-container border-surface-container-high' ?>">
                        <span class="material-symbols-outlined text-lg <?= $unlocked ? 'text-on-secondary-fixed' : 'text-on-surface-variant' ?>"
                              style="font-variation-settings:'FILL' <?= $unlocked ? '1' : '0' ?>;">
                            <?= $unlocked ? 'location_on' : 'lock' ?>
                        </span>
                    </div>
                    <span class="text-[9px] text-center text-on-surface-variant leading-tight font-medium"><?= ph_e($loc) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- SOCIAL LINKS ────────────────────────────────────── -->
        <div class="flex gap-2 flex-wrap mb-1">
            <a href="#" class="flex items-center gap-1 bg-surface-container rounded-full px-3 py-1.5 text-xs font-bold text-on-surface hover:bg-surface-container-high transition-colors">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.27 6.27 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V8.69a8.27 8.27 0 0 0 4.84 1.55V6.79a4.85 4.85 0 0 1-1.07-.1z"/></svg>
                TikTok
            </a>
            <a href="#" class="flex items-center gap-1 bg-surface-container rounded-full px-3 py-1.5 text-xs font-bold text-on-surface hover:bg-surface-container-high transition-colors">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                Instagram
            </a>
        </div>
    </div>

    <!-- ── RECENT VIDEOS ────────────────────────────────────── -->
    <div class="px-container-margin mb-section-gap">
        <h2 class="font-bold text-on-surface text-sm mb-3">🎬 Recent Videos</h2>
        <div class="grid grid-cols-2 gap-3">
            <?php foreach ($creator['videos'] as $video): ?>
            <div class="rounded-2xl overflow-hidden bg-surface-container-low border border-outline-variant ph-card">
                <div class="relative aspect-[9/16] bg-surface-container overflow-hidden max-h-48">
                    <img src="<?= ph_e($video['thumb']) ?>" alt="<?= ph_e($video['title']) ?>"
                         class="w-full h-full object-cover"
                         loading="lazy"
                         onerror="this.src='https://placehold.co/200x356/af101a/ffffff?text=Video'">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent flex items-end p-2">
                        <div class="flex items-center gap-1 text-white text-[10px] font-bold">
                            <span class="material-symbols-outlined text-sm" style="font-size:14px;">play_circle</span>
                            <?= ph_fmt_views($video['views']) ?>
                        </div>
                    </div>
                </div>
                <div class="p-2">
                    <p class="font-bold text-on-surface text-xs truncate"><?= ph_e($video['title']) ?></p>
                    <p class="text-on-surface-variant text-[10px]"><?= ph_fmt_views($video['views']) ?> views</p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ── OTHER CREATORS ───────────────────────────────────── -->
    <div class="px-container-margin mb-4">
        <h2 class="font-bold text-on-surface text-sm mb-3">More Ambassadors</h2>
        <div class="flex gap-3 overflow-x-auto hide-scrollbar pb-2">
            <?php foreach (array_filter($phCreators, fn($c) => $c['handle'] !== $creator['handle']) as $c): ?>
            <a href="profile.php?handle=<?= ph_e($c['handle']) ?>"
               class="flex-shrink-0 flex flex-col items-center gap-1.5 w-16"
               data-track="click_other_creator_<?= ph_e($c['handle']) ?>">
                <div class="relative">
                    <img src="<?= ph_e($c['avatar']) ?>" alt="<?= ph_e($c['name']) ?>"
                         class="w-12 h-12 rounded-full object-cover border-2 <?= ph_rank_border($c['rank']) ?>"
                         loading="lazy">
                    <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-primary-container text-on-primary-container text-[8px] font-black rounded-full flex items-center justify-center border border-white"><?= $c['rank'] ?></span>
                </div>
                <span class="text-[9px] text-on-surface-variant text-center truncate w-full">@<?= ph_e($c['handle']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

</main>

<?php require __DIR__ . '/includes/footer-nav.php'; ?>
