<?php
/**
 * Homepage image banner slider (Admin → Banners position: top | middle | bottom).
 * Expects: $slot (string), $slotBanners (list<array> with image_url), $headingKey (string lang key), $sectionClass (optional wrapper classes).
 */
if (!isset($slot, $slotBanners, $headingKey) || !is_array($slotBanners) || $slotBanners === []) {
    return;
}
$sectionClass = isset($sectionClass) ? (string) $sectionClass : 'py-4 md:py-5 bg-white border-y border-gray-100';
$slotSafe = preg_replace('/[^a-z]/', '', strtolower((string) $slot));
$sliderId = 'home-' . ($slotSafe !== '' ? $slotSafe : 'slot') . '-banner-slider';
?>
<section class="<?= htmlspecialchars($sectionClass, ENT_QUOTES, 'UTF-8') ?>" aria-labelledby="<?= htmlspecialchars($sliderId, ENT_QUOTES, 'UTF-8') ?>-heading">
    <div class="max-w-7xl mx-auto px-4">
        <h2 id="<?= htmlspecialchars($sliderId, ENT_QUOTES, 'UTF-8') ?>-heading" class="font-heading font-black text-sm md:text-base text-gray-900 mb-3"><?= e(t($headingKey)) ?></h2>
        <div id="<?= htmlspecialchars($sliderId, ENT_QUOTES, 'UTF-8') ?>" class="home-slot-image-slider relative rounded-2xl overflow-hidden border border-gray-200 bg-gray-100 shadow-sm" data-home-slot-slider="1">
            <div class="relative w-full aspect-[1024/722]">
                <?php foreach ($slotBanners as $si => $sb):
                    $sImg = trim((string) ($sb['image_url'] ?? ''));
                    $sLink = trim((string) ($sb['link_url'] ?? ''));
                    $sAlt = trim(localized_field(is_array($sb) ? $sb : [], 'title'));
                    $slideClass = 'home-slot-banner-slide absolute inset-0 transition-opacity duration-700 flex items-center justify-center p-2 md:p-4 '
                        . ($si === 0 ? 'opacity-100 z-[1] pointer-events-auto' : 'opacity-0 z-0 pointer-events-none');
                    ?>
                <div class="<?= $slideClass ?>">
                    <?php if ($sLink !== ''): ?>
                    <a href="<?= htmlspecialchars($sLink, ENT_QUOTES, 'UTF-8') ?>" class="block w-full h-full focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 rounded-xl">
                        <img src="<?= htmlspecialchars(storefront_asset_src($sImg), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($sAlt, ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-contain object-center max-h-full">
                    </a>
                    <?php else: ?>
                    <img src="<?= htmlspecialchars(storefront_asset_src($sImg), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($sAlt, ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-contain object-center max-h-full">
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($slotBanners) > 1): ?>
            <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-2 z-10">
                <?php for ($sdi = 0; $sdi < count($slotBanners); $sdi++): ?>
                <button type="button" class="slot-banner-dot w-8 h-1.5 rounded-full <?= $sdi === 0 ? 'bg-brand-600' : 'bg-gray-300' ?> transition hover:bg-brand-500" data-home-slot-dot="<?= $sdi ?>" aria-label="Slide <?= $sdi + 1 ?>"></button>
                <?php endfor; ?>
            </div>
            <button type="button" class="absolute left-2 md:left-3 top-1/2 -translate-y-1/2 w-9 h-9 bg-white/95 text-brand-700 border border-gray-200 rounded-full flex items-center justify-center shadow-md hover:bg-brand-50 transition z-10" data-home-slot-prev aria-label="Previous"><i class="fas fa-chevron-left text-sm"></i></button>
            <button type="button" class="absolute right-2 md:right-3 top-1/2 -translate-y-1/2 w-9 h-9 bg-white/95 text-brand-700 border border-gray-200 rounded-full flex items-center justify-center shadow-md hover:bg-brand-50 transition z-10" data-home-slot-next aria-label="Next"><i class="fas fa-chevron-right text-sm"></i></button>
            <?php endif; ?>
        </div>
    </div>
</section>
