<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/admin_lang.php';
require_once __DIR__ . '/../includes/lang.php';
$pageTitle = at('posts');
require_once __DIR__ . '/includes/header.php';

$message = '';
$msgType = 'success';
$tableOk = posts_table_exists();

$typeFilter = trim($_GET['type'] ?? '');
if ($typeFilter !== '' && !in_array($typeFilter, ['news', 'pr', 'seo'], true)) {
    $typeFilter = '';
}

function admin_post_parse_datetime(?string $raw): ?string {
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    $ts = strtotime($raw);
    if ($ts === false) {
        return null;
    }

    return date('Y-m-d H:i:s', $ts);
}

/** Safe filesystem path for a featured image stored under assets/uploads/posts/, or null. */
function admin_post_featured_realpath(?string $stored): ?string {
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
    if (!str_starts_with($u, 'assets/uploads/posts/')) {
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
    $dir = realpath($root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'posts');
    if ($dir === false || !str_starts_with($real, $dir . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return $real;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableOk) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
        $msgType = 'error';
    } else {
        $postAction = $_POST['form_action'] ?? '';

        if ($postAction === 'delete') {
            $id = (int) ($_POST['post_id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
                $message = 'Post deleted.';
            }
        } elseif ($postAction === 'toggle_status') {
            $id = (int) ($_POST['post_id'] ?? 0);
            if ($id > 0) {
                $st = $pdo->prepare('SELECT status, published_at FROM posts WHERE id = ?');
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $new = ($row['status'] === 'published') ? 'draft' : 'published';
                    $pub = $row['published_at'];
                    if ($new === 'published' && (empty($pub) || $pub === '0000-00-00 00:00:00')) {
                        $pdo->prepare("UPDATE posts SET status = ?, published_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([$new, $id]);
                    } else {
                        $pdo->prepare('UPDATE posts SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$new, $id]);
                    }
                    $message = 'Status updated.';
                }
            }
        } elseif ($postAction === 'save') {
            // Best-effort: add column on old DBs that never ran database_posts_nearby_stores.sql
            posts_ensure_nearby_store_slugs_column();
            $id = (int) ($_POST['post_id'] ?? 0);
            $prevFeatured = '';
            if ($id > 0) {
                $stPf = $pdo->prepare('SELECT featured_image FROM posts WHERE id = ?');
                $stPf->execute([$id]);
                $prevFeatured = trim((string) ($stPf->fetchColumn() ?: ''));
            }

            $uploadDir = __DIR__ . '/../assets/uploads/posts/';
            $uploadWebRel = 'assets/uploads/posts/';
            $featuredImage = trim($_POST['featured_image'] ?? '');
            $featuredUploadFailed = false;

            if (isset($_FILES['featured_image_file']) && $_FILES['featured_image_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['featured_image_file'];
                $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                $maxSize = 5 * 1024 * 1024;
                if (!in_array($file['type'], $allowedMime, true)) {
                    $message = 'Featured image: use JPG, PNG, WEBP, or GIF.';
                    $msgType = 'error';
                    $featuredUploadFailed = true;
                } elseif ($file['size'] > $maxSize) {
                    $message = 'Featured image: max 5MB.';
                    $msgType = 'error';
                    $featuredUploadFailed = true;
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        $message = 'Featured image: invalid file extension.';
                        $msgType = 'error';
                        $featuredUploadFailed = true;
                    } else {
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        $baseName = 'feat_' . time() . '_' . bin2hex(random_bytes(4));
                        $optimized = ImageOptimizer::saveUpload(
                            $file,
                            $uploadDir,
                            $baseName,
                            ImageOptimizer::PROFILE_POST,
                            $uploadWebRel
                        );
                        if ($optimized !== null) {
                            $featuredImage = $optimized;
                        } else {
                            $message = 'Featured image upload failed.';
                            $msgType = 'error';
                            $featuredUploadFailed = true;
                        }
                    }
                }
            }

            if (!$featuredUploadFailed) {
            $type = $_POST['type'] ?? 'news';
            if (!in_array($type, ['news', 'pr', 'seo'], true)) {
                $type = 'news';
            }
            $status = $_POST['status'] ?? 'draft';
            if (!in_array($status, ['draft', 'published'], true)) {
                $status = 'draft';
            }

            $titleEn = trim($_POST['title_en'] ?? '');
            $titleTh = trim($_POST['title_th'] ?? '');
            $titleCn = trim($_POST['title_cn'] ?? '');
            $slugIn = trim($_POST['slug'] ?? '');
            $slug = $slugIn;
            if ($slug === '') {
                $baseTitle = $titleEn !== '' ? $titleEn : ($titleTh !== '' ? $titleTh : $titleCn);
                $slug = admin_slug_from_title($baseTitle);
            }
            $slug = admin_post_unique_slug($slug, $id > 0 ? $id : null);

            $rawPub = $_POST['published_at'] ?? '';
            $publishedAt = admin_post_parse_datetime($rawPub);
            if ($status === 'published' && $publishedAt === null) {
                $publishedAt = date('Y-m-d H:i:s');
            }
            if ($status === 'draft') {
                $publishedAt = admin_post_parse_datetime($rawPub);
            }

            $excerptEn = trim($_POST['excerpt_en'] ?? '');
            $excerptTh = trim($_POST['excerpt_th'] ?? '');
            $excerptCn = trim($_POST['excerpt_cn'] ?? '');
            $bodyEn = sanitize_post_html($_POST['body_en'] ?? '');
            $bodyTh = sanitize_post_html($_POST['body_th'] ?? '');
            $bodyCn = sanitize_post_html($_POST['body_cn'] ?? '');

            $metaTitle = trim($_POST['meta_title'] ?? '');
            $metaTitleEn = trim((string) ($_POST['meta_title_en'] ?? '')) ?: null;
            $metaTitleTh = trim((string) ($_POST['meta_title_th'] ?? '')) ?: null;
            $metaTitleCn = trim((string) ($_POST['meta_title_cn'] ?? '')) ?: null;
            $metaDescription = trim($_POST['meta_description'] ?? '');
            $metaDescriptionEn = trim((string) ($_POST['meta_description_en'] ?? '')) ?: null;
            $metaDescriptionTh = trim((string) ($_POST['meta_description_th'] ?? '')) ?: null;
            $metaDescriptionCn = trim((string) ($_POST['meta_description_cn'] ?? '')) ?: null;
            $ogImage = trim($_POST['og_image'] ?? '');
            $canonicalUrl = trim($_POST['canonical_url'] ?? '');
            $robots = trim($_POST['robots'] ?? '');
            if ($robots === '') {
                $robots = 'index, follow';
            }

            if ($id > 0 && $prevFeatured !== '' && $prevFeatured !== $featuredImage) {
                $oldPath = admin_post_featured_realpath($prevFeatured);
                if ($oldPath) {
                    @unlink($oldPath);
                }
            }

            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            $nearbyJson = null;
            if (store_locations_table_exists()) {
                // Prefer JSON from hidden field (filled on submit via JS) so selections survive even if
                // `nearby_store_slugs[]` is not parsed as an array on some hosts / input limits.
                $sync = trim((string) ($_POST['nearby_store_slugs_sync'] ?? ''));
                if ($sync !== '') {
                    $decoded = json_decode($sync, true);
                    $nearbyRaw = is_array($decoded) ? $decoded : [];
                } else {
                    $fallback = $_POST['nearby_store_slugs'] ?? [];
                    $nearbyRaw = is_array($fallback) ? $fallback : [];
                }
                $picked = [];
                foreach ($nearbyRaw as $s) {
                    $s = trim((string) $s);
                    if ($s !== '') {
                        $picked[] = $s;
                    }
                }
                $picked = array_unique($picked);
                $allActive = getActiveStoreLocations();
                $allowed = [];
                foreach ($allActive as $r) {
                    $slugOk = trim((string) ($r['slug'] ?? ''));
                    if ($slugOk !== '') {
                        $allowed[$slugOk] = true;
                    }
                }
                $valid = [];
                foreach ($picked as $s) {
                    if (isset($allowed[$s])) {
                        $valid[] = $s;
                    }
                }
                $valid = post_sort_nearby_store_slugs_by_location_order($valid, $allActive);
                $nearbyJson = $valid === [] ? null : json_encode(array_values($valid), JSON_UNESCAPED_UNICODE);
            }

            $cols = [
                $type, $slug, $status, $publishedAt,
                $titleEn, $titleTh, $titleCn,
                $excerptEn, $excerptTh, $excerptCn,
                $bodyEn, $bodyTh, $bodyCn,
                $metaTitle, $metaTitleEn, $metaTitleTh, $metaTitleCn,
                $metaDescription, $metaDescriptionEn, $metaDescriptionTh, $metaDescriptionCn,
                $ogImage, $canonicalUrl, $robots,
                $featuredImage, $nearbyJson, $sortOrder,
            ];

            try {
                if ($id > 0) {
                    $cols[] = $id;
                    $sql = 'UPDATE posts SET type=?, slug=?, status=?, published_at=?, '
                        . 'title_en=?, title_th=?, title_cn=?, excerpt_en=?, excerpt_th=?, excerpt_cn=?, '
                        . 'body_en=?, body_th=?, body_cn=?, '
                        . 'meta_title=?, meta_title_en=?, meta_title_th=?, meta_title_cn=?, '
                        . 'meta_description=?, meta_description_en=?, meta_description_th=?, meta_description_cn=?, '
                        . 'og_image=?, canonical_url=?, robots=?, '
                        . 'featured_image=?, nearby_store_slugs=?, sort_order=? WHERE id=?';
                    $pdo->prepare($sql)->execute($cols);
                    $message = 'Post updated.';
                } else {
                    $sql = 'INSERT INTO posts (type, slug, status, published_at, '
                        . 'title_en, title_th, title_cn, excerpt_en, excerpt_th, excerpt_cn, '
                        . 'body_en, body_th, body_cn, '
                        . 'meta_title, meta_title_en, meta_title_th, meta_title_cn, '
                        . 'meta_description, meta_description_en, meta_description_th, meta_description_cn, '
                        . 'og_image, canonical_url, robots, '
                        . 'featured_image, nearby_store_slugs, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                    $pdo->prepare($sql)->execute($cols);
                    $message = 'Post created.';
                }
            } catch (Throwable $e) {
                $em = strtolower($e->getMessage());
                if (str_contains($em, 'nearby_store_slugs') || str_contains($em, 'unknown column')) {
                    $message = 'Save failed: the database is missing column posts.nearby_store_slugs. Run the SQL file database_posts_nearby_stores.sql in phpMyAdmin, then save again.';
                    $msgType = 'error';
                } elseif (str_contains($em, 'meta_title_') || str_contains($em, 'meta_description_')) {
                    $message = 'Save failed: the database is missing multilingual meta columns. Run the SQL file database_multilang_content.sql in phpMyAdmin, then save again.';
                    $msgType = 'error';
                } else {
                    throw $e;
                }
            }
            }
        }
    }
}

$postsList = [];
if ($tableOk) {
    $sql = 'SELECT * FROM posts';
    $params = [];
    if ($typeFilter !== '') {
        $sql .= ' WHERE type = ?';
        $params[] = $typeFilter;
    }
    $sql .= ' ORDER BY COALESCE(published_at, created_at) DESC, id DESC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $postsList = $st->fetchAll(PDO::FETCH_ASSOC);
}

$editPost = null;
if ($tableOk && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editPost = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$isAdd = isset($_GET['action']) && $_GET['action'] === 'add';
$defaultType = 'news';
if ($isAdd) {
    $gt = trim($_GET['type'] ?? '');
    if (in_array($gt, ['news', 'pr', 'seo'], true)) {
        $defaultType = $gt;
    }
}
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($message, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= $msgType === 'error' ? "'error'" : "'success'" ?>));</script>
<?php endif; ?>

<?php if (!$tableOk): ?>
<div class="max-w-3xl bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-6 text-sm">
    <p class="font-bold mb-2">Posts table not found</p>
    <p>Run <code class="bg-amber-100 px-1 rounded">database_posts.sql</code> on your database (phpMyAdmin → SQL), then refresh this page.</p>
</div>
<?php require_once __DIR__ . '/includes/footer.php';
exit;
endif; ?>

<?php if ($editPost || $isAdd): ?>
<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="posts.php<?= $typeFilter !== '' ? '?type=' . urlencode($typeFilter) : '' ?>" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $editPost ? 'Edit post' : 'New post' ?></h2>
    </div>

    <form id="post-edit-form" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-6">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save">
        <?php if ($editPost): ?><input type="hidden" name="post_id" value="<?= (int) $editPost['id'] ?>"><?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                <select name="type" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    <?php $selType = $editPost['type'] ?? $defaultType; ?>
                    <option value="news" <?= ($selType === 'news') ? 'selected' : '' ?>>news</option>
                    <option value="pr" <?= ($selType === 'pr') ? 'selected' : '' ?>>pr</option>
                    <option value="seo" <?= ($selType === 'seo') ? 'selected' : '' ?>>seo</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    <option value="draft" <?= (($editPost['status'] ?? 'draft') === 'draft') ? 'selected' : '' ?>>draft</option>
                    <option value="published" <?= (($editPost['status'] ?? '') === 'published') ? 'selected' : '' ?>>published</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sort order</label>
                <input type="number" name="sort_order" value="<?= (int) ($editPost['sort_order'] ?? 0) ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">URL slug</label>
            <input type="text" name="slug" value="<?= htmlspecialchars($editPost['slug'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono" placeholder="auto from title if empty">
            <p class="text-xs text-gray-400 mt-1">Latin letters, numbers, hyphens. Leave empty to generate from title.</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Published at</label>
            <input type="datetime-local" name="published_at"
                value="<?= !empty($editPost['published_at']) ? date('Y-m-d\TH:i', strtotime($editPost['published_at'])) : '' ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm max-w-md">
            <p class="text-xs text-gray-400 mt-1">If status is published and empty, current time is used on save.</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Featured image</label>
            <p class="text-xs text-gray-500 mb-1">อัปโหลดจากเครื่อง หรือวาง URL ด้านล่าง (เหมือนแบนเนอร์)</p>
            <p class="text-xs text-gray-400 mb-2">ขนาดที่แนะนำ: <strong class="text-gray-600">1200 × 630 px</strong> (อัตราส่วน ~1.91:1 เหมาะกับการ์ดบทความและ OG โซเชียล)</p>
            <?php $featCur = trim($editPost['featured_image'] ?? ''); ?>
            <?php if ($featCur !== ''): ?>
            <div class="mb-3 flex items-start gap-4">
                <img src="<?= htmlspecialchars(storefront_asset_src($featCur), ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-28 w-auto max-w-full rounded-lg border border-gray-200 object-cover bg-gray-50">
            </div>
            <?php endif; ?>
            <input type="file" name="featured_image_file" accept="image/jpeg,image/png,image/webp,image/gif"
                class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
            <label class="block text-sm font-medium text-gray-600 mt-3 mb-1">หรือ URL รูป (ถ้าไม่อัปโหลด)</label>
            <div class="flex gap-2">
                <input type="text" name="featured_image" id="post_featured_image_input" value="<?= htmlspecialchars($featCur, ENT_QUOTES, 'UTF-8') ?>"
                    class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="assets/uploads/posts/... หรือ https://...">
                <button type="button" onclick="AdminMediaPicker.open({ folder: 'posts', onSelect: function(item){ document.getElementById('post_featured_image_input').value = item.web; } })" class="whitespace-nowrap bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-3 py-2 rounded-lg"><i class="fas fa-photo-film mr-1"></i> <?= at('browse_library') ?></button>
            </div>
        </div>

        <?php
        $adminNearbySelected = [];
        if (!empty($editPost['nearby_store_slugs'])) {
            $adminNearbySelected = post_nearby_store_slugs_from_json($editPost['nearby_store_slugs']);
        }
        $adminNearbyFlip = array_flip($adminNearbySelected);
        $adminStoreList = store_locations_table_exists() ? getActiveStoreLocations() : [];
        ?>
        <?php if (store_locations_table_exists()): ?>
        <div class="border-t border-gray-100 pt-6">
            <input type="hidden" name="nearby_store_slugs_sync" id="nearby_store_slugs_sync" value="">
            <h3 class="font-bold text-gray-800 text-sm mb-1"><?= e(t('post_nearby_stores')) ?></h3>
            <p class="text-xs text-gray-500 mb-3"><?= e(t('post_nearby_stores_admin_hint')) ?></p>
            <?php if (empty($adminStoreList)): ?>
            <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">No active branches yet. Add stores under <strong>Store locations</strong> in the admin menu.</p>
            <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto border border-gray-100 rounded-xl p-3 bg-gray-50/80">
                <?php foreach ($adminStoreList as $stRow):
                    $sl = trim((string) ($stRow['slug'] ?? ''));
                    if ($sl === '') {
                        continue;
                    }
                    $stName = trim((string) ($stRow['name_en'] ?? '')) ?: $sl;
                    $chk = isset($adminNearbyFlip[$sl]);
                ?>
                <label class="flex items-start gap-2 text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="nearby_store_slugs[]" value="<?= htmlspecialchars($sl, ENT_QUOTES, 'UTF-8') ?>" class="mt-1 rounded border-gray-300 text-brand-600 focus:ring-brand-500" <?= $chk ? 'checked' : '' ?>>
                    <span><span class="font-medium"><?= htmlspecialchars($stName, ENT_QUOTES, 'UTF-8') ?></span><span class="block text-xs text-gray-400 font-mono"><?= htmlspecialchars($sl, ENT_QUOTES, 'UTF-8') ?></span></span>
                </label>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="border-t border-gray-100 pt-6 space-y-4">
            <h3 class="font-bold text-gray-800 text-sm">Content (EN / TH / CN)</h3>
            <?php foreach (['en' => 'English', 'th' => 'Thai', 'cn' => 'Chinese'] as $lc => $label): ?>
            <div class="space-y-2 p-4 bg-gray-50 rounded-xl">
                <p class="text-xs font-bold text-gray-500 uppercase"><?= htmlspecialchars($label) ?></p>
                <input type="text" name="title_<?= $lc ?>" placeholder="Title"
                    value="<?= htmlspecialchars($editPost['title_' . $lc] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                <textarea name="excerpt_<?= $lc ?>" rows="2" placeholder="Excerpt" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars($editPost['excerpt_' . $lc] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <label class="block text-xs font-medium text-gray-600 mt-2 mb-1">Body — แก้แบบ Visual หรือกด &quot;Source code&quot; แก้ HTML</label>
                <textarea id="body_<?= $lc ?>" name="body_<?= $lc ?>" rows="12" class="post-body-editor w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" data-lang="<?= htmlspecialchars($lc, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($editPost['body_' . $lc] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="border-t border-gray-100 pt-6 space-y-4">
            <h3 class="font-bold text-gray-800 text-sm">SEO</h3>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><?= at('meta_title_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                <input type="text" name="meta_title" value="<?= htmlspecialchars($editPost['meta_title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_title_label') ?> (<?= at('lang_th') ?>)</label>
                        <input type="text" name="meta_title_th" value="<?= htmlspecialchars((string) ($editPost['meta_title_th'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_title_label') ?> (<?= at('lang_en') ?>)</label>
                        <input type="text" name="meta_title_en" value="<?= htmlspecialchars((string) ($editPost['meta_title_en'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_title_label') ?> (<?= at('lang_cn') ?>)</label>
                        <input type="text" name="meta_title_cn" value="<?= htmlspecialchars((string) ($editPost['meta_title_cn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><?= at('meta_description_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                <textarea name="meta_description" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars($editPost['meta_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_description_label') ?> (<?= at('lang_th') ?>)</label>
                        <textarea name="meta_description_th" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editPost['meta_description_th'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_description_label') ?> (<?= at('lang_en') ?>)</label>
                        <textarea name="meta_description_en" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editPost['meta_description_en'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-0.5"><?= at('meta_description_label') ?> (<?= at('lang_cn') ?>)</label>
                        <textarea name="meta_description_cn" rows="2" class="w-full border border-gray-200 rounded px-2 py-1 text-xs"><?= htmlspecialchars((string) ($editPost['meta_description_cn'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">OG image URL</label>
                <input type="text" name="og_image" value="<?= htmlspecialchars($editPost['og_image'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Canonical URL</label>
                <input type="text" name="canonical_url" value="<?= htmlspecialchars($editPost['canonical_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Robots</label>
                <input type="text" name="robots" value="<?= htmlspecialchars($editPost['robots'] ?? 'index, follow', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm max-w-md">
            </div>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
                <i class="fas fa-save"></i> <?= at('save') ?>
            </button>
            <a href="posts.php<?= $typeFilter !== '' ? '?type=' . urlencode($typeFilter) : '' ?>" class="px-6 py-2.5 rounded-xl border border-gray-200 text-sm text-gray-600 hover:bg-gray-50"><?= at('cancel') ?></a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.4/tinymce.min.js" referrerpolicy="origin"></script>
<script>
window.POST_EDITOR_CSRF = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
(function () {
    function postImageUploadHandler(blobInfo, progress) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'post_image_upload.php');
            xhr.onload = function () {
                if (xhr.status === 403 || xhr.status === 405) {
                    reject('Upload denied (' + xhr.status + '). Try refreshing the page.');
                    return;
                }
                var json;
                try {
                    json = JSON.parse(xhr.responseText);
                } catch (e) {
                    reject('Invalid server response.');
                    return;
                }
                if (json && json.error) {
                    reject(json.error);
                    return;
                }
                if (json && typeof json.location === 'string' && json.location !== '') {
                    resolve(json.location);
                    return;
                }
                reject('Upload failed.');
            };
            xhr.onerror = function () {
                reject('Network error during upload.');
            };
            var formData = new FormData();
            formData.append('file', blobInfo.blob(), blobInfo.filename());
            formData.append('csrf_token', window.POST_EDITOR_CSRF || '');
            xhr.send(formData);
        });
    }
    function baseInit() {
        if (typeof tinymce === 'undefined') return;
        tinymce.init({
            selector: 'textarea.post-body-editor',
            height: 420,
            menubar: false,
            branding: false,
            promotion: false,
            plugins: 'code link lists autoresize image fullscreen wordcount textcolor',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image medialibrary | removeformat | code fullscreen',
            block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Preformatted=pre',
            relative_urls: false,
            remove_script_host: false,
            convert_urls: true,
            images_upload_handler: postImageUploadHandler,
            file_picker_types: 'image',
            file_picker_callback: function (callback) {
                if (typeof AdminMediaPicker === 'undefined') { return; }
                AdminMediaPicker.open({
                    folder: 'posts_editor',
                    onSelect: function (item) { callback(item.url || item.web, { alt: item.name }); }
                });
            },
            autoresize_bottom_margin: 24,
            min_height: 320,
            content_style: 'body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; font-size: 15px; line-height: 1.6; } img { max-width: 100%; height: auto; }',
            setup: function (editor) {
                editor.on('change input', function () { editor.save(); });
                editor.ui.registry.addButton('medialibrary', {
                    icon: 'gallery',
                    tooltip: 'Media library',
                    onAction: function () {
                        if (typeof AdminMediaPicker === 'undefined') { return; }
                        AdminMediaPicker.open({
                            folder: 'posts_editor',
                            onSelect: function (item) {
                                if (item.is_image) {
                                    editor.insertContent('<img src="' + item.web + '" alt="' + (item.name || '') + '" />');
                                } else {
                                    editor.insertContent('<a href="' + item.web + '" target="_blank" rel="noopener">' + (item.name || item.web) + '</a>');
                                }
                            }
                        });
                    }
                });
            }
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', baseInit);
    } else {
        baseInit();
    }
    var form = document.getElementById('post-edit-form');
    if (form) {
        form.addEventListener('submit', function () {
            if (typeof tinymce !== 'undefined') tinymce.triggerSave();
            var sync = document.getElementById('nearby_store_slugs_sync');
            if (sync) {
                var arr = [];
                form.querySelectorAll('input[name="nearby_store_slugs[]"]:checked').forEach(function (cb) {
                    arr.push(cb.value);
                });
                sync.value = JSON.stringify(arr);
            }
        });
    }
})();
</script>

<?php else: ?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <h2 class="font-bold text-gray-800 text-lg">All posts</h2>
    <div class="flex flex-wrap items-center gap-2">
        <?php
        $typeLinks = ['' => at('all'), 'news' => 'news', 'pr' => 'pr', 'seo' => 'seo'];
        foreach ($typeLinks as $tk => $lab):
            $active = $typeFilter === $tk;
            $href = $tk === '' ? 'posts.php' : 'posts.php?type=' . urlencode($tk);
        ?>
        <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-1.5 rounded-lg text-xs font-semibold <?= $active ? 'bg-brand-600 text-white' : 'bg-white border border-gray-200 text-gray-600' ?>"><?= htmlspecialchars($lab) ?></a>
        <?php endforeach; ?>
        <a href="posts.php?action=add<?= $typeFilter !== '' ? '&type=' . urlencode($typeFilter) : '' ?>" class="ml-auto inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-xl text-sm font-medium shadow">
            <i class="fas fa-plus"></i> <?= at('add') ?>
        </a>
    </div>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3 font-semibold">Type</th>
                    <th class="px-4 py-3 font-semibold">Title</th>
                    <th class="px-4 py-3 font-semibold">Slug</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Date</th>
                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($postsList)): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No posts yet.</td></tr>
                <?php else: ?>
                <?php foreach ($postsList as $row):
                    $pt = trim($row['title_en'] ?? '') ?: (trim($row['title_th'] ?? '') ?: trim($row['title_cn'] ?? ''));
                    if ($pt === '') {
                        $pt = '(no title)';
                    }
                    $pub = $row['published_at'] ?? '';
                    $dateShow = $pub ? date('Y-m-d H:i', strtotime($pub)) : '—';
                    $viewUrl = rtrim(siteUrl(), '/') . '/post.php?slug=' . rawurlencode($row['slug']);
                    ?>
                <tr class="hover:bg-gray-50/80">
                    <td class="px-4 py-3"><span class="text-xs font-bold text-brand-600"><?= htmlspecialchars($row['type']) ?></span></td>
                    <td class="px-4 py-3 font-medium text-gray-800 max-w-[200px] truncate"><?= htmlspecialchars($pt) ?></td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($row['slug']) ?></td>
                    <td class="px-4 py-3">
                        <span class="text-xs px-2 py-0.5 rounded-full <?= $row['status'] === 'published' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' ?>"><?= htmlspecialchars($row['status']) ?></span>
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs whitespace-nowrap"><?= htmlspecialchars($dateShow) ?></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="<?= htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-gray-400 hover:text-brand-600 mr-2" title="View"><i class="fas fa-external-link-alt"></i></a>
                        <a href="posts.php?edit=<?= (int) $row['id'] ?><?= $typeFilter !== '' ? '&type=' . urlencode($typeFilter) : '' ?>" class="text-brand-600 hover:underline mr-2"><?= at('edit') ?></a>
                        <form method="POST" class="inline" onsubmit="return confirm('Switch between draft and published?');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="toggle_status">
                            <input type="hidden" name="post_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" class="text-amber-600 hover:underline mr-2 text-xs"><?= ($row['status'] === 'published') ? 'Unpublish' : 'Publish' ?></button>
                        </form>
                        <form method="POST" class="inline" onsubmit="return confirmDelete('Delete this post?');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="post_id" value="<?= (int) $row['id'] ?>">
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
