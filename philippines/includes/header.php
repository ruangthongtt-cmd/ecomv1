<?php
// bootstrap.php must be included before HTML output (loads functions.php + session).
$_siteLogo = function_exists('storefront_logo_url') ? storefront_logo_url() : '';
$_siteName = function_exists('storefront_display_site_name') ? storefront_display_site_name() : 'Thailand 100 Baht Shop';
if ($_siteName === '') $_siteName = 'Thailand 100 Baht Shop';
$_curPage  = $activePage ?? 'home';

$_navLinks = [
    ['href' => 'index.php',   'label' => 'Home',    'id' => 'home'],
    ['href' => 'ranking.php', 'label' => 'Ranking', 'id' => 'ranking'],
    ['href' => 'rewards.php', 'label' => 'Rewards', 'id' => 'rewards'],
    ['href' => 'apply.php',   'label' => 'Apply',   'id' => 'apply'],
];
?>

<!-- ── Sticky header stack (safe-area padding on mobile) ── -->
<div class="ph-header-sticky ph-safe-top shadow-lg">
<!-- ── Tier 1: campaign ID bar (dark red, same as main site utility bar) ── -->
<div class="bg-[#6b0f14] text-white/90 text-[11px] px-4 py-1.5 flex items-center justify-between gap-2">
    <span class="flex items-center gap-1.5 font-medium">
        <i class="fas fa-star text-amber-400 text-[10px]"></i>
        Philippines Ambassador Program
    </span>
    <a href="../index.php" class="hidden sm:flex items-center gap-1 hover:text-amber-300 transition font-medium whitespace-nowrap">
        <i class="fas fa-store text-[10px]"></i>
        Visit Main Store
    </a>
</div>

<!-- ── Tier 2: Logo + brand + desktop nav (same gradient as main site) ── -->
<header class="bg-gradient-to-b from-[#ff2a2a] via-[#e30613] to-[#b8070f] text-white">
    <div class="max-w-7xl mx-auto px-4 py-3">
        <div class="flex items-center gap-3 md:gap-4">

            <!-- Logo + site name -->
            <a href="index.php" class="flex items-center gap-2.5 min-w-0 flex-1 md:flex-initial">
                <div class="flex-shrink-0 w-11 h-11 rounded-full bg-white/15 ring-2 ring-white/35 flex items-center justify-center overflow-hidden shadow-md">
                    <?php if ($_siteLogo): ?>
                    <img src="<?= htmlspecialchars($_siteLogo) ?>" alt="<?= htmlspecialchars($_siteName) ?>" class="w-full h-full object-cover rounded-full">
                    <?php else: ?>
                    <i class="fas fa-store text-white text-xl"></i>
                    <?php endif; ?>
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="font-bold text-sm sm:text-base text-white tracking-tight truncate"><?= htmlspecialchars($_siteName) ?></div>
                    <div class="text-[10px] sm:text-xs text-amber-300 font-semibold truncate" style="font-family:'Plus Jakarta Sans',sans-serif;">🇵🇭 Ambassador Program</div>
                </div>
            </a>

            <!-- Desktop nav links -->
            <nav class="hidden md:flex items-center gap-1 ml-auto">
                <?php foreach ($_navLinks as $nl):
                    $isActive = $_curPage === $nl['id'];
                ?>
                <a href="<?= $nl['href'] ?>"
                   class="px-4 py-2 rounded-lg text-sm font-semibold transition
                          <?= $isActive ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                    <?= $nl['label'] ?>
                </a>
                <?php endforeach; ?>
                <!-- CTA button -->
                <a href="apply.php"
                   class="ml-2 px-4 py-2 rounded-lg text-sm font-black gold-shimmer text-on-secondary-fixed active:scale-95 transition-transform"
                   data-track="click_apply_header">
                    JOIN NOW ✨
                </a>
            </nav>

            <!-- Mobile: ranking link + hamburger -->
            <div class="md:hidden flex items-center gap-2 ml-auto flex-shrink-0">
                <a href="ranking.php" class="p-2 text-white/90 hover:text-white" title="Rankings">
                    <i class="fas fa-trophy text-lg"></i>
                </a>
                <button type="button" id="ph-mobile-menu-btn" aria-label="Menu"
                        class="p-2 text-white/90 hover:text-white active:scale-90 transition-transform">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>

        </div>
    </div>

    <!-- ── Tier 3: desktop campaign sub-nav ── -->
    <nav class="hidden md:block bg-[#5c0d12] border-t border-black/15 text-white text-xs font-semibold tracking-wide">
        <div class="max-w-7xl mx-auto px-4">
            <ul class="flex items-stretch gap-0">
                <?php
                $subItems = [
                    ['icon' => 'fa-home',           'label' => 'Home',          'href' => 'index.php',      'id' => 'home'],
                    ['icon' => 'fa-circle-question', 'label' => 'How to Play',  'href' => 'how-to-play.php','id' => 'howto'],
                    ['icon' => 'fa-trophy',          'label' => 'Leaderboard',   'href' => 'ranking.php',    'id' => 'ranking'],
                    ['icon' => 'fa-star',            'label' => 'Hall of Fame',  'href' => 'hall-of-fame.php','id' => 'hof'],
                    ['icon' => 'fa-gift',            'label' => 'Rewards',       'href' => 'rewards.php',    'id' => 'rewards'],
                    ['icon' => 'fa-user-circle',     'label' => 'Top Creator',   'href' => 'profile.php?handle=mariasantos_', 'id' => 'profile'],
                    ['icon' => 'fa-paper-plane',     'label' => 'Apply Now',     'href' => 'apply.php',      'id' => 'apply'],
                ];
                foreach ($subItems as $si):
                    $siActive = ($_curPage === $si['id']) || ($_curPage === 'ranking' && $si['id'] === 'hof' && basename($_SERVER['PHP_SELF']) === 'hall-of-fame.php');
                ?>
                <li class="flex-shrink-0 <?= !($si === reset($subItems)) ? 'border-l border-white/10' : '' ?>">
                    <a href="<?= $si['href'] ?>"
                       class="flex items-center gap-1.5 px-3 py-2.5 hover:bg-white/10 transition whitespace-nowrap
                              <?= $siActive ? 'bg-white/15' : '' ?>">
                        <i class="fas <?= $si['icon'] ?> text-amber-300/90 text-xs"></i>
                        <span><?= $si['label'] ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>
</header>
</div><!-- /.ph-header-sticky -->

<!-- ── Mobile slide-in side menu ── -->
<div id="ph-mobile-menu" class="fixed inset-0 bg-black/50 z-[60] hidden" onclick="phCloseMobileMenu(event)">
    <div class="absolute right-0 top-0 h-full w-72 max-w-full bg-white shadow-2xl overflow-y-auto ph-safe-top" id="ph-mobile-panel">
        <!-- Panel header -->
        <div class="bg-gradient-to-r from-[#ff2a2a] to-[#b8070f] text-white px-4 pb-4 pt-0 flex items-center justify-between">
            <span class="font-bold text-sm">🇵🇭 Ambassador Program</span>
            <button type="button" onclick="document.getElementById('ph-mobile-menu').classList.add('hidden')" class="p-1 hover:text-amber-300" aria-label="Close">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <!-- Nav items -->
        <nav class="p-3 space-y-0.5">
            <?php
            $mobileNav = [
                ['icon' => 'fa-home',       'label' => 'Home',          'href' => 'index.php'],
                ['icon' => 'fa-circle-question', 'label' => 'How to Play', 'href' => 'how-to-play.php'],
                ['icon' => 'fa-trophy',     'label' => 'Rankings',      'href' => 'ranking.php'],
                ['icon' => 'fa-star',       'label' => 'Hall of Fame',  'href' => 'hall-of-fame.php'],
                ['icon' => 'fa-gift',       'label' => 'Rewards',       'href' => 'rewards.php'],
                ['icon' => 'fa-user',       'label' => 'Creator Profile','href' => 'profile.php?handle=mariasantos_'],
                ['icon' => 'fa-paper-plane','label' => 'Apply Now',     'href' => 'apply.php'],
            ];
            foreach ($mobileNav as $mn):
            ?>
            <a href="<?= $mn['href'] ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm font-medium">
                <i class="fas <?= $mn['icon'] ?> text-red-600 w-5 text-center"></i>
                <?= $mn['label'] ?>
            </a>
            <?php endforeach; ?>
            <hr class="my-2">
            <a href="../index.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 text-sm text-gray-500">
                <i class="fas fa-store w-5 text-center"></i> Visit Main Store
            </a>
        </nav>
    </div>
</div>

<script>
document.getElementById('ph-mobile-menu-btn').addEventListener('click', function () {
    document.getElementById('ph-mobile-menu').classList.remove('hidden');
});
function phCloseMobileMenu(e) {
    if (e.target === document.getElementById('ph-mobile-menu')) {
        document.getElementById('ph-mobile-menu').classList.add('hidden');
    }
}
</script>
