<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = at('store_locations');
require_once __DIR__ . '/includes/header.php';

$message = '';
$msgType = 'success';
$tableOk = store_locations_table_exists();

$uploadDir = __DIR__ . '/../assets/uploads/store_locations/';
$uploadWebRel = 'assets/uploads/store_locations/';

function admin_store_loc_upload_realpath(?string $stored): ?string {
    if ($stored === null || $stored === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $stored)) {
        return null;
    }
    $u = str_replace('\\', '/', trim($stored));
    $u = ltrim($u, '/');
    if (str_starts_with($u, 'project2/')) {
        $u = substr($u, strlen('project2/'));
    }
    if (str_contains($u, '..')) {
        return null;
    }
    if (!str_starts_with($u, 'assets/uploads/store_locations/')) {
        return null;
    }
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return null;
    }
    $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $u);
    $real = realpath($full);
    if ($real === false || !is_file($real)) {
        return null;
    }
    $dir = realpath($root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'store_locations');
    if ($dir === false || !str_starts_with($real, $dir . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return $real;
}

$provinceOptions = store_location_province_keys();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableOk) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
        $msgType = 'error';
    } else {
        $postAction = $_POST['form_action'] ?? '';

        if ($postAction === 'delete') {
            $id = (int) ($_POST['location_id'] ?? 0);
            if ($id > 0) {
                $st = $pdo->prepare('SELECT featured_image, gallery_json FROM store_locations WHERE id = ?');
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $fp = admin_store_loc_upload_realpath($row['featured_image'] ?? '');
                    if ($fp) {
                        @unlink($fp);
                    }
                    foreach (store_location_gallery_urls($row['gallery_json'] ?? null) as $gu) {
                        $gp = admin_store_loc_upload_realpath($gu);
                        if ($gp) {
                            @unlink($gp);
                        }
                    }
                    $pdo->prepare('DELETE FROM store_locations WHERE id = ?')->execute([$id]);
                    $message = 'Location deleted.';
                }
            }
        } elseif ($postAction === 'toggle_active') {
            $id = (int) ($_POST['location_id'] ?? 0);
            if ($id > 0) {
                $pdo->exec('UPDATE store_locations SET is_active = 1 - is_active, updated_at = NOW() WHERE id = ' . (int) $id);
                $message = 'Status updated.';
            }
        } elseif ($postAction === 'save') {
            $featuredUploadFailed = false;
            $id = (int) ($_POST['location_id'] ?? 0);
            $provinceKey = $_POST['province_key'] ?? 'other';
            if (!in_array($provinceKey, $provinceOptions, true)) {
                $provinceKey = 'other';
            }
            $isActive = !empty($_POST['is_active']) ? 1 : 0;
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            $nameEn = trim($_POST['name_en'] ?? '');
            $nameTh = trim($_POST['name_th'] ?? '');
            $nameCn = trim($_POST['name_cn'] ?? '');
            $slugIn = trim($_POST['slug'] ?? '');
            $slug = $slugIn !== '' ? $slugIn : admin_slug_from_title($nameEn !== '' ? $nameEn : ($nameTh !== '' ? $nameTh : $nameCn));
            $slug = admin_store_location_unique_slug($slug, $id > 0 ? $id : null);

            $addressEn = trim($_POST['address_en'] ?? '');
            $addressTh = trim($_POST['address_th'] ?? '');
            $addressCn = trim($_POST['address_cn'] ?? '');
            $dirEn = trim($_POST['directions_en'] ?? '');
            $dirTh = trim($_POST['directions_th'] ?? '');
            $dirCn = trim($_POST['directions_cn'] ?? '');
            $bodyEn = sanitize_post_html($_POST['body_en'] ?? '');
            $bodyTh = sanitize_post_html($_POST['body_th'] ?? '');
            $bodyCn = sanitize_post_html($_POST['body_cn'] ?? '');
            $metaDescription = trim($_POST['meta_description'] ?? '');
            $metaDescriptionEn = trim((string) ($_POST['meta_description_en'] ?? '')) ?: null;
            $metaDescriptionTh = trim((string) ($_POST['meta_description_th'] ?? '')) ?: null;
            $metaDescriptionCn = trim((string) ($_POST['meta_description_cn'] ?? '')) ?: null;
            $phone = trim($_POST['phone'] ?? '');
            $lineId = trim($_POST['line_id'] ?? '');
            $openingHours = trim($_POST['opening_hours'] ?? '');
            $openingHoursEn = trim((string) ($_POST['opening_hours_en'] ?? '')) ?: null;
            $openingHoursTh = trim((string) ($_POST['opening_hours_th'] ?? '')) ?: null;
            $openingHoursCn = trim((string) ($_POST['opening_hours_cn'] ?? '')) ?: null;
            $lat = (float) str_replace(',', '.', (string) ($_POST['latitude'] ?? '0'));
            $lng = (float) str_replace(',', '.', (string) ($_POST['longitude'] ?? '0'));
            $googleReviewUrl = trim($_POST['google_review_url'] ?? '');
            if ($googleReviewUrl !== '' && !preg_match('#^https?://#i', $googleReviewUrl)) {
                $googleReviewUrl = '';
            }

            $mapEmbedIn = admin_parse_google_maps_embed_input($_POST['map_embed_src'] ?? '');
            $mapEmbedSrc = '';
            if ($mapEmbedIn !== '') {
                if (storefront_google_maps_embed_src_is_allowed($mapEmbedIn)) {
                    $mapEmbedSrc = $mapEmbedIn;
                    $refreshEmbedCoords = !empty($_POST['refresh_coords_from_embed']);
                    if ((abs($lat) < 0.000001 && abs($lng) < 0.000001) || $refreshEmbedCoords) {
                        $ex = admin_extract_lat_lng_from_google_maps_embed($mapEmbedSrc);
                        if ($ex !== null) {
                            $lat = $ex['lat'];
                            $lng = $ex['lng'];
                        }
                    }
                } else {
                    $message = 'Google Maps embed: use the https://www.google.com/maps/embed... link from Share → Embed a map (or paste the full iframe).';
                    $msgType = 'error';
                    $featuredUploadFailed = true;
                }
            }

            $prevFeatured = '';
            if ($id > 0) {
                $stPf = $pdo->prepare('SELECT featured_image FROM store_locations WHERE id = ?');
                $stPf->execute([$id]);
                $prevFeatured = trim((string) ($stPf->fetchColumn() ?: ''));
            }
            $featuredImage = trim($_POST['featured_image'] ?? '');

            if (isset($_FILES['featured_image_file']) && $_FILES['featured_image_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['featured_image_file'];
                $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                $maxSize = 5 * 1024 * 1024;
                if (!in_array($file['type'], $allowedMime, true)) {
                    $message = 'Featured image: JPG, PNG, WEBP, or GIF only.';
                    $msgType = 'error';
                    $featuredUploadFailed = true;
                } elseif ($file['size'] > $maxSize) {
                    $message = 'Featured image: max 5MB.';
                    $msgType = 'error';
                    $featuredUploadFailed = true;
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        $message = 'Featured image: invalid extension.';
                        $msgType = 'error';
                        $featuredUploadFailed = true;
                    } else {
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        $newName = 'loc_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
                            $featuredImage = $uploadWebRel . $newName;
                        } else {
                            $message = 'Featured image upload failed.';
                            $msgType = 'error';
                            $featuredUploadFailed = true;
                        }
                    }
                }
            }

            $galleryList = [];
            if (!$featuredUploadFailed && $id > 0) {
                $stG = $pdo->prepare('SELECT gallery_json FROM store_locations WHERE id = ?');
                $stG->execute([$id]);
                $galleryList = store_location_gallery_urls($stG->fetchColumn());
            }
            $remove = $_POST['gallery_remove'] ?? [];
            if (is_array($remove)) {
                foreach ($galleryList as $gu) {
                    if (in_array($gu, $remove, true)) {
                        $gp = admin_store_loc_upload_realpath($gu);
                        if ($gp) {
                            @unlink($gp);
                        }
                    }
                }
                $galleryList = array_values(array_filter($galleryList, static function ($u) use ($remove) {
                    return !in_array($u, $remove, true);
                }));
            }

            if (!$featuredUploadFailed && isset($_FILES['gallery_new']) && is_array($_FILES['gallery_new']['name'])) {
                $gn = $_FILES['gallery_new'];
                $n = count($gn['name']);
                for ($i = 0; $i < $n; $i++) {
                    if (($gn['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    $file = [
                        'name' => $gn['name'][$i],
                        'type' => $gn['type'][$i],
                        'tmp_name' => $gn['tmp_name'][$i],
                        'error' => $gn['error'][$i],
                        'size' => $gn['size'][$i],
                    ];
                    $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                    if (!in_array($file['type'], $allowedMime, true) || $file['size'] > 5 * 1024 * 1024) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        continue;
                    }
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newName = 'gal_' . time() . '_' . $i . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
                        $galleryList[] = $uploadWebRel . $newName;
                    }
                }
            }

            $galleryJson = json_encode(array_values($galleryList), JSON_UNESCAPED_UNICODE);

            if (!$featuredUploadFailed) {
                if ($id > 0 && $prevFeatured !== '' && $prevFeatured !== $featuredImage) {
                    $oldP = admin_store_loc_upload_realpath($prevFeatured);
                    if ($oldP) {
                        @unlink($oldP);
                    }
                }

                $cols = [
                    $slug, $provinceKey, $isActive, $sortOrder,
                    $nameEn, $nameTh, $nameCn,
                    $addressEn, $addressTh, $addressCn,
                    $dirEn, $dirTh, $dirCn,
                    $bodyEn, $bodyTh, $bodyCn,
                    $metaDescription, $metaDescriptionEn, $metaDescriptionTh, $metaDescriptionCn,
                    $phone, $lineId,
                    $openingHours, $openingHoursEn, $openingHoursTh, $openingHoursCn,
                    $lat, $lng, $mapEmbedSrc, $featuredImage, $galleryJson, $googleReviewUrl ?: null,
                ];

                if ($id > 0) {
                    $cols[] = $id;
                    $sql = 'UPDATE store_locations SET slug=?, province_key=?, is_active=?, sort_order=?, '
                        . 'name_en=?, name_th=?, name_cn=?, address_en=?, address_th=?, address_cn=?, '
                        . 'directions_en=?, directions_th=?, directions_cn=?, body_en=?, body_th=?, body_cn=?, '
                        . 'meta_description=?, meta_description_en=?, meta_description_th=?, meta_description_cn=?, '
                        . 'phone=?, line_id=?, '
                        . 'opening_hours=?, opening_hours_en=?, opening_hours_th=?, opening_hours_cn=?, '
                        . 'latitude=?, longitude=?, map_embed_src=?, featured_image=?, gallery_json=?, google_review_url=? WHERE id=?';
                    $pdo->prepare($sql)->execute($cols);
                    $message = 'Location updated.';
                } else {
                    $sql = 'INSERT INTO store_locations (slug, province_key, is_active, sort_order, '
                        . 'name_en, name_th, name_cn, address_en, address_th, address_cn, '
                        . 'directions_en, directions_th, directions_cn, body_en, body_th, body_cn, '
                        . 'meta_description, meta_description_en, meta_description_th, meta_description_cn, '
                        . 'phone, line_id, '
                        . 'opening_hours, opening_hours_en, opening_hours_th, opening_hours_cn, '
                        . 'latitude, longitude, map_embed_src, featured_image, gallery_json, google_review_url) '
                        . 'VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                    $pdo->prepare($sql)->execute($cols);
                    $message = 'Location created.';
                }
            }
        }
    }
}

$locationsList = [];
if ($tableOk) {
    $locationsList = $pdo->query('SELECT * FROM store_locations ORDER BY sort_order ASC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
}

$editLoc = null;
if ($tableOk && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM store_locations WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editLoc = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$isAdd = isset($_GET['action']) && $_GET['action'] === 'add';
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($message, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= $msgType === 'error' ? "'error'" : "'success'" ?>));</script>
<?php endif; ?>

<?php if (!$tableOk): ?>
<div class="max-w-3xl bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-6 text-sm">
    <p class="font-bold mb-2">Table <code class="bg-amber-100 px-1 rounded">store_locations</code> not found</p>
    <p>Run <code class="bg-amber-100 px-1 rounded">database_store_locations.sql</code> in phpMyAdmin, then refresh.</p>
</div>
<?php require_once __DIR__ . '/includes/footer.php';
exit;
endif; ?>

<?php if ($editLoc || $isAdd): ?>
<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="locations.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $editLoc ? 'Edit location' : 'New location' ?></h2>
    </div>

    <form id="loc-edit-form" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-6">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save">
        <?php if ($editLoc): ?><input type="hidden" name="location_id" value="<?= (int) $editLoc['id'] ?>"><?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Province / area</label>
                <select name="province_key" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    <?php foreach ($provinceOptions as $pk): ?>
                    <option value="<?= htmlspecialchars($pk, ENT_QUOTES, 'UTF-8') ?>" <?= (($editLoc['province_key'] ?? 'other') === $pk) ? 'selected' : '' ?>><?= htmlspecialchars(admin_store_location_province_option_label($pk)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Active</label>
                <label class="inline-flex items-center gap-2 mt-2 text-sm"><input type="checkbox" name="is_active" value="1" <?= (($editLoc['is_active'] ?? 1) == 1) ? 'checked' : '' ?>> Visible on site</label>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sort order</label>
                <input type="number" name="sort_order" value="<?= (int) ($editLoc['sort_order'] ?? 0) ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">URL slug</label>
            <input type="text" name="slug" value="<?= htmlspecialchars($editLoc['slug'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono" placeholder="auto from English name">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Latitude</label>
                <input type="text" name="latitude" value="<?= htmlspecialchars((string) ($editLoc['latitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="13.7563">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Longitude</label>
                <input type="text" name="longitude" value="<?= htmlspecialchars((string) ($editLoc['longitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="100.5018">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Google Maps embed (optional)</label>
            <textarea name="map_embed_src" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono" placeholder="https://www.google.com/maps/embed?pb=..."><?= htmlspecialchars(trim((string) ($editLoc['map_embed_src'] ?? '')), ENT_QUOTES, 'UTF-8') ?></textarea>
            <p class="text-xs text-gray-500 mt-1">Open Google Maps → Share → <strong>Embed a map</strong> → copy the <code class="bg-gray-100 px-1 rounded">src=&quot;...&quot;</code> URL only, or paste the whole iframe. Shown on the branch page <strong>without</strong> needing the JavaScript API key.</p>
            <label class="mt-2 flex items-start gap-2 text-sm text-gray-700 cursor-pointer">
                <input type="checkbox" name="refresh_coords_from_embed" value="1" class="mt-1 rounded border-gray-300">
                <span>Overwrite latitude / longitude from this embed when the link contains coordinates (use after changing the embed).</span>
            </label>
            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mt-2">If lat/lng are empty, we <strong>try to fill them automatically</strong> from the embed URL (works for most Google “Embed a map” links). If they stay zero, paste coordinates manually or shorten the URL and try again.</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Google Review URL <span class="text-xs text-gray-400 font-normal">(สำหรับ Campaign รีวิว)</span></label>
            <input type="url" name="google_review_url" value="<?= htmlspecialchars($editLoc['google_review_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="https://g.page/r/XXXXX/review">
            <p class="text-xs text-gray-500 mt-1">Google Business Profile → Get more reviews → copy the short link. ลูกค้าจะถูกส่งไปที่นี่เพื่อเขียนรีวิว Google</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Featured image</label>
            <?php $featCur = trim($editLoc['featured_image'] ?? ''); ?>
            <?php if ($featCur !== ''): ?>
            <div class="mb-2"><img src="<?= htmlspecialchars(storefront_asset_src($featCur), ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-24 rounded-lg border"></div>
            <?php endif; ?>
            <input type="file" name="featured_image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-brand-50 file:text-brand-700">
            <div class="flex gap-2 mt-2">
                <input type="text" name="featured_image" id="loc_featured_image_input" value="<?= htmlspecialchars($featCur, ENT_QUOTES, 'UTF-8') ?>" class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="Or paste URL / path">
                <button type="button" onclick="AdminMediaPicker.open({ folder: 'store_locations', onSelect: function(item){ document.getElementById('loc_featured_image_input').value = item.web; } })" class="whitespace-nowrap bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-3 py-2 rounded-lg"><i class="fas fa-photo-film mr-1"></i> <?= at('browse_library') ?></button>
            </div>
        </div>

        <?php $gall = $editLoc ? store_location_gallery_urls($editLoc['gallery_json'] ?? null) : []; ?>
        <?php if (!empty($gall)): ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Gallery (uncheck to remove)</label>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <?php foreach ($gall as $gi => $gu): ?>
                <label class="relative block rounded-lg border border-gray-200 overflow-hidden cursor-pointer">
                    <img src="<?= htmlspecialchars(storefront_asset_src($gu), ENT_QUOTES, 'UTF-8') ?>" class="w-full h-24 object-cover">
                    <span class="absolute bottom-0 left-0 right-0 bg-black/50 text-white text-[10px] p-1 text-center">Remove <input type="checkbox" name="gallery_remove[]" value="<?= htmlspecialchars($gu, ENT_QUOTES, 'UTF-8') ?>" class="align-middle ml-1"></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Add gallery images</label>
            <input type="file" name="gallery_new[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-gray-100">
        </div>

        <div class="border-t border-gray-100 pt-6 space-y-4">
            <h3 class="font-bold text-gray-800 text-sm">Names & addresses</h3>
            <?php foreach (['en' => 'English', 'th' => 'Thai', 'cn' => 'Chinese'] as $lc => $label): ?>
            <div class="space-y-2 p-4 bg-gray-50 rounded-xl">
                <p class="text-xs font-bold text-gray-500 uppercase"><?= htmlspecialchars($label) ?></p>
                <input type="text" name="name_<?= $lc ?>" placeholder="Name" value="<?= htmlspecialchars($editLoc['name_' . $lc] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                <textarea name="address_<?= $lc ?>" rows="2" placeholder="Address" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars($editLoc['address_' . $lc] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <textarea name="directions_<?= $lc ?>" rows="2" placeholder="How to get there" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars($editLoc['directions_' . $lc] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <textarea name="body_<?= $lc ?>" rows="5" placeholder="Detail HTML (sanitized on save)" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono"><?= htmlspecialchars($editLoc['body_' . $lc] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($editLoc['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">LINE ID</label>
                <input type="text" name="line_id" value="<?= htmlspecialchars($editLoc['line_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><?= at('opening_hours_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
            <textarea name="opening_hours" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars($editLoc['opening_hours'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                <div>
                    <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('opening_hours_label') ?> (<?= at('lang_th') ?>)</label>
                    <textarea name="opening_hours_th" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editLoc['opening_hours_th'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div>
                    <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('opening_hours_label') ?> (<?= at('lang_en') ?>)</label>
                    <textarea name="opening_hours_en" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editLoc['opening_hours_en'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div>
                    <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('opening_hours_label') ?> (<?= at('lang_cn') ?>)</label>
                    <textarea name="opening_hours_cn" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editLoc['opening_hours_cn'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><?= at('meta_description_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
            <textarea name="meta_description" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars($editLoc['meta_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                <div>
                    <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_description_label') ?> (<?= at('lang_th') ?>)</label>
                    <textarea name="meta_description_th" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editLoc['meta_description_th'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div>
                    <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_description_label') ?> (<?= at('lang_en') ?>)</label>
                    <textarea name="meta_description_en" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editLoc['meta_description_en'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div>
                    <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_description_label') ?> (<?= at('lang_cn') ?>)</label>
                    <textarea name="meta_description_cn" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editLoc['meta_description_cn'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
                <i class="fas fa-save"></i> <?= at('save') ?>
            </button>
            <a href="locations.php" class="px-6 py-2.5 rounded-xl border border-gray-200 text-sm text-gray-600 hover:bg-gray-50"><?= at('cancel') ?></a>
        </div>
    </form>
</div>

<?php else: ?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <h2 class="font-bold text-gray-800 text-lg">Store locations</h2>
    <a href="locations.php?action=add" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-xl text-sm font-medium shadow">
        <i class="fas fa-plus"></i> <?= at('add') ?>
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3 font-semibold">Name</th>
                    <th class="px-4 py-3 font-semibold">Province</th>
                    <th class="px-4 py-3 font-semibold">Slug</th>
                    <th class="px-4 py-3 font-semibold">Active</th>
                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($locationsList)): ?>
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No locations yet.</td></tr>
                <?php else: ?>
                <?php foreach ($locationsList as $row):
                    $nm = trim($row['name_en'] ?? '') ?: (trim($row['name_th'] ?? '') ?: trim($row['name_cn'] ?? ''));
                    if ($nm === '') {
                        $nm = '(no name)';
                    }
                    $viewUrl = rtrim(siteUrl(), '/') . '/location.php?slug=' . rawurlencode($row['slug']);
                    ?>
                <tr class="hover:bg-gray-50/80">
                    <td class="px-4 py-3 font-medium text-gray-800"><?= htmlspecialchars($nm) ?></td>
                    <td class="px-4 py-3 text-xs"><?= htmlspecialchars(admin_store_location_province_option_label($row['province_key'] ?? '')) ?></td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($row['slug']) ?></td>
                    <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full <?= !empty($row['is_active']) ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' ?>"><?= !empty($row['is_active']) ? 'yes' : 'no' ?></span></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="<?= htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-gray-400 hover:text-brand-600 mr-2"><i class="fas fa-external-link-alt"></i></a>
                        <a href="locations.php?edit=<?= (int) $row['id'] ?>" class="text-brand-600 hover:underline mr-2"><?= at('edit') ?></a>
                        <form method="POST" class="inline" onsubmit="return confirm('Toggle active?');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="toggle_active">
                            <input type="hidden" name="location_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" class="text-amber-600 hover:underline mr-2 text-xs">Toggle</button>
                        </form>
                        <form method="POST" class="inline" onsubmit="return confirmDelete('Delete this location?');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="location_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" class="text-red-500 hover:underline text-xs"><?= at('delete') ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
