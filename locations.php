<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$pageTitle = t('locations_page_title');
$regionFilter = trim($_GET['region'] ?? '');
$navProvinceItems = getStoreLocationProvinceNavItems();
$validRegions = [];
foreach ($navProvinceItems as $np) {
    if (($np['slug'] ?? '') !== '') {
        $validRegions[] = $np['slug'];
    }
}
if ($regionFilter !== '' && !in_array($regionFilter, $validRegions, true)) {
    $regionFilter = '';
}

$locations = [];
if (store_locations_table_exists()) {
    $locations = getActiveStoreLocations($regionFilter === '' ? null : $regionFilter);
}

$gmapKey = storefront_google_maps_api_key();
$markers = [];
foreach ($locations as $loc) {
    $lat = (float) ($loc['latitude'] ?? 0);
    $lng = (float) ($loc['longitude'] ?? 0);
    if (abs($lat) < 0.000001 && abs($lng) < 0.000001) {
        continue;
    }
    $markers[] = [
        'slug' => $loc['slug'],
        'lat' => $lat,
        'lng' => $lng,
        'title' => location_localized_field($loc, 'name'),
        'province' => $loc['province_key'] ?? 'other',
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-8 md:py-10">
    <h1 class="font-heading font-bold text-2xl md:text-3xl text-brand-600 mb-2"><?= e(t('locations_page_title')) ?></h1>
    <p class="text-gray-500 text-sm mb-6 max-w-2xl"><?= e(t('locations_page_subtitle')) ?></p>

    <?php if (!store_locations_table_exists()): ?>
    <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-4 text-sm"><?= e(t('locations_db_missing')) ?></div>
    <?php else: ?>
    <div class="flex flex-col lg:flex-row gap-8">
        <aside class="lg:w-56 shrink-0">
            <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3"><?= e(t('locations_filter_region')) ?></h2>
            <nav class="flex flex-row lg:flex-col flex-wrap gap-2 lg:gap-1">
                <?php foreach ($navProvinceItems as $np):
                    $rk = (string) ($np['slug'] ?? '');
                    $active = $regionFilter === $rk;
                    $href = $rk === '' ? 'locations.php' : 'locations.php?region=' . rawurlencode($rk);
                ?>
                <a href="<?= htmlspecialchars(baseUrl() . '/' . $href, ENT_QUOTES, 'UTF-8') ?>"
                    class="px-3 py-2 rounded-lg text-sm font-semibold whitespace-nowrap <?= $active ? 'bg-brand-600 text-white shadow' : 'bg-white border border-gray-200 text-gray-600 hover:border-brand-300' ?>">
                    <?= e($np['label'] ?? '') ?>
                </a>
                <?php endforeach; ?>
            </nav>
        </aside>
        <div class="flex-1 min-w-0 space-y-6">
            <?php if ($gmapKey !== '' && !empty($markers)): ?>
            <section class="space-y-3" aria-labelledby="locations-combined-map-heading">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <h2 id="locations-combined-map-heading" class="font-heading font-bold text-lg text-gray-900"><?= e(t('locations_map_combined_heading')) ?></h2>
                        <p class="text-xs text-gray-500 mt-1"><?= e(t('locations_near_me_hint')) ?></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="loc-near-me-btn" class="inline-flex items-center gap-2 bg-white border border-brand-200 text-brand-700 hover:bg-brand-50 px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition">
                            <i class="fas fa-location-crosshairs"></i> <?= e(t('locations_near_me')) ?>
                        </button>
                        <span id="loc-near-me-status" class="text-xs text-gray-500 hidden max-w-[220px]"></span>
                    </div>
                </div>
                <div id="store-locator-map" class="w-full h-[min(420px,60vh)] rounded-2xl border border-gray-200 bg-gray-100 overflow-hidden shadow-sm"></div>
            </section>
            <?php elseif ($gmapKey !== '' && !empty($locations) && empty($markers)): ?>
            <div class="rounded-2xl border border-dashed border-amber-200 bg-amber-50/80 p-4 text-sm text-amber-900">
                <i class="fas fa-map-pin mr-1"></i><?= e(t('locations_map_need_coords')) ?>
            </div>
            <?php elseif ($gmapKey === ''): ?>
            <div class="rounded-2xl border border-dashed border-amber-200 bg-amber-50/80 p-4 text-sm text-amber-900">
                <i class="fas fa-info-circle mr-1"></i><?= e(t('locations_map_need_key')) ?>
            </div>
            <?php endif; ?>

            <?php if (empty($locations)): ?>
            <div class="text-center py-12 text-gray-400">
                <i class="fas fa-store-slash text-4xl mb-3 opacity-50"></i>
                <p><?= e(t('locations_empty')) ?></p>
            </div>
            <?php else: ?>
            <div id="loc-store-cards-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                <?php foreach ($locations as $loc):
                    $name = location_localized_field($loc, 'name');
                    $addr = location_localized_field($loc, 'address');
                    $prov = $loc['province_key'] ?? 'other';
                    $provLabel = store_location_province_label($prov);
                    $img = trim($loc['featured_image'] ?? '');
                    $href = baseUrl() . '/location.php?slug=' . urlencode($loc['slug']);
                    $cardLat = (float) ($loc['latitude'] ?? 0);
                    $cardLng = (float) ($loc['longitude'] ?? 0);
                    $cardHasGeo = abs($cardLat) > 0.000001 || abs($cardLng) > 0.000001;
                    ?>
                <article class="loc-store-card bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition" data-slug="<?= htmlspecialchars($loc['slug'], ENT_QUOTES, 'UTF-8') ?>"<?= $cardHasGeo ? ' data-lat="' . htmlspecialchars((string) $cardLat, ENT_QUOTES, 'UTF-8') . '" data-lng="' . htmlspecialchars((string) $cardLng, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="relative block aspect-[16/10] bg-gray-100 overflow-hidden">
                        <?php if ($img !== ''): ?>
                        <img src="<?= htmlspecialchars(storefront_asset_src($img), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-gray-300"><i class="fas fa-store text-4xl"></i></div>
                        <?php endif; ?>
                        <span class="absolute bottom-2 left-2 bg-brand-600/90 text-white text-[10px] font-bold px-2 py-0.5 rounded"><?= e($provLabel) ?></span>
                    </a>
                    <div class="p-4 flex flex-col flex-1">
                        <h2 class="font-heading font-bold text-gray-900 text-sm leading-snug line-clamp-2 mb-2">
                            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-brand-600"><?= e($name) ?></a>
                        </h2>
                        <?php if ($addr !== ''): ?>
                        <p class="text-gray-500 text-xs line-clamp-2 mb-3 flex-1"><?= e($addr) ?></p>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="text-brand-600 font-semibold text-xs hover:underline"><?= e(t('loc_card_details')) ?> <i class="fas fa-chevron-right text-[10px]"></i></a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if (store_locations_table_exists() && $gmapKey !== '' && !empty($markers)):
    $locationsMapFailBox = '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-950 whitespace-pre-line leading-relaxed">' . e(t_locations_map_js_failed_message()) . '</div>';
    ?>
<script>
window.gm_authFailure = function () {
    var el = document.getElementById('store-locator-map');
    if (el) {
        el.className = 'w-full min-h-[200px] rounded-2xl border border-amber-200 bg-amber-50/50 overflow-hidden shadow-inner';
        el.innerHTML = <?= json_encode($locationsMapFailBox, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    }
};
function haversineKm(lat1, lng1, lat2, lng2) {
    var R = 6371;
    var dLat = (lat2 - lat1) * Math.PI / 180;
    var dLng = (lng2 - lng1) * Math.PI / 180;
    var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
}
function initStoreLocatorMap() {
    var data = <?= json_encode($markers, JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0)) ?>;
    var el = document.getElementById('store-locator-map');
    if (!el || !data.length || typeof google === 'undefined' || !google.maps) return;
    window.__storeLocatorMapOk = true;
    var bounds = new google.maps.LatLngBounds();
    var map = new google.maps.Map(el, {
        zoom: 6,
        center: { lat: 13.7563, lng: 100.5018 },
        mapTypeControl: true,
        streetViewControl: true,
        fullscreenControl: true
    });
    var info = new google.maps.InfoWindow();
    var storeMarkers = [];
    data.forEach(function (m) {
        var pos = { lat: m.lat, lng: m.lng };
        bounds.extend(pos);
        var marker = new google.maps.Marker({ position: pos, map: map, title: m.title });
        storeMarkers.push({ marker: marker, slug: m.slug, lat: m.lat, lng: m.lng });
        marker.addListener('click', function () {
            var base = <?= json_encode(rtrim(baseUrl(), '/') . '/', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            info.setContent('<div class="text-sm p-1 max-w-[220px]"><strong>' + (m.title || '') + '</strong><br><a class="text-brand-600 font-semibold" href="' + base + 'location.php?slug=' + encodeURIComponent(m.slug) + '"><?= e(t('loc_card_details')) ?></a></div>');
            info.open({ anchor: marker, map: map });
        });
    });
    map.fitBounds(bounds);
    if (data.length === 1) {
        map.setZoom(14);
    }
    var userMarker = null;
    window.__storeLocator = { map: map, storeMarkers: storeMarkers, data: data, userMarker: userMarker, info: info };

    var btn = document.getElementById('loc-near-me-btn');
    var st = document.getElementById('loc-near-me-status');
    var grid = document.getElementById('loc-store-cards-grid');
    if (!btn || !grid) return;

    btn.addEventListener('click', function () {
        if (!navigator.geolocation) {
            if (st) { st.textContent = <?= json_encode(t('locations_near_me_error'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>; st.classList.remove('hidden'); }
            return;
        }
        st.textContent = '…';
        st.classList.remove('hidden');
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                var uLat = pos.coords.latitude;
                var uLng = pos.coords.longitude;
                var uPos = new google.maps.LatLng(uLat, uLng);
                if (window.__storeLocator.userMarker) {
                    window.__storeLocator.userMarker.setMap(null);
                }
                window.__storeLocator.userMarker = new google.maps.Marker({
                    position: uPos,
                    map: map,
                    title: 'You',
                    icon: { path: google.maps.SymbolPath.CIRCLE, scale: 9, fillColor: '#2563eb', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 }
                });
                var b = new google.maps.LatLngBounds();
                b.extend(uPos);
                data.forEach(function (m) { b.extend({ lat: m.lat, lng: m.lng }); });
                map.fitBounds(b);
                var allCards = Array.prototype.slice.call(grid.querySelectorAll('.loc-store-card'));
                var withGeo = allCards.filter(function (c) { return c.hasAttribute('data-lat') && c.hasAttribute('data-lng'); });
                var noGeo = allCards.filter(function (c) { return !c.hasAttribute('data-lat'); });
                withGeo.sort(function (a, b) {
                    var da = haversineKm(uLat, uLng, parseFloat(a.getAttribute('data-lat')), parseFloat(a.getAttribute('data-lng')));
                    var db = haversineKm(uLat, uLng, parseFloat(b.getAttribute('data-lat')), parseFloat(b.getAttribute('data-lng')));
                    return da - db;
                });
                withGeo.concat(noGeo).forEach(function (c) { grid.appendChild(c); });
                st.textContent = <?= json_encode(t('locations_near_me_sorted'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                st.classList.remove('hidden');
            },
            function () {
                st.textContent = <?= json_encode(t('locations_near_me_denied'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                st.classList.remove('hidden');
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 }
        );
    });
}
setTimeout(function () {
    if (window.__storeLocatorMapOk) return;
    if (typeof window.gm_authFailure === 'function') window.gm_authFailure();
}, 25000);
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= htmlspecialchars($gmapKey, ENT_QUOTES, 'UTF-8') ?>&callback=initStoreLocatorMap&loading=async"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
