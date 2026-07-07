<?php
require_once __DIR__ . '/includes/bootstrap.php';

$activePage        = 'ranking';
$pageTitle         = 'Hall of Fame | Philippines Ambassador Program | Thailand 100';
$pageDescription   = 'Celebrating the Philippines\' top Thailand 100 Baht Shop creators who have earned legendary ambassador status.';
$analyticsPageType = 'campaign_hof';

// Show creators that are marked Hall of Fame (or fallback: hof_views > 0 for mock data)
$hofCreators = array_values(array_filter($phCreators, fn($c) => !empty($c['is_hof']) || $c['hof_views'] > 0));
?>
<!DOCTYPE html>
<html lang="en">
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="hall-of-fame-bg text-white overflow-x-hidden" style="font-family:'Be Vietnam Pro',sans-serif;">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="pb-24">

    <!-- ── TABS (same as ranking page) ──────────────────────── -->
    <div class="bg-[#191c1d] sticky top-0 z-40">
        <div class="flex border-b border-white/10">
            <?php
            $tabs = [
                ['label' => 'Leaderboard',  'href' => 'ranking.php',     'active' => false],
                ['label' => 'Hall of Fame', 'href' => 'hall-of-fame.php','active' => true],
                ['label' => 'City Battle',  'href' => '#',               'active' => false, 'soon' => true],
            ];
            foreach ($tabs as $tab):
            ?>
            <a href="<?= $tab['href'] ?>"
               class="relative flex-1 py-3 text-center text-xs font-bold tracking-wide transition-colors
                      <?= $tab['active'] ? 'text-white' : 'text-white/40 hover:text-white/70' ?>"
               <?= !empty($tab['soon']) ? 'onclick="event.preventDefault()"' : '' ?>>
                <?= $tab['label'] ?>
                <?php if (!empty($tab['soon'])): ?>
                <span class="ml-1 text-[9px] gold-shimmer-text font-black">SOON</span>
                <?php endif; ?>
                <?php if ($tab['active']): ?>
                <span class="active-tab-indicator" style="background:#fcd400;"></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ── HERO HEADER ─────────────────────────────────────── -->
    <div class="px-container-margin pt-8 pb-6 text-center">
        <div class="inline-flex items-center gap-2 gold-shimmer px-4 py-1.5 rounded-full mb-4 text-on-secondary-fixed text-xs font-black">
            <span class="material-symbols-outlined text-sm" style="font-variation-settings:'FILL' 1;">workspace_premium</span>
            HALL OF FAME
        </div>
        <h1 class="text-display-lg font-black text-white leading-tight mb-2">
            LEGENDARY<br><span class="gold-shimmer-text">AMBASSADORS</span>
        </h1>
        <p class="text-white/60 text-sm max-w-xs mx-auto">Creators who have achieved extraordinary reach and earned a permanent place in Thailand 100 history.</p>
    </div>

    <!-- ── RANK 1 HERO CARD ─────────────────────────────────── -->
    <?php $top = $hofCreators[0]; ?>
    <div class="mx-container-margin mb-6">
        <a href="profile.php?handle=<?= ph_e($top['handle']) ?>"
           class="block rounded-3xl overflow-hidden gold-border relative bg-gradient-to-br from-[#2a1f00] to-[#191c1d]"
           data-track="click_hof_rank1">
            <!-- gold shimmer top bar -->
            <div class="gold-shimmer h-1 w-full"></div>
            <div class="p-5 flex items-center gap-4">
                <div class="relative flex-shrink-0">
                    <img src="<?= ph_e($top['avatar']) ?>" alt="<?= ph_e($top['name']) ?>"
                         class="w-20 h-20 rounded-2xl object-cover border-2 border-secondary-container"
                         loading="lazy">
                    <div class="absolute -top-2 -right-2 gold-shimmer w-8 h-8 rounded-full flex items-center justify-center">
                        <span class="text-on-secondary-fixed text-xs font-black">👑</span>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs text-secondary-container font-bold tracking-wider mb-1">#1 ALL TIME</p>
                    <p class="font-black text-white text-lg truncate"><?= ph_e($top['name']) ?></p>
                    <p class="text-white/50 text-xs mb-2">@<?= ph_e($top['handle']) ?> · <?= ph_e($top['city']) ?></p>
                    <p class="gold-shimmer-text font-black text-2xl"><?= ph_fmt_views($top['hof_views']) ?></p>
                    <p class="text-white/50 text-xs">lifetime views</p>
                </div>
            </div>
            <!-- stats row -->
            <div class="grid grid-cols-3 divide-x divide-white/10 border-t border-white/10">
                <?php
                $metrics = [
                    ['label' => 'VIDEOS',   'value' => $top['video_count']],
                    ['label' => 'LIKES',    'value' => ph_fmt_views($top['total_likes'])],
                    ['label' => 'BADGE',    'value' => '🏆 Gold'],
                ];
                foreach ($metrics as $m):
                ?>
                <div class="py-3 text-center">
                    <p class="font-bold text-white text-sm"><?= $m['value'] ?></p>
                    <p class="text-white/40 text-[10px] font-bold"><?= $m['label'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </a>
    </div>

    <!-- ── REST OF HALL OF FAME ─────────────────────────────── -->
    <div class="px-container-margin space-y-3 mb-6">
        <?php foreach (array_slice($hofCreators, 1) as $i => $c): ?>
        <a href="profile.php?handle=<?= ph_e($c['handle']) ?>"
           class="flex items-center gap-3 rounded-2xl p-3 border border-white/10 bg-white/5 hover:bg-white/10 transition-colors"
           data-track="click_hof_rank<?= $c['rank'] ?>">
            <span class="text-white/40 font-black text-lg w-6 text-center flex-shrink-0"><?= $i + 2 ?></span>
            <img src="<?= ph_e($c['avatar']) ?>" alt="<?= ph_e($c['name']) ?>"
                 class="w-12 h-12 rounded-xl object-cover border border-white/20 flex-shrink-0"
                 loading="lazy">
            <div class="flex-1 min-w-0">
                <p class="font-bold text-white text-sm truncate"><?= ph_e($c['name']) ?></p>
                <p class="text-white/40 text-xs">@<?= ph_e($c['handle']) ?> · <?= ph_e($c['city']) ?></p>
            </div>
            <div class="text-right flex-shrink-0">
                <p class="gold-shimmer-text font-black text-sm"><?= ph_fmt_views($c['hof_views']) ?></p>
                <p class="text-white/40 text-[10px]">lifetime views</p>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- ── EXCLUSIVE BENEFITS ───────────────────────────────── -->
    <div class="px-container-margin mb-section-gap">
        <h2 class="text-xs font-bold text-white/50 tracking-widest mb-4 text-center">HALL OF FAME EXCLUSIVE BENEFITS</h2>
        <div class="space-y-3">
            <?php
            $hofBenefits = [
                ['icon' => 'flight',           'title' => 'Round-Trip Flight Vouchers', 'desc' => 'Annual Thailand round-trip for top earners'],
                ['icon' => 'hotel',            'title' => 'Luxury Hotel Stays',         'desc' => '5-star Bangkok hotel for 3 nights'],
                ['icon' => 'workspace_premium','title' => 'VIP Event Passes',           'desc' => 'Access to Thailand 100 launch events & previews'],
                ['icon' => 'volunteer_activism','title' => 'Lifetime Ambassador Badge',  'desc' => 'Permanent gold verified status'],
            ];
            foreach ($hofBenefits as $b):
            ?>
            <div class="flex items-center gap-3 bg-white/5 rounded-2xl p-4 border border-white/10">
                <div class="gold-shimmer w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-on-secondary-fixed" style="font-variation-settings:'FILL' 1;"><?= $b['icon'] ?></span>
                </div>
                <div>
                    <p class="font-bold text-white text-sm"><?= $b['title'] ?></p>
                    <p class="text-white/50 text-xs"><?= $b['desc'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ── CTA ──────────────────────────────────────────────── -->
    <div class="px-container-margin text-center pb-4">
        <p class="text-white/50 text-sm mb-3">Inspired? Start your journey today.</p>
        <a href="apply.php"
           class="inline-block gold-shimmer text-on-secondary-fixed font-black px-8 py-3 rounded-full shadow-xl active:scale-95 transition-transform"
           data-track="click_apply_hof_cta">
            BECOME AN AMBASSADOR
        </a>
    </div>

</main>

<?php require __DIR__ . '/includes/footer-nav.php'; ?>
