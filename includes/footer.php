</main>

<!-- Footer -->
<footer class="bg-white border-t-4 border-brand-600 mt-8 <?= !empty($ptnHideMainSiteCart) ? 'mb-0' : 'mb-14 md:mb-0' ?>">
    <div class="max-w-7xl mx-auto px-4 py-10">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <div>
                <div class="flex items-center gap-1.5 mb-4">
                    <div class="w-9 h-9 bg-brand-600 rounded-lg flex items-center justify-center">
                        <span class="text-white font-heading font-black text-sm">100</span>
                    </div>
                    <div class="leading-none">
                        <div class="font-heading font-bold text-sm text-gray-800">BAHT SHOP</div>
                        <div class="text-[10px] text-gray-400 tracking-wider">THAILAND</div>
                    </div>
                </div>
                <p class="text-gray-400 text-sm leading-relaxed">Quality Thai products at unbeatable prices. Mix & Match deals for retail and wholesale worldwide.</p>
                <?php
                $fFb = trim((string) setting('contact_facebook', ''));
                $fIg = trim((string) setting('contact_instagram', ''));
                $fTt = trim((string) setting('contact_tiktok', ''));
                $fLine = storefront_line_oa_href();
                ?>
                <div class="flex gap-2 mt-4 flex-wrap">
                    <?php if ($fFb !== '' && preg_match('#^https?://#i', $fFb)): ?>
                    <a href="<?= e($fFb) ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 bg-gray-100 hover:bg-brand-600 hover:text-white text-gray-400 rounded-lg flex items-center justify-center transition" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if ($fIg !== '' && preg_match('#^https?://#i', $fIg)): ?>
                    <a href="<?= e($fIg) ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 bg-gray-100 hover:bg-brand-600 hover:text-white text-gray-400 rounded-lg flex items-center justify-center transition" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if ($fLine !== ''): ?>
                    <a href="<?= e($fLine) ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 bg-[#06C755] text-white rounded-lg flex items-center justify-center transition hover:opacity-80" title="LINE"><i class="fab fa-line"></i></a>
                    <?php endif; ?>
                    <?php if ($fTt !== '' && preg_match('#^https?://#i', $fTt)): ?>
                    <a href="<?= e($fTt) ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 bg-gray-100 hover:bg-brand-600 hover:text-white text-gray-400 rounded-lg flex items-center justify-center transition" title="TikTok"><i class="fab fa-tiktok"></i></a>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h4 class="font-bold text-sm text-gray-800 mb-4">Quick Links</h4>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><a href="<?= baseUrl() ?>/products.php" class="hover:text-brand-600 transition"><?= t('all_products') ?></a></li>
                    <li><a href="<?= baseUrl() ?>/products.php?deal=1" class="hover:text-brand-600 transition">3 for ฿100</a></li>
                    <li><a href="<?= baseUrl() ?>/products.php?deal=2" class="hover:text-brand-600 transition">5 for ฿100</a></li>
                    <li><a href="<?= baseUrl() ?>/locations.php" class="hover:text-brand-600 transition"><?= t('locations_nav') ?></a></li>
                    <li><a href="<?= baseUrl() ?>/news.php" class="hover:text-brand-600 transition"><?= t('news_nav') ?></a></li>
                    <li><a href="<?= baseUrl() ?>/wholesale.php" class="hover:text-brand-600 transition"><?= t('wholesale') ?></a></li>
                    <li><a href="<?= baseUrl() ?>/order-tracking.php" class="hover:text-brand-600 transition"><?= t('order_tracking') ?></a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold text-sm text-gray-800 mb-4"><?= t('account') ?></h4>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><a href="<?= baseUrl() ?>/login.php" class="hover:text-brand-600 transition"><?= t('login') ?></a></li>
                    <li><a href="<?= baseUrl() ?>/register.php" class="hover:text-brand-600 transition"><?= t('register') ?></a></li>
                    <li><a href="<?= !empty($ptnHideMainSiteCart) ? htmlspecialchars(branchPtnStorefrontUrl() . 'cart.php', ENT_QUOTES, 'UTF-8') : baseUrl() . '/cart.php' ?>" class="hover:text-brand-600 transition"><?= t('cart') ?></a></li>
                    <li><a href="<?= baseUrl() ?>/contact.php" class="hover:text-brand-600 transition"><?= t('contact') ?></a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold text-sm text-gray-800 mb-4"><?= t('contact') ?></h4>
                <?php
                $fAddr = storefront_contact_address();
                $fPhone = trim((string) setting('contact_phone', ''));
                $fEmail = trim((string) setting('contact_email', ''));
                $fLineId = trim((string) setting('contact_line', ''));
                $fLineH = storefront_line_oa_href();
                $fPhoneHref = $fPhone;
                if ($fPhoneHref !== '') {
                    if (str_starts_with($fPhoneHref, '+')) {
                        $fPhoneHref = 'tel:' . preg_replace('/[^\d+]+/', '', $fPhoneHref);
                    } else {
                        $fPhoneHref = 'tel:' . preg_replace('/\D+/', '', $fPhoneHref);
                    }
                }
                ?>
                <ul class="space-y-2 text-sm text-gray-400">
                    <?php if ($fAddr !== ''): ?>
                    <li class="flex items-start gap-2"><i class="fas fa-location-dot text-brand-500 w-4 flex-shrink-0 mt-0.5"></i> <span class="break-words"><?= e($fAddr) ?></span></li>
                    <?php endif; ?>
                    <?php if ($fPhone !== ''): ?>
                    <li class="flex items-center gap-2"><i class="fas fa-phone text-brand-500 w-4"></i> <a href="<?= e($fPhoneHref) ?>" class="hover:text-brand-600"><?= e($fPhone) ?></a></li>
                    <?php endif; ?>
                    <?php if ($fEmail !== ''): ?>
                    <li class="flex items-center gap-2"><i class="fas fa-envelope text-brand-500 w-4"></i> <a href="mailto:<?= e($fEmail) ?>" class="hover:text-brand-600 break-all"><?= e($fEmail) ?></a></li>
                    <?php endif; ?>
                    <?php if ($fLineId !== ''): ?>
                    <li class="flex items-center gap-2 flex-wrap"><i class="fab fa-line text-[#06C755] w-4"></i> <?= e($fLineId) ?><?php if ($fLineH !== ''): ?> <a href="<?= e($fLineH) ?>" target="_blank" rel="noopener" class="text-brand-500 hover:underline text-xs">LINE</a><?php endif; ?></li>
                    <?php endif; ?>
                </ul>
                <div class="mt-4 flex gap-2 flex-wrap">
                    <span class="bg-gray-100 px-2 py-1 rounded text-xs text-gray-500 flex items-center gap-1"><i class="fab fa-cc-visa"></i> Visa</span>
                    <span class="bg-gray-100 px-2 py-1 rounded text-xs text-gray-500 flex items-center gap-1"><i class="fab fa-cc-mastercard"></i> MC</span>
                    <span class="bg-gray-100 px-2 py-1 rounded text-xs text-gray-500 flex items-center gap-1"><i class="fas fa-qrcode"></i> QR</span>
                    <span class="bg-gray-100 px-2 py-1 rounded text-xs text-gray-500 flex items-center gap-1"><i class="fas fa-money-bill-wave"></i> COD</span>
                </div>
            </div>
        </div>
    </div>
    <div class="bg-brand-600 py-3">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-white/80 text-xs">
            <p>&copy; <?= date('Y') ?> 100 Baht Shop Thailand. All rights reserved.</p>
            <p>Made with <i class="fas fa-heart text-gold-400"></i> in Thailand 🇹🇭</p>
        </div>
    </div>
</footer>

<?php if (empty($ptnHideMainSiteCart)): ?>
<?php include __DIR__ . '/bottom-menu.php'; ?>
<?php endif; ?>
<?php include __DIR__ . '/live-chat.php'; ?>

<script>window.APP_WEB_PATH=<?= json_encode(defined('APP_WEB_BASE') ? APP_WEB_BASE : '', JSON_UNESCAPED_SLASHES) ?>;</script>
<?php
$gtagGaIdFooter = trim((string) setting('seo_google_analytics', ''));
if ($gtagGaIdFooter !== '' && preg_match('/^G-[A-Z0-9]+$/i', $gtagGaIdFooter)):
?>
<script>
window.addEventListener('load', function () {
    var id = <?= json_encode($gtagGaIdFooter, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var s = document.createElement('script');
    s.async = true;
    s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    document.head.appendChild(s);
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    window.gtag = gtag;
    gtag('js', new Date());
    gtag('config', id);
});
</script>
<?php endif; ?>
<script src="<?= baseUrl() ?>/assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<?php if (analytics_enabled()): ?>
<script src="<?= baseUrl() ?>/assets/js/analytics.js" defer></script>
<?php endif; ?>
</body>
</html>
