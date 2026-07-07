<?php
$navItems = [
    ['id' => 'home',    'icon' => 'home',          'label' => 'Home',    'href' => 'index.php'],
    ['id' => 'ranking', 'icon' => 'leaderboard',   'label' => 'Ranking', 'href' => 'ranking.php'],
    ['id' => 'rewards', 'icon' => 'card_giftcard',  'label' => 'Rewards', 'href' => 'rewards.php'],
    ['id' => 'profile', 'icon' => 'person',         'label' => 'Profile', 'href' => 'profile.php?handle=mariasantos_'],
];
$curPage = $activePage ?? 'home';
?>
<nav class="fixed bottom-0 w-full z-50 rounded-t-xl bg-surface/90 backdrop-blur-md shadow-[0_-4px_20px_rgba(0,0,0,0.05)] border-t border-outline-variant flex justify-around items-center h-16 px-container-margin">
    <?php foreach ($navItems as $nav): $active = $curPage === $nav['id']; ?>
    <a href="<?= $nav['href'] ?>"
       class="flex flex-col items-center justify-center active:scale-90 duration-200
              <?= $active ? 'bg-primary-container text-on-primary-container rounded-full px-4 py-1' : 'text-on-surface-variant hover:bg-surface-container-high transition-colors' ?>">
        <span class="material-symbols-outlined" <?= $active ? 'style="font-variation-settings:\'FILL\' 1;"' : '' ?>><?= $nav['icon'] ?></span>
        <span class="font-label-sm text-label-sm"><?= $nav['label'] ?></span>
    </a>
    <?php endforeach; ?>
</nav>

<?php if (($showFab ?? true) !== false): ?>
<a href="apply.php"
   class="fixed right-6 bottom-20 md:bottom-10 z-50 w-14 h-14 bg-primary text-on-primary rounded-full shadow-2xl flex items-center justify-center active:scale-90 transition-transform md:w-auto md:px-6 md:rounded-2xl md:gap-2"
   data-track="click_apply_fab" title="Join the program">
    <span class="material-symbols-outlined">add_a_photo</span>
    <span class="hidden md:block font-headline-sm text-sm font-bold">JOIN NOW</span>
</a>
<?php endif; ?>

<?php
// Lightweight analytics: include client-side tracker if the main project analytics.js exists
$_analyticsJs = __DIR__ . '/../../assets/js/analytics.js';
if (file_exists($_analyticsJs)):
?>
<script>
window.__ANALYTICS = {
    enabled: true,
    pageType: '<?= htmlspecialchars($analyticsPageType ?? 'campaign') ?>',
    refId: null,
    endpoint: '../api/track.php'
};
</script>
<script src="../assets/js/analytics.js"></script>
<?php endif; ?>

</body>
</html>
