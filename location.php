<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$slug = trim($_GET['slug'] ?? '');
$loc = ($slug !== '' && store_locations_table_exists()) ? getStoreLocationBySlugPublished($slug) : null;

$pageMetaDescription = '';
$pageRobots = 'index, follow';
$pageCanonicalUrl = '';
$pageOgTitle = '';
$pageOgDescription = '';
$pageOgImage = '';
$pageOgType = 'website';
$pageOgUrl = '';
$pageArticlePublishedTime = '';

$gmapKey = storefront_google_maps_api_key();

if ($loc) {
    $pageTitle = location_localized_field($loc, 'name');
    $desc = trim(localized_field($loc, 'meta_description', null, 'meta_description'));
    $locAddr = location_localized_field($loc, 'address');
    if ($desc === '') {
        $desc = $locAddr !== '' ? mb_substr($locAddr, 0, 300) : mb_substr(strip_tags(location_localized_field($loc, 'body')), 0, 300);
    }
    $pageMetaDescription = $desc;
    $pageCanonicalUrl = rtrim(baseUrl(), '/') . '/location.php?slug=' . rawurlencode($loc['slug']);
    $pageOgUrl = $pageCanonicalUrl;
    $pageOgTitle = $pageTitle;
    $pageOgDescription = $desc;
    $img = trim($loc['featured_image'] ?? '');
    if ($img !== '') {
        $pageOgImage = storefront_share_image_url($img);
    }
    if ($pageOgImage === '') {
        $pageOgImage = storefront_share_image_url(storefront_logo_url());
    }
    $pageOgType = 'article';

    $__lb = [
        '@context' => 'https://schema.org',
        '@type' => 'Store',
        'name' => $pageTitle,
        'url' => $pageCanonicalUrl,
        'image' => $pageOgImage,
    ];
    if ($locAddr !== '') {
        $__lb['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $locAddr];
    }
    if (!empty($loc['phone'])) {
        $__lb['telephone'] = (string) $loc['phone'];
    }
    if ((float) ($loc['latitude'] ?? 0) != 0.0 && (float) ($loc['longitude'] ?? 0) != 0.0) {
        $__lb['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $loc['latitude'], 'longitude' => (float) $loc['longitude']];
    }
    $pageJsonLd = $__lb;
} else {
    http_response_code(404);
    $pageTitle = t('location_not_found');
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 py-8 md:py-12">
    <?php if (!$loc): ?>
    <div class="text-center py-16">
        <i class="fas fa-store-slash text-5xl text-gray-300 mb-4"></i>
        <h1 class="font-heading font-bold text-xl text-gray-800 mb-2"><?= e(t('location_not_found')) ?></h1>
        <a href="<?= htmlspecialchars(baseUrl() . '/locations.php', ENT_QUOTES, 'UTF-8') ?>" class="text-brand-600 font-semibold hover:underline"><?= e(t('location_back_list')) ?></a>
    </div>
    <?php else: ?>
    <nav class="text-sm text-gray-500 mb-6">
        <a href="<?= htmlspecialchars(baseUrl() . '/locations.php', ENT_QUOTES, 'UTF-8') ?>" class="hover:text-brand-600"><?= e(t('locations_nav')) ?></a>
        <span class="mx-2">/</span>
        <span class="text-gray-800"><?= e(location_localized_field($loc, 'name')) ?></span>
    </nav>

    <?php
    $feat = trim($loc['featured_image'] ?? '');
    $gallery = store_location_gallery_urls($loc['gallery_json'] ?? null);
    $lat = (float) ($loc['latitude'] ?? 0);
    $lng = (float) ($loc['longitude'] ?? 0);
    $hasCoords = abs($lat) > 0.000001 || abs($lng) > 0.000001;
    $addrStr = location_localized_field($loc, 'address');
    $embedRaw = trim((string) ($loc['map_embed_src'] ?? ''));
    $embedSrc = ($embedRaw !== '' && storefront_google_maps_embed_src_is_allowed($embedRaw)) ? $embedRaw : '';
    $useEmbedMap = $embedSrc !== '';
    $showMapCoords = !$useEmbedMap && $gmapKey !== '' && $hasCoords;
    $showMapGeocode = !$useEmbedMap && $gmapKey !== '' && !$hasCoords && trim($addrStr) !== '';
    $mapsLinkHref = '';
    if ($hasCoords) {
        $mapsLinkHref = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng);
    } elseif (trim($addrStr) !== '') {
        $mapsLinkHref = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($addrStr);
    }
    $bodyHtml = location_localized_field($loc, 'body');
    $directions = location_localized_field($loc, 'directions');
    ?>

    <header class="mb-8">
        <span class="inline-block text-xs font-bold text-brand-600 mb-2"><?= e(store_location_province_label($loc['province_key'] ?? 'other')) ?></span>
        <h1 class="font-heading font-bold text-2xl md:text-3xl text-gray-900 mb-4"><?= e(location_localized_field($loc, 'name')) ?></h1>
        <div class="text-gray-600 text-sm space-y-2">
            <p class="whitespace-pre-line"><?= nl2br(e($addrStr)) ?></p>
            <?php if (trim((string) ($loc['phone'] ?? '')) !== ''): ?>
            <p><i class="fas fa-phone text-brand-500 w-5"></i> <a href="tel:<?= preg_replace('/\s+/', '', $loc['phone']) ?>" class="hover:text-brand-600"><?= e($loc['phone']) ?></a></p>
            <?php endif; ?>
            <?php if (trim((string) ($loc['line_id'] ?? '')) !== ''): ?>
            <p><i class="fab fa-line text-[#06C755] w-5"></i> <?= e($loc['line_id']) ?></p>
            <?php endif; ?>
            <?php if (trim((string) ($loc['opening_hours'] ?? '')) !== ''): ?>
            <p><i class="far fa-clock text-gray-400 w-5"></i> <span class="font-medium"><?= e(t('location_opening_hours')) ?>:</span> <?= nl2br(e($loc['opening_hours'])) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($mapsLinkHref !== '' && !$useEmbedMap && !$showMapCoords && !$showMapGeocode): ?>
        <p class="mt-4">
            <a href="<?= htmlspecialchars($mapsLinkHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" data-track="click_directions" data-track-id="<?= (int) ($loc['id'] ?? 0) ?>" class="inline-flex items-center gap-2 text-brand-600 font-semibold hover:underline text-sm">
                <i class="fas fa-map-marker-alt"></i> <?= e(t('location_open_maps')) ?>
            </a>
            <span class="block text-xs text-gray-400 mt-1"><?= e(t('location_map_no_api_hint')) ?></span>
        </p>
        <?php endif; ?>
    </header>

    <?php if ($feat !== ''): ?>
    <div class="mb-8 rounded-2xl overflow-hidden border border-gray-100 shadow-sm">
        <img src="<?= htmlspecialchars(storefront_asset_src($feat), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-auto object-cover max-h-[420px] object-center">
    </div>
    <?php endif; ?>

    <?php if ($useEmbedMap): ?>
    <section class="mb-8" aria-labelledby="loc-map-heading">
        <h2 id="loc-map-heading" class="font-heading font-bold text-lg text-gray-900 mb-1"><?= e(t('location_map_section')) ?></h2>
        <p class="text-xs text-gray-500 mb-3"><?= e(t('location_map_embed_note')) ?></p>
        <div class="relative w-full overflow-hidden rounded-2xl border border-gray-200 bg-gray-100 shadow-sm aspect-video max-h-[min(480px,60vh)] min-h-[220px]">
            <iframe class="absolute inset-0 w-full h-full border-0"
                src="<?= htmlspecialchars($embedSrc, ENT_QUOTES, 'UTF-8') ?>"
                allowfullscreen
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="<?= e(location_localized_field($loc, 'name')) ?>"></iframe>
        </div>
        <?php if ($mapsLinkHref !== ''): ?>
        <p class="mt-4">
            <a href="<?= htmlspecialchars($mapsLinkHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" data-track="click_directions" data-track-id="<?= (int) ($loc['id'] ?? 0) ?>" class="inline-flex items-center gap-2 bg-brand-600 text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-brand-700 transition shadow-sm">
                <i class="fas fa-directions"></i> <?= e(t('location_open_maps')) ?>
            </a>
        </p>
        <?php endif; ?>
    </section>
    <?php elseif ($showMapCoords || $showMapGeocode): ?>
    <section class="mb-8" aria-labelledby="loc-map-heading">
        <h2 id="loc-map-heading" class="font-heading font-bold text-lg text-gray-900 mb-3"><?= e(t('location_map_section')) ?></h2>
        <div id="store-detail-map" class="w-full h-[min(380px,55vh)] rounded-2xl border border-gray-200 bg-gray-100 overflow-hidden shadow-sm"></div>
        <?php if ($mapsLinkHref !== ''): ?>
        <p class="mt-4">
            <a href="<?= htmlspecialchars($mapsLinkHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" data-track="click_directions" data-track-id="<?= (int) ($loc['id'] ?? 0) ?>" class="inline-flex items-center gap-2 bg-brand-600 text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-brand-700 transition shadow-sm">
                <i class="fas fa-directions"></i> <?= e(t('location_open_maps')) ?>
            </a>
        </p>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($directions !== ''): ?>
    <section class="mb-8">
        <h2 class="font-heading font-bold text-lg text-gray-900 mb-2"><?= e(t('location_directions')) ?></h2>
        <div class="text-gray-600 text-sm leading-normal whitespace-pre-line"><?= e($directions) ?></div>
    </section>
    <?php endif; ?>

    <?php if ($bodyHtml !== ''): ?>
    <div class="post-body prose prose-slate max-w-none text-gray-800 leading-relaxed mb-10">
        <?= $bodyHtml ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($gallery)): ?>
    <section class="mb-10">
        <h2 class="font-heading font-bold text-lg text-gray-900 mb-4"><?= e(t('loc_gallery')) ?></h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <?php foreach ($gallery as $gurl): ?>
            <a href="<?= htmlspecialchars(storefront_asset_src($gurl), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="block aspect-square rounded-xl overflow-hidden border border-gray-100 bg-gray-50">
                <img src="<?= htmlspecialchars(storefront_asset_src($gurl), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover hover:opacity-95 transition">
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="pt-6 border-t border-gray-100">
        <a href="<?= htmlspecialchars(baseUrl() . '/locations.php', ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-2 text-brand-600 font-semibold hover:underline">
            <i class="fas fa-arrow-left"></i> <?= e(t('location_back_list')) ?>
        </a>
    </div>
    <?php endif; ?>
</div>

<?php if ($loc && !$useEmbedMap && $gmapKey !== '' && ($showMapCoords || $showMapGeocode)):
    $detailMapFailBox = '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-950 whitespace-pre-line leading-relaxed">' . e(t_locations_map_js_failed_message()) . '</div>';
    ?>
<script>
window.gm_authFailure = function () {
    var el = document.getElementById('store-detail-map');
    if (el) {
        el.className = 'w-full min-h-[200px] rounded-2xl border border-amber-200 bg-amber-50/50 overflow-hidden';
        el.innerHTML = <?= json_encode($detailMapFailBox, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    }
};
function initStoreDetailMap() {
    var el = document.getElementById('store-detail-map');
    if (!el || typeof google === 'undefined' || !google.maps) return;
    window.__storeDetailMapOk = true;
    var title = <?= json_encode(location_localized_field($loc, 'name'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    <?php if ($showMapCoords): ?>
    var pos = { lat: <?= json_encode($lat) ?>, lng: <?= json_encode($lng) ?> };
    var map = new google.maps.Map(el, {
        zoom: 16,
        center: pos,
        mapTypeControl: true,
        streetViewControl: true
    });
    new google.maps.Marker({ position: pos, map: map, title: title });
    <?php else: ?>
    var addr = <?= json_encode($addrStr, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var geocoder = new google.maps.Geocoder();
    geocoder.geocode({ address: addr }, function (results, status) {
        if (status === 'OK' && results[0]) {
            var loc = results[0].geometry.location;
            var map = new google.maps.Map(el, {
                zoom: 16,
                center: loc,
                mapTypeControl: true,
                streetViewControl: true
            });
            new google.maps.Marker({ position: loc, map: map, title: title });
        } else {
            el.innerHTML = '<div class="flex items-center justify-center h-full min-h-[200px] bg-amber-50 text-sm text-amber-900 px-4 text-center"><?= e(t('location_map_geocode_fail')) ?></div>';
        }
    });
    <?php endif; ?>
}
setTimeout(function () {
    if (window.__storeDetailMapOk) return;
    if (typeof window.gm_authFailure === 'function') window.gm_authFailure();
}, 25000);
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= htmlspecialchars($gmapKey, ENT_QUOTES, 'UTF-8') ?>&callback=initStoreDetailMap&loading=async"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
