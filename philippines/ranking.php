<?php
require_once __DIR__ . '/includes/bootstrap.php';

$activePage        = 'ranking';
$pageTitle         = 'Creator Rankings | Philippines Ambassador Program | Thailand 100';
$pageDescription   = 'Top Philippine creators sharing their Thailand 100 Baht Shop experience. See who is leading the board this week!';
$analyticsPageType = 'campaign_ranking';
?>
<!DOCTYPE html>
<html lang="en">
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="bg-background text-on-background overflow-x-hidden" style="font-family:'Be Vietnam Pro',sans-serif;">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="pb-24">

    <!-- ── PAGE TABS (Leaderboard / Hall of Fame / City Battle) ── -->
    <div class="podium-gradient text-on-primary sticky top-0 z-40">
        <div class="flex border-b border-white/10">
            <?php
            $tabs = [
                ['label' => 'Leaderboard',  'href' => 'ranking.php',     'active' => true],
                ['label' => 'Hall of Fame', 'href' => 'hall-of-fame.php','active' => false],
                ['label' => 'City Battle',  'href' => '#city-battle',    'active' => false, 'soon' => true],
            ];
            foreach ($tabs as $tab):
            ?>
            <a href="<?= $tab['href'] ?>"
               class="relative flex-1 py-3 text-center text-xs font-bold tracking-wide transition-colors
                      <?= $tab['active'] ? 'text-on-primary' : 'text-on-primary/50 hover:text-on-primary/80' ?>"
               <?= !empty($tab['soon']) ? 'onclick="return cityBattleClick(event)"' : '' ?>>
                <?= $tab['label'] ?>
                <?php if (!empty($tab['soon'])): ?>
                <span class="ml-1 text-[9px] gold-shimmer-text font-black">SOON</span>
                <?php endif; ?>
                <?php if ($tab['active']): ?>
                <span class="active-tab-indicator"></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ── PODIUM (top 3) ────────────────────────────────────── -->
    <div class="podium-gradient pt-6 pb-10 px-container-margin">
        <p class="text-center text-xs text-on-primary/50 font-bold tracking-widest mb-6">THIS WEEK'S TOP CREATORS</p>
        <div class="flex items-end justify-center gap-4">
            <!-- Rank 2 -->
            <?php $c2 = $phCreators[1]; ?>
            <div class="flex flex-col items-center gap-2 mb-4">
                <a href="profile.php?handle=<?= ph_e($c2['handle']) ?>">
                    <div class="relative">
                        <img src="<?= ph_e($c2['avatar']) ?>" alt="<?= ph_e($c2['name']) ?>"
                             class="w-20 h-20 rounded-full object-cover border-2 border-surface-variant"
                             loading="lazy">
                        <div class="absolute -bottom-2 left-1/2 -translate-x-1/2 w-7 h-7 bg-surface-variant text-on-surface text-xs font-black rounded-full flex items-center justify-center border-2 border-white/30">2</div>
                    </div>
                </a>
                <p class="text-on-primary/80 text-xs font-bold text-center truncate max-w-[80px]"><?= ph_e($c2['name']) ?></p>
                <p class="text-secondary-container text-xs font-bold"><?= ph_fmt_views($c2['views']) ?> views</p>
                <div class="w-20 h-16 bg-gradient-to-t from-[#455781] to-[#3d4f70] rounded-t-xl flex items-center justify-center">
                    <span class="text-white/60 text-2xl font-black">2</span>
                </div>
            </div>

            <!-- Rank 1 -->
            <?php $c1 = $phCreators[0]; ?>
            <div class="flex flex-col items-center gap-2">
                <div class="inline-flex items-center gap-1 gold-shimmer text-on-secondary-fixed text-[10px] font-black px-2 py-0.5 rounded-full mb-1">
                    <span class="material-symbols-outlined text-sm" style="font-variation-settings:'FILL' 1;">workspace_premium</span>
                    GOLD
                </div>
                <a href="profile.php?handle=<?= ph_e($c1['handle']) ?>">
                    <div class="relative">
                        <img src="<?= ph_e($c1['avatar']) ?>" alt="<?= ph_e($c1['name']) ?>"
                             class="w-28 h-28 rounded-full object-cover border-[3px] border-secondary-container gold-glow"
                             loading="lazy">
                        <div class="absolute -bottom-2 left-1/2 -translate-x-1/2 w-8 h-8 gold-shimmer text-on-secondary-fixed text-sm font-black rounded-full flex items-center justify-center border-2 border-white/40">1</div>
                    </div>
                </a>
                <p class="text-on-primary font-bold text-sm text-center truncate max-w-[96px]"><?= ph_e($c1['name']) ?></p>
                <p class="text-secondary-container text-xs font-bold"><?= ph_fmt_views($c1['views']) ?> views</p>
                <div class="w-24 h-24 bg-gradient-to-t from-[#705d00] to-[#9d8600] rounded-t-xl flex items-center justify-center">
                    <span class="gold-shimmer-text text-3xl font-black">1</span>
                </div>
            </div>

            <!-- Rank 3 -->
            <?php $c3 = $phCreators[2]; ?>
            <div class="flex flex-col items-center gap-2 mb-4">
                <a href="profile.php?handle=<?= ph_e($c3['handle']) ?>">
                    <div class="relative">
                        <img src="<?= ph_e($c3['avatar']) ?>" alt="<?= ph_e($c3['name']) ?>"
                             class="w-20 h-20 rounded-full object-cover border-2 border-[#CD7F32]/60"
                             loading="lazy">
                        <div class="absolute -bottom-2 left-1/2 -translate-x-1/2 w-7 h-7 bg-[#CD7F32] text-white text-xs font-black rounded-full flex items-center justify-center border-2 border-white/30">3</div>
                    </div>
                </a>
                <p class="text-on-primary/80 text-xs font-bold text-center truncate max-w-[80px]"><?= ph_e($c3['name']) ?></p>
                <p class="text-secondary-container text-xs font-bold"><?= ph_fmt_views($c3['views']) ?> views</p>
                <div class="w-20 h-12 bg-gradient-to-t from-[#4e2d00] to-[#6b3d00] rounded-t-xl flex items-center justify-center">
                    <span class="text-[#CD7F32]/60 text-2xl font-black">3</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ── RANK 4+ LIST ─────────────────────────────────────── -->
    <section class="px-container-margin pt-6">
        <p class="text-xs font-bold text-on-surface-variant tracking-widest mb-3">CLIMBING THE RANKS</p>
        <div class="space-y-3">
            <?php foreach (array_slice($phCreators, 3) as $c): ?>
            <a href="profile.php?handle=<?= ph_e($c['handle']) ?>"
               class="flex items-center gap-3 bg-surface-container-low rounded-2xl p-3 border border-outline-variant ph-card"
               data-track="click_creator_rank_<?= $c['rank'] ?>">
                <span class="text-headline-sm font-black text-on-surface-variant w-6 text-center flex-shrink-0"><?= $c['rank'] ?></span>
                <img src="<?= ph_e($c['avatar']) ?>" alt="<?= ph_e($c['name']) ?>"
                     class="w-11 h-11 rounded-full object-cover border border-outline-variant flex-shrink-0"
                     loading="lazy">
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-on-surface text-sm truncate"><?= ph_e($c['name']) ?></p>
                    <p class="text-xs text-on-surface-variant">@<?= ph_e($c['handle']) ?> · <?= ph_e($c['city']) ?></p>
                </div>
                <div class="text-right flex-shrink-0">
                    <p class="font-bold text-on-surface text-sm"><?= ph_fmt_views($c['views']) ?></p>
                    <div class="flex items-center gap-1 text-xs text-on-surface-variant justify-end">
                        <span class="material-symbols-outlined text-sm" style="font-variation-settings:'FILL' 1; font-size:14px;">favorite</span>
                        <?= ph_fmt_views($c['likes']) ?>
                    </div>
                </div>
                <span class="material-symbols-outlined text-on-surface-variant text-sm">chevron_right</span>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── APPLY CTA ────────────────────────────────────────── -->
    <section class="px-container-margin py-section-gap text-center">
        <p class="text-on-surface-variant text-sm mb-3">Want to see your name on this list?</p>
        <a href="apply.php"
           class="inline-flex items-center gap-2 bg-primary text-on-primary font-bold px-6 py-3 rounded-full active:scale-95 transition-transform text-sm"
           data-track="click_apply_ranking_cta">
            <span class="material-symbols-outlined">add</span>
            JOIN AS AMBASSADOR
        </a>
    </section>

</main>

<?php require __DIR__ . '/includes/footer-nav.php'; ?>

<script>
function cityBattleClick(e) {
    e.preventDefault();
    const toast = document.createElement('div');
    toast.className = 'fixed top-24 left-1/2 -translate-x-1/2 bg-inverse-surface text-inverse-on-surface px-4 py-2 rounded-full text-sm font-bold z-50 shadow-lg';
    toast.textContent = '🏙️ City Battle — Coming Soon!';
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 2500);
}
</script>
