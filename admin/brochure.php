<?php
$pageTitle = 'E-Brochure';
require_once __DIR__ . '/includes/header.php';

$uploadDir = __DIR__ . '/../assets/uploads/brochure/';
$uploadWebRel = 'assets/uploads/brochure/';
$th = $adLang === 'th';

if (!brochure_pages_table_exists()) {
    ?>
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-6 max-w-2xl">
        <h2 class="font-bold text-amber-900 mb-2"><i class="fas fa-database mr-2"></i><?= $th ? 'ต้องรัน SQL ก่อน' : 'Database migration required' ?></h2>
        <p class="text-sm text-amber-800 mb-3"><?= $th ? 'รันไฟล์' : 'Run' ?> <code class="bg-white px-1 rounded">database_brochure.sql</code> <?= $th ? 'ใน phpMyAdmin หรือ MySQL ก่อนใช้งาน' : 'in phpMyAdmin or MySQL first.' ?></p>
        <pre class="text-xs bg-white border border-amber-100 rounded-lg p-3 overflow-x-auto">mysql -u root bahtshop_ecom &lt; database_brochure.sql</pre>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

function admin_brochure_upload_realpath(?string $stored): ?string {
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
    if (!str_starts_with($u, 'assets/uploads/brochure/')) {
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
    $dir = realpath($root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'brochure');
    if ($dir === false || !str_starts_with($real, $dir . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return $real;
}

$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = $th ? 'การตรวจสอบความปลอดภัยล้มเหลว' : 'Security check failed.';
        $msgType = 'error';
    } else {
        $postAction = $_POST['form_action'] ?? '';

        if ($postAction === 'save_settings') {
            $ctaImage = trim((string) setting('brochure_home_cta_image', ''));

            if (isset($_POST['clear_cta_banner'])) {
                $oldFile = admin_brochure_upload_realpath($ctaImage);
                if ($oldFile) {
                    @unlink($oldFile);
                }
                $ctaImage = '';
            } elseif (isset($_FILES['cta_banner_file']) && $_FILES['cta_banner_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['cta_banner_file'];
                $allowed = ['image/jpeg', 'image/png', 'image/webp'];
                $maxSize = 5 * 1024 * 1024;

                if (!in_array($file['type'], $allowed, true)) {
                    $message = $th ? 'Banner ไม่รองรับ (JPG, PNG, WEBP)' : 'Invalid banner type (JPG, PNG, WEBP).';
                    $msgType = 'error';
                } elseif ($file['size'] > $maxSize) {
                    $message = $th ? 'Banner ใหญ่เกิน 5MB' : 'Banner too large (max 5MB).';
                    $msgType = 'error';
                } else {
                    $baseName = 'banner_' . time() . '_' . bin2hex(random_bytes(4));
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $optimized = ImageOptimizer::saveUpload(
                        $file,
                        $uploadDir,
                        $baseName,
                        ImageOptimizer::PROFILE_BROCHURE_CTA,
                        $uploadWebRel
                    );
                    if ($optimized !== null) {
                        $oldFile = admin_brochure_upload_realpath($ctaImage);
                        if ($oldFile) {
                            @unlink($oldFile);
                        }
                        $ctaImage = $optimized;
                    } else {
                        $message = $th ? 'อัปโหลด Banner ไม่สำเร็จ' : 'Banner upload failed.';
                        $msgType = 'error';
                    }
                }
            }

            if ($msgType !== 'error') {
                $keys = [
                    'brochure_enabled' => isset($_POST['brochure_enabled']) ? '1' : '0',
                    'brochure_home_cta_enabled' => isset($_POST['brochure_home_cta_enabled']) ? '1' : '0',
                    'brochure_home_cta_image' => $ctaImage,
                ];
                $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
                foreach ($keys as $k => $v) {
                    $stmt->execute([$k, $v]);
                }
                $message = $th ? 'บันทึกการตั้งค่าแล้ว' : 'Settings saved.';
            }
        }

        if ($postAction === 'save_page') {
            $imageUrl = trim($_POST['image_url'] ?? '');
            $oldImage = trim($_POST['old_image'] ?? '');

            if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['image_file'];
                $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml'];
                $maxSize = 8 * 1024 * 1024;

                if (!in_array($file['type'], $allowed, true)) {
                    $message = $th ? 'ไฟล์ไม่รองรับ (JPG, PNG, WEBP, GIF, SVG)' : 'Invalid file type.';
                    $msgType = 'error';
                } elseif ($file['size'] > $maxSize) {
                    $message = $th ? 'ไฟล์ใหญ่เกิน 8MB' : 'File too large (max 8MB).';
                    $msgType = 'error';
                } else {
                    $baseName = 'brochure_' . time() . '_' . bin2hex(random_bytes(4));
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $optimized = ImageOptimizer::saveUpload(
                        $file,
                        $uploadDir,
                        $baseName,
                        ImageOptimizer::PROFILE_BROCHURE,
                        $uploadWebRel
                    );
                    if ($optimized !== null) {
                        $imageUrl = $optimized;
                    } else {
                        $message = $th ? 'อัปโหลดไม่สำเร็จ' : 'Upload failed.';
                        $msgType = 'error';
                    }
                }
            }

            if ($msgType !== 'error') {
                if ($imageUrl === '') {
                    $message = $th ? 'กรุณาอัปโหลดรูปหรือใส่ URL' : 'Please upload an image or enter a URL.';
                    $msgType = 'error';
                } else {
                    $data = [
                        'title' => trim($_POST['title'] ?? ''),
                        'image_url' => $imageUrl,
                        'alt_text' => trim($_POST['alt_text'] ?? ''),
                        'is_active' => isset($_POST['is_active']) ? 1 : 0,
                    ];
                    $id = (int) ($_POST['page_id'] ?? 0);

                    if ($id > 0) {
                        if ($oldImage !== '' && $oldImage !== $imageUrl) {
                            $oldFile = admin_brochure_upload_realpath($oldImage);
                            if ($oldFile) {
                                @unlink($oldFile);
                            }
                        }
                        $stmt = $pdo->prepare('UPDATE brochure_pages SET title=?, image_url=?, alt_text=?, is_active=? WHERE id=?');
                        $stmt->execute([$data['title'], $data['image_url'], $data['alt_text'], $data['is_active'], $id]);
                        $message = $th ? 'อัปเดตหน้าแล้ว' : 'Page updated.';
                    } else {
                        $maxSort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM brochure_pages')->fetchColumn();
                        $stmt = $pdo->prepare('INSERT INTO brochure_pages (title, image_url, alt_text, sort_order, is_active) VALUES (?,?,?,?,?)');
                        $stmt->execute([$data['title'], $data['image_url'], $data['alt_text'], $maxSort + 1, $data['is_active']]);
                        $message = $th ? 'เพิ่มหน้าแล้ว' : 'Page added.';
                    }
                }
            }
        }

        if ($postAction === 'delete') {
            $id = (int) ($_POST['page_id'] ?? 0);
            $row = $pdo->prepare('SELECT image_url FROM brochure_pages WHERE id = ?');
            $row->execute([$id]);
            $img = $row->fetchColumn();
            if ($img) {
                $f = admin_brochure_upload_realpath($img);
                if ($f) {
                    @unlink($f);
                }
            }
            $pdo->prepare('DELETE FROM brochure_pages WHERE id = ?')->execute([$id]);
            $message = $th ? 'ลบหน้าแล้ว' : 'Page deleted.';
        }

        if ($postAction === 'toggle') {
            $pdo->prepare('UPDATE brochure_pages SET is_active = NOT is_active WHERE id = ?')->execute([(int) ($_POST['page_id'] ?? 0)]);
            $message = $th ? 'เปลี่ยนสถานะแล้ว' : 'Status toggled.';
        }

        if ($postAction === 'move') {
            $id = (int) ($_POST['page_id'] ?? 0);
            $dir = $_POST['direction'] ?? '';
            $cur = $pdo->prepare('SELECT id, sort_order FROM brochure_pages WHERE id = ?');
            $cur->execute([$id]);
            $current = $cur->fetch(PDO::FETCH_ASSOC);
            if ($current) {
                $op = $dir === 'up' ? '<' : '>';
                $order = $dir === 'up' ? 'DESC' : 'ASC';
                $neighbor = $pdo->prepare("SELECT id, sort_order FROM brochure_pages WHERE sort_order {$op} ? ORDER BY sort_order {$order} LIMIT 1");
                $neighbor->execute([(int) $current['sort_order']]);
                $swap = $neighbor->fetch(PDO::FETCH_ASSOC);
                if ($swap) {
                    $pdo->prepare('UPDATE brochure_pages SET sort_order = ? WHERE id = ?')->execute([(int) $swap['sort_order'], (int) $current['id']]);
                    $pdo->prepare('UPDATE brochure_pages SET sort_order = ? WHERE id = ?')->execute([(int) $current['sort_order'], (int) $swap['id']]);
                }
            }
            $message = $th ? 'จัดลำดับแล้ว' : 'Order updated.';
        }
    }
}

$brochurePages = $pdo->query('SELECT * FROM brochure_pages ORDER BY sort_order ASC, id ASC')->fetchAll();
$editPage = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM brochure_pages WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editPage = $st->fetch(PDO::FETCH_ASSOC);
}
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_GET['edit']) ? 'edit' : 'list');
$previewUrl = rtrim(baseUrl(), '/') . '/brochure.php';
$ctaBannerImage = trim((string) setting('brochure_home_cta_image', ''));
$ctaBannerPreview = $ctaBannerImage !== '' ? storefront_asset_src($ctaBannerImage) : '';
$ctaBannerFallbackPreview = '';
if ($ctaBannerImage === '') {
    $firstPage = getBrochurePages(true);
    if (!empty($firstPage[0]['src'])) {
        $ctaBannerFallbackPreview = storefront_asset_src($firstPage[0]['src']);
    }
}
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($message, JSON_UNESCAPED_UNICODE) ?>));</script>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
        <p class="text-sm text-gray-500"><i class="fas fa-book-open mr-1"></i> <?= count($brochurePages) ?> <?= $th ? 'หน้า' : 'pages' ?></p>
        <a href="<?= htmlspecialchars($previewUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-xs text-brand-600 hover:underline"><i class="fas fa-external-link-alt mr-1"></i><?= $th ? 'ดูบนเว็บ' : 'Preview on site' ?></a>
    </div>
    <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow-lg shadow-red-200">
        <i class="fas fa-plus"></i> <?= $th ? 'เพิ่มหน้า' : 'Add Page' ?>
    </a>
</div>

<!-- Settings -->
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <h2 class="font-bold text-gray-800 mb-4"><i class="fas fa-sliders text-brand-600 mr-2"></i><?= $th ? 'การตั้งค่า' : 'Settings' ?></h2>
    <form method="POST" enctype="multipart/form-data" class="space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_settings">
        <div class="flex flex-wrap gap-6 text-sm">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="brochure_enabled" value="1" <?= setting('brochure_enabled', '1') === '1' ? 'checked' : '' ?> class="rounded text-brand-600">
                <?= $th ? 'เปิดใช้ E-Brochure' : 'Enable E-Brochure' ?>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="brochure_home_cta_enabled" value="1" <?= setting('brochure_home_cta_enabled', '1') === '1' ? 'checked' : '' ?> class="rounded text-brand-600">
                <?= $th ? 'แสดงปุ่มบนหน้าแรก' : 'Show button on homepage' ?>
            </label>
        </div>

        <div class="border-t border-gray-100 pt-4">
            <label class="block text-sm font-medium text-gray-700 mb-2"><i class="fas fa-panorama text-brand-600 mr-1"></i><?= $th ? 'รูป Banner หน้าแรก' : 'Homepage banner image' ?></label>
            <p class="text-[11px] text-gray-400 mb-3"><?= $th ? 'แนะนำ 1200×400 px (แนวนอน) · JPG, PNG, WEBP · สูงสุด 5MB · ถ้าไม่อัปโหลด จะใช้รูปหน้าปก brochure หน้าแรกอัตโนมัติ' : 'Recommended 1200×400 px (wide strip) · JPG, PNG, WEBP · max 5MB · If empty, the first brochure cover is used automatically' ?></p>

            <?php if ($ctaBannerPreview): ?>
            <div class="mb-3 rounded-xl overflow-hidden border border-gray-200 bg-gray-50">
                <img src="<?= htmlspecialchars($ctaBannerPreview, ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full max-h-40 object-cover">
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-red-600 cursor-pointer mb-3">
                <input type="checkbox" name="clear_cta_banner" value="1" class="rounded text-red-600">
                <?= $th ? 'ลบรูป Banner ที่อัปโหลด' : 'Remove uploaded banner' ?>
            </label>
            <?php elseif ($ctaBannerFallbackPreview): ?>
            <div class="mb-3 rounded-xl overflow-hidden border border-dashed border-gray-200 bg-gray-50">
                <img src="<?= htmlspecialchars($ctaBannerFallbackPreview, ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full max-h-40 object-cover opacity-90">
                <p class="text-[10px] text-gray-400 px-3 py-2 border-t border-gray-100"><?= $th ? 'ตอนนี้ใช้รูปหน้าปก brochure หน้า 1 (fallback)' : 'Currently using brochure page 1 cover (fallback)' ?></p>
            </div>
            <?php endif; ?>

            <div class="border-2 border-dashed border-gray-300 rounded-xl p-4 text-center cursor-pointer hover:border-brand-500 hover:bg-brand-50/30 transition" onclick="document.getElementById('cta_banner_file').click()">
                <input type="file" name="cta_banner_file" id="cta_banner_file" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="brochureBannerPreviewFile(this)">
                <div id="cta-banner-upload-placeholder">
                    <i class="fas fa-cloud-arrow-up text-2xl text-gray-300 mb-1"></i>
                    <p class="text-sm text-gray-600"><?= $th ? 'คลิกเพื่ออัปโหลด Banner' : 'Click to upload banner' ?></p>
                </div>
                <div id="cta-banner-upload-preview" class="hidden">
                    <img id="cta-banner-preview-img" src="" class="max-h-32 mx-auto rounded-lg shadow object-cover w-full" alt="">
                </div>
            </div>
        </div>

        <p class="text-[11px] text-gray-400"><?= $th ? 'ข้อความปุ่มบนหน้าแรกเปลี่ยนตามภาษาเว็บ (TH / EN / CN) อัตโนมัติ · แนะนำรูปหน้า brochure 1080×1920 px (9:16)' : 'Homepage button text follows site language (TH / EN / CN) · Recommended brochure page image: 1080×1920 px (9:16)' ?></p>
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="fas fa-save mr-1"></i><?= $th ? 'บันทึกการตั้งค่า' : 'Save settings' ?></button>
    </form>
</div>
<script>
function brochureBannerPreviewFile(input) {
    var file = input.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function (e) {
        document.getElementById('cta-banner-preview-img').src = e.target.result;
        document.getElementById('cta-banner-upload-placeholder').classList.add('hidden');
        document.getElementById('cta-banner-upload-preview').classList.remove('hidden');
    };
    reader.readAsDataURL(file);
}
</script>

<?php if (empty($brochurePages)): ?>
<div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
    <i class="fas fa-book-open text-4xl text-gray-300 mb-3 block"></i>
    <p class="text-gray-400 mb-3"><?= $th ? 'ยังไม่มีหน้า brochure' : 'No brochure pages yet' ?></p>
    <a href="?action=add" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="fas fa-plus mr-1"></i><?= $th ? 'เพิ่มหน้าแรก' : 'Add first page' ?></a>
</div>
<?php else: ?>
<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
    <?php foreach ($brochurePages as $i => $bp): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden <?= !$bp['is_active'] ? 'opacity-60' : '' ?>">
        <div class="aspect-[9/16] bg-gray-100 relative">
            <img src="<?= htmlspecialchars(storefront_asset_src($bp['image_url']), ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover">
            <span class="absolute top-2 left-2 bg-black/60 text-white text-[10px] font-bold px-2 py-0.5 rounded-full"><?= $th ? 'หน้า' : 'Page' ?> <?= $i + 1 ?></span>
            <?php if (!$bp['is_active']): ?><span class="absolute top-2 right-2 bg-gray-600 text-white text-[9px] px-1.5 py-0.5 rounded-full"><?= at('inactive') ?></span><?php endif; ?>
        </div>
        <div class="p-3">
            <p class="font-bold text-sm text-gray-800 truncate"><?= htmlspecialchars($bp['title'] ?: ($th ? 'ไม่มีชื่อ' : 'Untitled')) ?></p>
            <p class="text-[10px] text-gray-400 truncate mt-0.5"><?= htmlspecialchars($bp['image_url']) ?></p>
            <div class="flex items-center justify-between gap-1 pt-2 mt-2 border-t border-gray-100">
                <div class="flex gap-0.5">
                    <form method="POST" class="inline"><?php csrf_field(); ?><input type="hidden" name="form_action" value="move"><input type="hidden" name="page_id" value="<?= (int) $bp['id'] ?>"><input type="hidden" name="direction" value="up">
                        <button type="submit" class="p-1.5 <?= $i === 0 ? 'text-gray-200' : 'text-gray-400 hover:text-gray-700' ?>" <?= $i === 0 ? 'disabled' : '' ?>><i class="fas fa-arrow-up"></i></button>
                    </form>
                    <form method="POST" class="inline"><?php csrf_field(); ?><input type="hidden" name="form_action" value="move"><input type="hidden" name="page_id" value="<?= (int) $bp['id'] ?>"><input type="hidden" name="direction" value="down">
                        <button type="submit" class="p-1.5 <?= $i === count($brochurePages) - 1 ? 'text-gray-200' : 'text-gray-400 hover:text-gray-700' ?>" <?= $i === count($brochurePages) - 1 ? 'disabled' : '' ?>><i class="fas fa-arrow-down"></i></button>
                    </form>
                </div>
                <div class="flex gap-0.5">
                    <form method="POST" class="inline"><?php csrf_field(); ?><input type="hidden" name="form_action" value="toggle"><input type="hidden" name="page_id" value="<?= (int) $bp['id'] ?>">
                        <button type="submit" class="p-1.5 <?= $bp['is_active'] ? 'text-green-500' : 'text-gray-400' ?>"><i class="fas fa-toggle-<?= $bp['is_active'] ? 'on' : 'off' ?>"></i></button>
                    </form>
                    <a href="?edit=<?= (int) $bp['id'] ?>" class="p-1.5 text-gray-400 hover:text-blue-600"><i class="fas fa-pen-to-square"></i></a>
                    <form method="POST" class="inline" onsubmit="return confirmDelete()"><?php csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="page_id" value="<?= (int) $bp['id'] ?>">
                        <button type="submit" class="p-1.5 text-gray-400 hover:text-red-500"><i class="fas fa-trash-alt"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php else: ?>
<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="brochure.php" class="text-gray-400 hover:text-brand-600"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $editPage ? ($th ? 'แก้ไขหน้า' : 'Edit page') : ($th ? 'เพิ่มหน้าใหม่' : 'Add new page') ?></h2>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_page">
        <?php if ($editPage): ?>
        <input type="hidden" name="page_id" value="<?= (int) $editPage['id'] ?>">
        <input type="hidden" name="old_image" value="<?= htmlspecialchars($editPage['image_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><?= $th ? 'ชื่อหน้า (ใช้ใน Admin)' : 'Page title (admin label)' ?></label>
            <input type="text" name="title" value="<?= htmlspecialchars($editPage['title'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm" placeholder="<?= $th ? 'เช่น หน้าปก, โปรโมชั่น' : 'e.g. Cover, Promotions' ?>">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Alt text</label>
            <input type="text" name="alt_text" value="<?= htmlspecialchars($editPage['alt_text'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm" placeholder="<?= $th ? 'คำอธิบายรูปสำหรับ SEO' : 'Image description for SEO' ?>">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2"><i class="fas fa-image text-brand-600 mr-1"></i><?= $th ? 'รูปหน้า (9:16)' : 'Page image (9:16)' ?></label>
            <div class="border-2 border-dashed border-gray-300 rounded-xl p-5 text-center cursor-pointer hover:border-brand-500 hover:bg-brand-50/30 transition" onclick="document.getElementById('image_file').click()">
                <input type="file" name="image_file" id="image_file" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml" class="hidden" onchange="brochurePreviewFile(this)">
                <div id="upload-placeholder" class="<?= ($editPage['image_url'] ?? '') ? 'hidden' : '' ?>">
                    <i class="fas fa-cloud-arrow-up text-3xl text-gray-300 mb-2"></i>
                    <p class="text-sm text-gray-600"><?= $th ? 'คลิกเพื่ออัปโหลด' : 'Click to upload' ?></p>
                    <p class="text-[11px] text-gray-400 mt-1">1080×1920 · JPG, PNG, WEBP · max 8MB</p>
                </div>
                <div id="upload-preview" class="<?= ($editPage['image_url'] ?? '') ? '' : 'hidden' ?>">
                    <img id="preview-img" src="<?= htmlspecialchars(storefront_asset_src($editPage['image_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="max-h-64 mx-auto rounded-lg shadow object-contain" alt="">
                </div>
            </div>
            <div class="mt-3">
                <label class="block text-xs text-gray-500 mb-1"><?= $th ? 'หรือใส่ URL / path' : 'Or image URL / path' ?></label>
                <input type="text" name="image_url" id="image_url_input" value="<?= htmlspecialchars($editPage['image_url'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono" placeholder="assets/uploads/brochure/page-01.webp">
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= ($editPage['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded text-brand-600">
            <?= at('active') ?>
        </label>

        <div class="flex items-center gap-3 pt-4 border-t">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm"><i class="fas fa-save mr-1"></i><?= $editPage ? at('update') : at('create') ?></button>
            <a href="brochure.php" class="text-gray-500 text-sm"><?= at('cancel') ?></a>
        </div>
    </form>
</div>
<script>
function brochurePreviewFile(input) {
    var file = input.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function (e) {
        document.getElementById('preview-img').src = e.target.result;
        document.getElementById('upload-placeholder').classList.add('hidden');
        document.getElementById('upload-preview').classList.remove('hidden');
    };
    reader.readAsDataURL(file);
    document.getElementById('image_url_input').value = '';
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
