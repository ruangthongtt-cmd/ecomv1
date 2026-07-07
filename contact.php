<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('contact');
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (csrf_verify($_POST['csrf_token'] ?? '')) {
        $success = true;
    }
}

$contactAddr = storefront_contact_address();
$contactHours = trim((string) setting('contact_working_hours', ''));
$linkItems = storefront_contact_linktree_items();
$logoSrc = storefront_logo_url();
$siteName = storefront_display_site_name();
$heroSubtitle = t('contact_linktree_subtitle');

$stores = store_locations_table_exists() ? getActiveStoreLocations(null) : [];
$storeBase = rtrim(baseUrl(), '/') . '/';

require_once __DIR__ . '/includes/header.php';
?>

<div class="relative min-h-[65vh] overflow-hidden bg-gradient-to-b from-rose-50 via-white to-amber-50/70">
    <!-- Decorative color blobs -->
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -top-24 -left-20 w-72 h-72 rounded-full bg-brand-400/20 blur-3xl"></div>
        <div class="absolute top-10 -right-20 w-80 h-80 rounded-full bg-amber-300/30 blur-3xl"></div>
        <div class="absolute bottom-20 left-1/3 w-72 h-72 rounded-full bg-sky-300/25 blur-3xl"></div>
    </div>

    <div class="relative max-w-md mx-auto px-4 sm:px-5 pt-10 pb-16 sm:pt-12 sm:pb-20">
        <!-- Hero -->
        <header class="text-center mb-8 sm:mb-10">
            <div class="inline-block p-[3px] rounded-full bg-gradient-to-tr from-brand-500 via-amber-400 to-rose-400 shadow-xl shadow-brand-500/20">
                <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-full bg-white p-1.5 ring-4 ring-white">
                    <img src="<?= e($logoSrc) ?>" alt="" class="w-full h-full rounded-full object-contain" width="112" height="112">
                </div>
            </div>
            <h1 class="mt-5 font-heading font-extrabold text-[1.5rem] sm:text-[1.65rem] tracking-tight leading-snug
                       bg-gradient-to-r from-gray-900 via-brand-700 to-gray-900 bg-clip-text text-transparent">
                <?= e($siteName) ?>
            </h1>
            <p class="mt-1">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[0.72rem] font-bold uppercase tracking-wider
                             bg-gradient-to-r from-brand-500 to-amber-500 text-white shadow-sm shadow-brand-500/20">
                    <i class="fas fa-comments text-[0.7rem]" aria-hidden="true"></i><?= e(t('contact')) ?>
                </span>
            </p>
            <p class="text-gray-600 text-sm mt-3 max-w-sm mx-auto leading-relaxed">
                <?= e($heroSubtitle) ?>
            </p>
            <?php if ($contactAddr !== ''): ?>
            <p class="text-gray-700 text-xs sm:text-sm mt-4 max-w-sm mx-auto whitespace-pre-line leading-relaxed inline-flex items-start justify-center gap-1.5">
                <i class="fas fa-map-marker-alt text-brand-500 mt-[3px]" aria-hidden="true"></i>
                <span class="text-left"><?= e($contactAddr) ?></span>
            </p>
            <?php endif; ?>
            <?php if ($contactHours !== ''): ?>
            <p class="text-gray-500 text-xs mt-2 inline-flex items-center justify-center gap-1.5">
                <i class="far fa-clock text-amber-500" aria-hidden="true"></i><span class="whitespace-pre-line"><?= e($contactHours) ?></span>
            </p>
            <?php endif; ?>
        </header>

        <!-- Linktree buttons -->
        <nav class="space-y-3" aria-label="<?= e(t('contact_follow_us')) ?>">
            <?php foreach ($linkItems as $it):
                $href = $it['href'];
                $isExternal = str_starts_with($href, 'http');
                $accentClass = storefront_linktree_accent_class($it['accent']);
                $isLight = $it['accent'] === 'lemon8';
                $badgeClass = $isLight
                    ? 'bg-gray-900/10 text-gray-900'
                    : 'bg-white/25 text-white';
                $trailClass = $isLight ? 'text-gray-700/70' : 'text-white/80';
                $btnClass = 'group relative overflow-hidden flex w-full items-center gap-3 rounded-2xl py-3.5 px-4 text-sm sm:text-[0.95rem] font-bold tracking-wide transition duration-200 active:scale-[0.98] hover:-translate-y-0.5 ' . $accentClass;
                ?>
            <a href="<?= e($href) ?>"
                class="<?= e($btnClass) ?>"
                <?php if ($isExternal): ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 ring-white/20 text-[1.1rem] backdrop-blur-sm <?= e($badgeClass) ?>">
                    <i class="<?= e($it['icon_class']) ?>" aria-hidden="true"></i>
                </span>
                <span class="flex-1 text-center pr-2"><?= e(t($it['label_key'])) ?></span>
                <span class="w-4 shrink-0 <?= e($trailClass) ?> opacity-70 group-hover:opacity-100 group-hover:translate-x-0.5 transition" aria-hidden="true">
                    <i class="fas <?= $isExternal ? 'fa-external-link-alt' : 'fa-chevron-right' ?> text-xs"></i>
                </span>
                <span aria-hidden="true" class="pointer-events-none absolute inset-0 translate-x-[-120%] group-hover:translate-x-[120%] bg-gradient-to-r from-transparent via-white/25 to-transparent transition-transform duration-700"></span>
            </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($linkItems === []): ?>
        <p class="text-center text-sm text-amber-800 bg-amber-50 border border-amber-200/80 rounded-2xl px-4 py-3">
            <?= e(t('contact_linktree_empty_hint')) ?>
        </p>
        <?php endif; ?>

        <?php if (!empty($stores)): ?>
        <!-- Our Branches -->
        <section class="mt-12 sm:mt-14" aria-labelledby="contact-stores-title">
            <div class="flex items-center justify-center gap-2 mb-1">
                <span class="h-px w-8 bg-gradient-to-r from-transparent to-brand-400"></span>
                <span class="text-[0.7rem] font-bold uppercase tracking-widest text-brand-600"><?= e(t('locations_nav')) ?></span>
                <span class="h-px w-8 bg-gradient-to-l from-transparent to-brand-400"></span>
            </div>
            <h2 id="contact-stores-title" class="text-center font-heading font-extrabold text-xl sm:text-2xl text-gray-900 mb-4
                                                 bg-gradient-to-r from-brand-700 via-amber-600 to-brand-700 bg-clip-text text-transparent">
                <?= e(t('contact_visit_us')) ?>
            </h2>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-2 mb-5">
                <button type="button" id="contact-near-me-btn"
                    class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs sm:text-sm font-bold
                           bg-gradient-to-r from-brand-500 to-brand-700 text-white shadow-md shadow-brand-500/30
                           hover:from-brand-400 hover:to-brand-600 transition active:scale-[0.97]">
                    <i class="fas fa-location-crosshairs" aria-hidden="true"></i>
                    <span><?= e(t('locations_near_me')) ?></span>
                </button>
                <span id="contact-near-me-status" class="hidden text-xs text-gray-500"></span>
            </div>
            <p class="text-center text-[11px] text-gray-400 mb-4"><?= e(t('contact_visit_us_hint')) ?></p>

            <div id="contact-stores-grid" class="space-y-3">
                <?php foreach ($stores as $loc):
                    $name = location_localized_field($loc, 'name');
                    $addr = location_localized_field($loc, 'address');
                    $prov = $loc['province_key'] ?? 'other';
                    $provLabel = store_location_province_label($prov);
                    $img = trim($loc['featured_image'] ?? '');
                    $slug = (string) ($loc['slug'] ?? '');
                    $detailHref = $storeBase . 'location.php?slug=' . urlencode($slug);
                    $slat = (float) ($loc['latitude'] ?? 0);
                    $slng = (float) ($loc['longitude'] ?? 0);
                    $hasGeo = abs($slat) > 0.000001 || abs($slng) > 0.000001;
                    if ($hasGeo) {
                        $dirHref = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($slat . ',' . $slng);
                    } elseif ($addr !== '') {
                        $dirHref = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($addr);
                    } else {
                        $dirHref = '';
                    }
                    ?>
                <article class="contact-store-card group relative rounded-2xl overflow-hidden bg-white border border-gray-100 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition"
                         data-slug="<?= e($slug) ?>"<?= $hasGeo ? ' data-lat="' . e((string) $slat) . '" data-lng="' . e((string) $slng) . '"' : '' ?>>
                    <div class="flex items-stretch">
                        <a href="<?= e($detailHref) ?>" class="relative w-28 sm:w-32 shrink-0 bg-gradient-to-br from-brand-100 to-amber-100 overflow-hidden">
                            <?php if ($img !== ''): ?>
                            <img src="<?= e(storefront_asset_src($img)) ?>" alt="" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            <?php else: ?>
                            <div class="absolute inset-0 flex items-center justify-center text-brand-400"><i class="fas fa-store text-3xl"></i></div>
                            <?php endif; ?>
                            <span class="absolute top-1.5 left-1.5 text-[10px] font-bold px-1.5 py-0.5 rounded bg-white/90 text-brand-700 shadow-sm"><?= e($provLabel) ?></span>
                        </a>
                        <div class="flex-1 p-3 sm:p-4 min-w-0">
                            <h3 class="font-heading font-bold text-sm text-gray-900 leading-snug line-clamp-1">
                                <a href="<?= e($detailHref) ?>" class="hover:text-brand-600"><?= e($name) ?></a>
                            </h3>
                            <?php if ($addr !== ''): ?>
                            <p class="text-gray-500 text-[11px] sm:text-xs mt-1 line-clamp-2 leading-snug"><?= e($addr) ?></p>
                            <?php endif; ?>
                            <div class="flex items-center flex-wrap gap-2 mt-2">
                                <span class="contact-distance-badge hidden text-[10px] font-bold text-white bg-gradient-to-r from-emerald-500 to-emerald-600 rounded-full px-2 py-0.5 shadow-sm">
                                    <i class="fas fa-route text-[9px] mr-1" aria-hidden="true"></i><span class="contact-distance-value"></span> <?= e(t('contact_distance_km')) ?>
                                </span>
                                <?php if ($dirHref !== ''): ?>
                                <a href="<?= e($dirHref) ?>" target="_blank" rel="noopener noreferrer"
                                   data-track="click_directions" data-track-id="<?= (int) ($loc['id'] ?? 0) ?>"
                                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-sky-700 hover:text-sky-900">
                                    <i class="fas fa-directions" aria-hidden="true"></i> <?= e(t('contact_directions')) ?>
                                </a>
                                <?php endif; ?>
                                <a href="<?= e($detailHref) ?>" class="ml-auto inline-flex items-center gap-1 text-[11px] font-semibold text-brand-600 hover:text-brand-800">
                                    <?= e(t('loc_card_details')) ?> <i class="fas fa-chevron-right text-[9px]" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5">
                <a href="<?= e($storeBase . 'locations.php') ?>"
                   class="inline-flex items-center gap-2 text-sm font-bold text-brand-600 hover:text-brand-800">
                    <?= e(t('contact_view_all_stores')) ?> <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </section>
        <?php endif; ?>

        <!-- Message form (secondary) -->
        <section class="mt-12 sm:mt-14 pt-10 border-t border-gray-200/80" aria-labelledby="contact-form-title">
            <h2 id="contact-form-title" class="text-center font-heading font-bold text-lg text-gray-900 mb-1"><?= e(t('contact_send_message')) ?></h2>
            <p class="text-center text-xs text-gray-400 mb-5"><?= e(t('contact_form_note')) ?></p>

            <div class="rounded-3xl border border-white/60 bg-white/80 backdrop-blur-md p-5 sm:p-6 shadow-xl shadow-brand-500/5">
                <?php if ($success): ?>
                <div class="bg-emerald-50 border border-emerald-200/80 text-emerald-800 rounded-2xl p-5 text-center">
                    <i class="fas fa-check-circle text-3xl text-emerald-500 mb-2" aria-hidden="true"></i>
                    <p class="font-semibold text-sm"><?= e(t('contact_form_thanks')) ?></p>
                </div>
                <?php else: ?>
                <form method="POST" class="space-y-4">
                    <?php csrf_field(); ?>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5"><?= e(t('full_name')) ?> *</label>
                            <input type="text" name="name" required autocomplete="name" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1.5"><?= e(t('email')) ?> *</label>
                            <input type="email" name="email" required autocomplete="email" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 bg-white">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5"><?= e(t('contact_form_subject')) ?></label>
                        <input type="text" name="subject" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1.5"><?= e(t('contact_form_message')) ?> *</label>
                        <textarea name="message" required rows="4" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 bg-white"></textarea>
                    </div>
                    <div class="text-center">
                    <button type="submit" class="w-full sm:w-auto min-w-[200px] inline-flex items-center justify-center gap-2 bg-gradient-to-r from-brand-500 to-brand-700 hover:from-brand-400 hover:to-brand-600 text-white px-6 py-3.5 rounded-full font-bold text-sm shadow-lg shadow-brand-500/30 transition">
                        <i class="fas fa-paper-plane" aria-hidden="true"></i> <?= e(t('send')) ?>
                    </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php if (!empty($stores)): ?>
<script>
(function () {
    var btn = document.getElementById('contact-near-me-btn');
    var status = document.getElementById('contact-near-me-status');
    var grid = document.getElementById('contact-stores-grid');
    if (!btn || !grid) return;

    var MSG_SORTED = <?= json_encode(t('locations_near_me_sorted'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var MSG_DENIED = <?= json_encode(t('locations_near_me_denied'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var MSG_ERROR  = <?= json_encode(t('locations_near_me_error'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function haversineKm(lat1, lng1, lat2, lng2) {
        var R = 6371;
        var dLat = (lat2 - lat1) * Math.PI / 180;
        var dLng = (lng2 - lng1) * Math.PI / 180;
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function showStatus(text, tone) {
        if (!status) return;
        status.textContent = text;
        status.classList.remove('hidden', 'text-emerald-600', 'text-rose-600', 'text-gray-500');
        status.classList.add(tone === 'ok' ? 'text-emerald-600' : tone === 'err' ? 'text-rose-600' : 'text-gray-500');
    }

    btn.addEventListener('click', function () {
        if (!navigator.geolocation) { showStatus(MSG_ERROR, 'err'); return; }
        btn.disabled = true;
        btn.classList.add('opacity-70');
        showStatus('…', 'info');
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                var uLat = pos.coords.latitude;
                var uLng = pos.coords.longitude;
                var cards = Array.prototype.slice.call(grid.querySelectorAll('.contact-store-card'));
                var withGeo = [];
                var noGeo = [];
                cards.forEach(function (c) {
                    if (c.hasAttribute('data-lat') && c.hasAttribute('data-lng')) {
                        var dist = haversineKm(uLat, uLng,
                            parseFloat(c.getAttribute('data-lat')),
                            parseFloat(c.getAttribute('data-lng')));
                        c.__dist = dist;
                        withGeo.push(c);
                    } else {
                        noGeo.push(c);
                    }
                });
                withGeo.sort(function (a, b) { return a.__dist - b.__dist; });
                withGeo.forEach(function (c) {
                    var badge = c.querySelector('.contact-distance-badge');
                    var val = c.querySelector('.contact-distance-value');
                    if (badge && val) {
                        val.textContent = c.__dist < 10 ? c.__dist.toFixed(1) : Math.round(c.__dist).toString();
                        badge.classList.remove('hidden');
                    }
                    grid.appendChild(c);
                });
                noGeo.forEach(function (c) { grid.appendChild(c); });
                showStatus(MSG_SORTED, 'ok');
                btn.disabled = false;
                btn.classList.remove('opacity-70');
            },
            function () {
                showStatus(MSG_DENIED, 'err');
                btn.disabled = false;
                btn.classList.remove('opacity-70');
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
