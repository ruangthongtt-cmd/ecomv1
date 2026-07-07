<?php
$pageTitle = 'Banner Management';
require_once __DIR__ . '/includes/header.php';

$uploadDir = __DIR__ . '/../assets/uploads/banners/';
$uploadWebRel = 'assets/uploads/banners/';

/** Filesystem path for an uploaded banner file we manage, or null if external / not our upload. */
function admin_banner_upload_realpath(?string $stored): ?string {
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
    if (!str_starts_with($u, 'assets/uploads/banners/')) {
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
    $bannersDir = realpath($root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'banners');
    if ($bannersDir === false || !str_starts_with($real, $bannersDir . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return $real;
}

$pdo->exec("UPDATE banners SET image_url = REPLACE(image_url, CONCAT('http://localhost/project2'), '') WHERE image_url LIKE 'http://localhost/project2%'");
$pdo->exec("UPDATE banners SET image_url = REPLACE(image_url, CONCAT('http://127.0.0.1/project2'), '') WHERE image_url LIKE 'http://127.0.0.1/project2%'");
$pdo->exec("UPDATE banners SET image_url = SUBSTRING(image_url, 11) WHERE image_url LIKE '/project2/%' AND image_url NOT LIKE 'http%'");
$pdo->exec("UPDATE banners SET image_url = SUBSTRING(image_url, 2) WHERE image_url LIKE '/assets/uploads/banners/%'");

$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
        $msgType = 'error';
    } else {
    $postAction = $_POST['form_action'] ?? '';

    if ($postAction === 'save') {
        $imageUrl = trim($_POST['image_url'] ?? '');

        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image_file'];
            $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $maxSize = 5 * 1024 * 1024;

            if (!in_array($file['type'], $allowed)) {
                $message = 'Invalid file type. Allowed: JPG, PNG, WEBP, GIF';
                $msgType = 'error';
            } elseif ($file['size'] > $maxSize) {
                $message = 'File too large. Max 5MB.';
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
                        ImageOptimizer::PROFILE_BANNER,
                        $uploadWebRel
                    );
                    if ($optimized !== null) {
                        $imageUrl = $optimized;
                    } else {
                        $message = 'Failed to upload file.';
                        $msgType = 'error';
                    }
                }
        }

        if ($msgType !== 'error') {
            $pos = trim((string) ($_POST['position'] ?? 'hero'));
            if (!in_array($pos, ['hero', 'promo', 'top', 'middle', 'bottom'], true)) {
                $pos = 'hero';
            }
            $data = [
                'title'       => trim($_POST['title']),
                'title_en'    => trim((string) ($_POST['title_en'] ?? '')) ?: null,
                'title_th'    => trim((string) ($_POST['title_th'] ?? '')) ?: null,
                'title_cn'    => trim((string) ($_POST['title_cn'] ?? '')) ?: null,
                'subtitle'    => trim($_POST['subtitle']),
                'subtitle_en' => trim((string) ($_POST['subtitle_en'] ?? '')) ?: null,
                'subtitle_th' => trim((string) ($_POST['subtitle_th'] ?? '')) ?: null,
                'subtitle_cn' => trim((string) ($_POST['subtitle_cn'] ?? '')) ?: null,
                'image_url'   => $imageUrl,
                'link_url'    => trim($_POST['link_url']),
                'button_text' => trim($_POST['button_text']),
                'button_text_en' => trim((string) ($_POST['button_text_en'] ?? '')) ?: null,
                'button_text_th' => trim((string) ($_POST['button_text_th'] ?? '')) ?: null,
                'button_text_cn' => trim((string) ($_POST['button_text_cn'] ?? '')) ?: null,
                'bg_color'    => trim($_POST['bg_color']),
                'text_color'  => trim($_POST['text_color']),
                'position'    => $pos,
                'sort_order'  => intval($_POST['sort_order']),
                'is_active'   => isset($_POST['is_active']) ? 1 : 0,
                'start_date'  => $_POST['start_date'] ?: null,
                'end_date'    => $_POST['end_date'] ?: null,
            ];
            $id = intval($_POST['banner_id'] ?? 0);
            if ($id > 0) {
                if ($imageUrl && isset($_POST['old_image']) && $_POST['old_image'] !== $imageUrl) {
                    $oldFile = admin_banner_upload_realpath($_POST['old_image']);
                    if ($oldFile) {
                        @unlink($oldFile);
                    }
                }
                $stmt = $pdo->prepare("UPDATE banners SET title=?, title_en=?, title_th=?, title_cn=?, subtitle=?, subtitle_en=?, subtitle_th=?, subtitle_cn=?, image_url=?, link_url=?, button_text=?, button_text_en=?, button_text_th=?, button_text_cn=?, bg_color=?, text_color=?, position=?, sort_order=?, is_active=?, start_date=?, end_date=? WHERE id=?");
                $stmt->execute([...array_values($data), $id]);
                $message = 'Banner updated successfully!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO banners (title, title_en, title_th, title_cn, subtitle, subtitle_en, subtitle_th, subtitle_cn, image_url, link_url, button_text, button_text_en, button_text_th, button_text_cn, bg_color, text_color, position, sort_order, is_active, start_date, end_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute(array_values($data));
                $message = 'Banner created successfully!';
            }
        }
    }

    if ($postAction === 'delete') {
        $delBanner = $pdo->prepare("SELECT image_url FROM banners WHERE id = ?");
        $delBanner->execute([intval($_POST['banner_id'])]);
        $delRow = $delBanner->fetch();
        if ($delRow) {
            $delFile = admin_banner_upload_realpath($delRow['image_url'] ?? '');
            if ($delFile) {
                @unlink($delFile);
            }
        }
        $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([intval($_POST['banner_id'])]);
        $message = 'Banner deleted.';
    }

    if ($postAction === 'toggle') {
        $pdo->prepare("UPDATE banners SET is_active = NOT is_active WHERE id = ?")->execute([intval($_POST['banner_id'])]);
        $message = 'Banner status toggled.';
    }
    }
}

$banners = $pdo->query("SELECT * FROM banners ORDER BY position, sort_order")->fetchAll();

$editBanner = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM banners WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $editBanner = $stmt->fetch();
}
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_GET['edit']) ? 'edit' : 'list');
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>', '<?= $msgType ?>'));</script>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Banner List -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div class="flex items-center gap-3">
        <span class="text-sm text-gray-500"><i class="fas fa-images mr-1"></i> <?= count($banners) ?> banners</span>
    </div>
    <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow-lg shadow-red-200">
        <i class="fas fa-plus"></i> Add Banner
    </a>
</div>

<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
    <?php foreach ($banners as $b): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden group hover:shadow-lg transition-all">
        <div class="relative h-40 overflow-hidden" style="background-color: <?= htmlspecialchars($b['bg_color']) ?>">
            <?php if ($b['image_url']): ?>
            <img src="<?= htmlspecialchars(storefront_asset_src($b['image_url'])) ?>" class="w-full h-full object-cover opacity-40" alt="">
            <?php endif; ?>
            <div class="absolute inset-0 flex flex-col justify-center px-5" style="color: <?= htmlspecialchars($b['text_color']) ?>">
                <div class="text-lg font-black leading-tight"><?= htmlspecialchars($b['title']) ?></div>
                <?php if ($b['subtitle']): ?>
                <div class="text-xs mt-1 opacity-80"><?= htmlspecialchars($b['subtitle']) ?></div>
                <?php endif; ?>
                <?php if ($b['button_text']): ?>
                <div class="mt-2"><span class="bg-white/20 px-3 py-1 rounded text-xs font-bold"><?= htmlspecialchars($b['button_text']) ?></span></div>
                <?php endif; ?>
            </div>
            <div class="absolute top-2 right-2 flex gap-1">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $b['is_active'] ? 'bg-green-500 text-white' : 'bg-gray-400 text-white' ?>">
                    <?= $b['is_active'] ? 'ACTIVE' : 'INACTIVE' ?>
                </span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-black/40 text-white uppercase"><?= $b['position'] ?></span>
            </div>
        </div>
        <div class="p-3 flex items-center justify-between border-t border-gray-100">
            <div>
                <div class="text-xs text-gray-400"><i class="fas fa-sort mr-1"></i>Order: <?= $b['sort_order'] ?></div>
                <?php if ($b['start_date'] || $b['end_date']): ?>
                <div class="text-[10px] text-gray-400 mt-0.5"><i class="fas fa-calendar mr-1"></i><?= $b['start_date'] ?? '∞' ?> → <?= $b['end_date'] ?? '∞' ?></div>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-1">
                <form method="POST" class="inline">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="form_action" value="toggle">
                    <input type="hidden" name="banner_id" value="<?= $b['id'] ?>">
                    <button type="submit" class="p-2 text-gray-400 hover:text-yellow-500 transition" title="Toggle"><i class="fas fa-toggle-<?= $b['is_active'] ? 'on text-green-500' : 'off' ?>"></i></button>
                </form>
                <a href="?edit=<?= $b['id'] ?>" class="p-2 text-gray-400 hover:text-blue-500 transition" title="Edit"><i class="fas fa-pen-to-square"></i></a>
                <form method="POST" class="inline" onsubmit="return confirmDelete('Delete this banner?')">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="banner_id" value="<?= $b['id'] ?>">
                    <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition" title="Delete"><i class="fas fa-trash-alt"></i></button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (empty($banners)): ?>
    <div class="col-span-full bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
        <i class="fas fa-images text-4xl text-gray-300 mb-3 block"></i>
        <p class="text-gray-400 mb-3">No banners yet</p>
        <a href="?action=add" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="fas fa-plus mr-1"></i> Create First Banner</a>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- Add/Edit Form -->
<div class="max-w-3xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="banners.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $editBanner ? 'Edit Banner' : 'Create New Banner' ?></h2>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save">
        <?php if ($editBanner): ?>
            <input type="hidden" name="banner_id" value="<?= $editBanner['id'] ?>">
            <input type="hidden" name="old_image" value="<?= htmlspecialchars($editBanner['image_url'] ?? '') ?>">
        <?php endif; ?>

        <div class="grid sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-heading text-gray-400 mr-1"></i> <?= at('title_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                <input type="text" name="title" required value="<?= htmlspecialchars($editBanner['title'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="e.g. MIX & MATCH 3 for ฿100">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('title_label') ?> (<?= at('lang_th') ?>)</label>
                        <input type="text" name="title_th" value="<?= htmlspecialchars((string) ($editBanner['title_th'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('title_label') ?> (<?= at('lang_en') ?>)</label>
                        <input type="text" name="title_en" value="<?= htmlspecialchars((string) ($editBanner['title_en'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('title_label') ?> (<?= at('lang_cn') ?>)</label>
                        <input type="text" name="title_cn" value="<?= htmlspecialchars((string) ($editBanner['title_cn'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-align-left text-gray-400 mr-1"></i> <?= at('subtitle_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                <input type="text" name="subtitle" value="<?= htmlspecialchars($editBanner['subtitle'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="Short description">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('subtitle_label') ?> (<?= at('lang_th') ?>)</label>
                        <input type="text" name="subtitle_th" value="<?= htmlspecialchars((string) ($editBanner['subtitle_th'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('subtitle_label') ?> (<?= at('lang_en') ?>)</label>
                        <input type="text" name="subtitle_en" value="<?= htmlspecialchars((string) ($editBanner['subtitle_en'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('subtitle_label') ?> (<?= at('lang_cn') ?>)</label>
                        <input type="text" name="subtitle_cn" value="<?= htmlspecialchars((string) ($editBanner['subtitle_cn'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                </div>
            </div>

            <!-- Image Upload Section -->
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2"><i class="fas fa-image text-brand-600 mr-1"></i> Banner Image</label>
                <div class="mb-3 rounded-xl border border-blue-100 bg-blue-50/80 px-4 py-3 text-xs text-blue-900 leading-relaxed">
                    <p class="font-bold text-blue-800 mb-1.5 flex items-center gap-2"><i class="fas fa-ruler-combined"></i> ขนาดรูปที่แนะนำ</p>
                    <ul class="list-disc list-inside space-y-1 text-blue-900/90">
                        <li><strong>Hero</strong> — สไลด์บนสุด สูงประมาณ <strong>420px</strong> เต็มความกว้าง รูป <strong>object-cover</strong> — วางข้อความสำคัญกลางรูป · พิกเซลแนะนำ <strong>1920×630</strong> ถึง <strong>1920×800</strong> (อย่างน้อย 1280×420)</li>
                        <li><strong>Home promotions (promo)</strong> — แสดงเหนือบล็อก Recommended เป็น <strong>รูปเต็มกรอบ</strong> (object-contain) ไม่มีข้อความทับจากระบบ — แนะนำแนวนอน <strong>~1024×722 px</strong> หรืออัตราส่วนใกล้ <strong>4:3 / 16:10</strong> · ใส่ <strong>Link URL</strong> ได้เพื่อให้คลิกทั้งแผ่นโปร</li>
                        <li>อัปโหลด: JPG / PNG / WEBP / GIF · สูงสุด <strong>5MB</strong> ต่อไฟล์</li>
                    </ul>
                    <p class="mt-2 text-[11px] text-blue-700/80"><strong>Top</strong> = หน้าแรก ใต้แถบ DEALS ก่อนคูปอง · <strong>Middle</strong> = หน้าแรก หลัง BOGO ก่อนหมวดหมู่ · <strong>Bottom</strong> = หน้าแรก หลัง New Arrival ก่อน Premium · รูปแนะนำแบบเดียวกับ promo (~1024×722, object-contain) · ตำแหน่ง <strong>promo</strong> ต้องรัน SQL <code class="bg-blue-100 px-0.5 rounded">database_banners_position_promo.sql</code> ถ้ายังไม่เคยรัน</p>
                </div>

                <!-- Upload Tabs -->
                <div class="flex border-b border-gray-200 mb-3">
                    <button type="button" onclick="switchImageTab('upload')" id="tab-upload" class="px-4 py-2 text-sm font-medium border-b-2 border-brand-600 text-brand-600 transition">
                        <i class="fas fa-cloud-arrow-up mr-1"></i> Upload File
                    </button>
                    <button type="button" onclick="switchImageTab('url')" id="tab-url" class="px-4 py-2 text-sm font-medium border-b-2 border-transparent text-gray-400 hover:text-gray-600 transition">
                        <i class="fas fa-link mr-1"></i> URL
                    </button>
                </div>

                <!-- Upload Tab -->
                <div id="panel-upload" class="block">
                    <div id="drop-zone" class="relative border-2 border-dashed border-gray-300 rounded-xl p-6 text-center cursor-pointer hover:border-brand-500 hover:bg-brand-50/30 transition-all group"
                         onclick="document.getElementById('image_file').click()">
                        <input type="file" name="image_file" id="image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" onchange="handleFileSelect(this)">
                        <div id="upload-placeholder" class="<?= ($editBanner['image_url'] ?? '') ? 'hidden' : '' ?>">
                            <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-3 group-hover:bg-brand-100 transition">
                                <i class="fas fa-cloud-arrow-up text-2xl text-gray-400 group-hover:text-brand-500 transition"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-600">Drag & Drop or <span class="text-brand-600 font-bold">Click to Browse</span></p>
                            <p class="text-[11px] text-gray-400 mt-1">JPG, PNG, WEBP, GIF — Max 5MB — แนะนำ 1920×630px (หรือ 1920×800px)</p>
                        </div>
                        <div id="upload-preview" class="<?= ($editBanner['image_url'] ?? '') ? '' : 'hidden' ?>">
                            <img id="preview-img" src="<?= htmlspecialchars(storefront_asset_src($editBanner['image_url'] ?? '')) ?>" class="max-h-48 mx-auto rounded-lg shadow-lg object-contain" alt="">
                            <p id="preview-name" class="text-xs text-gray-500 mt-2 font-medium"></p>
                        </div>
                    </div>
                    <?php if ($editBanner && $editBanner['image_url']): ?>
                    <div class="flex items-center justify-between mt-2 px-1">
                        <span class="text-[11px] text-gray-400 truncate max-w-[80%]"><i class="fas fa-image mr-1"></i><?= htmlspecialchars($editBanner['image_url']) ?></span>
                        <button type="button" onclick="clearImage()" class="text-[11px] text-red-500 hover:text-red-700 font-medium"><i class="fas fa-times mr-1"></i>Remove</button>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- URL Tab -->
                <div id="panel-url" class="hidden">
                    <div class="flex gap-2">
                        <input type="text" name="image_url" id="image_url_input" value="<?= htmlspecialchars($editBanner['image_url'] ?? '') ?>"
                            class="flex-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://… หรือ assets/uploads/banners/…"
                            oninput="previewFromUrl(this.value)">
                        <button type="button" onclick="AdminMediaPicker.open({ folder: 'banners', onSelect: function(item){ var inp = document.getElementById('image_url_input'); inp.value = item.web; previewFromUrl(item.web); } })" class="whitespace-nowrap bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-3 py-2 rounded-lg">
                            <i class="fas fa-photo-film mr-1"></i> <?= at('browse_library') ?>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1">URL เต็ม หรือ path ในเว็บ เช่น <code class="bg-gray-100 px-0.5 rounded">assets/uploads/banners/…</code></p>
                    <div id="url-preview" class="mt-3 <?= ($editBanner['image_url'] ?? '') ? '' : 'hidden' ?>">
                        <img id="url-preview-img" src="<?= htmlspecialchars(storefront_asset_src($editBanner['image_url'] ?? '')) ?>" class="max-h-40 rounded-lg shadow border border-gray-200 object-contain" alt=""
                             onerror="this.parentElement.classList.add('hidden')">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-link text-gray-400 mr-1"></i> Link URL</label>
                <input type="text" name="link_url" value="<?= htmlspecialchars($editBanner['link_url'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="<?= htmlspecialchars(rtrim(baseUrl(), '/') . '/products.php') ?>">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-mouse-pointer text-gray-400 mr-1"></i> <?= at('button_text_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                <input type="text" name="button_text" value="<?= htmlspecialchars($editBanner['button_text'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="SHOP NOW">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-2">
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('button_text_label') ?> (<?= at('lang_th') ?>)</label>
                        <input type="text" name="button_text_th" value="<?= htmlspecialchars((string) ($editBanner['button_text_th'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('button_text_label') ?> (<?= at('lang_en') ?>)</label>
                        <input type="text" name="button_text_en" value="<?= htmlspecialchars((string) ($editBanner['button_text_en'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('button_text_label') ?> (<?= at('lang_cn') ?>)</label>
                        <input type="text" name="button_text_cn" value="<?= htmlspecialchars((string) ($editBanner['button_text_cn'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1 text-xs">
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-palette text-gray-400 mr-1"></i> Background Color</label>
                <div class="flex gap-2">
                    <input type="color" name="bg_color" id="bg_color" value="<?= htmlspecialchars($editBanner['bg_color'] ?? '#dc2626') ?>" class="w-12 h-10 rounded border border-gray-200 cursor-pointer" oninput="document.getElementById('bg_color_text').value=this.value">
                    <input type="text" id="bg_color_text" value="<?= htmlspecialchars($editBanner['bg_color'] ?? '#dc2626') ?>" class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-50" readonly>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-font text-gray-400 mr-1"></i> Text Color</label>
                <div class="flex gap-2">
                    <input type="color" name="text_color" id="text_color" value="<?= htmlspecialchars($editBanner['text_color'] ?? '#ffffff') ?>" class="w-12 h-10 rounded border border-gray-200 cursor-pointer" oninput="document.getElementById('text_color_text').value=this.value">
                    <input type="text" id="text_color_text" value="<?= htmlspecialchars($editBanner['text_color'] ?? '#ffffff') ?>" class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-50" readonly>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-layer-group text-gray-400 mr-1"></i> Position</label>
                <select name="position" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:border-brand-600">
                    <?php foreach (['hero'=>'Hero Slider','promo'=>'Home promotions (above Recommend)','top'=>'Top Banner','middle'=>'Middle Section','bottom'=>'Bottom Section'] as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($editBanner['position'] ?? 'hero') === $k ? 'selected' : '' ?>><?= htmlspecialchars($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-sort text-gray-400 mr-1"></i> Sort Order</label>
                <input type="number" name="sort_order" value="<?= $editBanner['sort_order'] ?? 0 ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-calendar-plus text-gray-400 mr-1"></i> Start Date</label>
                <input type="date" name="start_date" value="<?= $editBanner['start_date'] ?? '' ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-calendar-minus text-gray-400 mr-1"></i> End Date</label>
                <input type="date" name="end_date" value="<?= $editBanner['end_date'] ?? '' ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= ($editBanner['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded text-brand-600">
            <span><i class="fas fa-eye text-green-500 mr-1"></i> Active</span>
        </label>

        <div class="flex items-center gap-3 pt-4 border-t">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
                <i class="fas fa-save"></i> <?= $editBanner ? 'Update' : 'Create' ?> Banner
            </button>
            <a href="banners.php" class="text-gray-500 hover:text-gray-700 px-4 py-2.5 text-sm transition">Cancel</a>
        </div>
    </form>
</div>

<script>
const BANNER_SITE_BASE = <?= json_encode(rtrim(baseUrl(), '/'), JSON_UNESCAPED_SLASHES) ?>;

function switchImageTab(tab) {
    document.getElementById('panel-upload').classList.toggle('hidden', tab !== 'upload');
    document.getElementById('panel-url').classList.toggle('hidden', tab !== 'url');
    document.getElementById('tab-upload').classList.toggle('border-brand-600', tab === 'upload');
    document.getElementById('tab-upload').classList.toggle('text-brand-600', tab === 'upload');
    document.getElementById('tab-upload').classList.toggle('border-transparent', tab !== 'upload');
    document.getElementById('tab-upload').classList.toggle('text-gray-400', tab !== 'upload');
    document.getElementById('tab-url').classList.toggle('border-brand-600', tab === 'url');
    document.getElementById('tab-url').classList.toggle('text-brand-600', tab === 'url');
    document.getElementById('tab-url').classList.toggle('border-transparent', tab !== 'url');
    document.getElementById('tab-url').classList.toggle('text-gray-400', tab !== 'url');
}

function handleFileSelect(input) {
    const file = input.files[0];
    if (!file) return;
    const maxSize = 5 * 1024 * 1024;
    if (file.size > maxSize) {
        alert('File too large! Max 5MB.');
        input.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('preview-img').src = e.target.result;
        document.getElementById('preview-name').textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
        document.getElementById('upload-placeholder').classList.add('hidden');
        document.getElementById('upload-preview').classList.remove('hidden');
    };
    reader.readAsDataURL(file);
    document.getElementById('image_url_input').value = '';
}

function clearImage() {
    document.getElementById('image_file').value = '';
    document.getElementById('image_url_input').value = '';
    document.getElementById('preview-img').src = '';
    document.getElementById('upload-placeholder').classList.remove('hidden');
    document.getElementById('upload-preview').classList.add('hidden');
}

function previewFromUrl(url) {
    const box = document.getElementById('url-preview');
    const img = document.getElementById('url-preview-img');
    url = (url || '').trim();
    if (!url) {
        box.classList.add('hidden');
        return;
    }
    let src = '';
    if (url.startsWith('http://') || url.startsWith('https://')) {
        src = url;
    } else if (url.startsWith('/')) {
        src = url;
    } else if (url.startsWith('assets/')) {
        src = BANNER_SITE_BASE + '/' + url;
    } else {
        box.classList.add('hidden');
        return;
    }
    img.src = src;
    box.classList.remove('hidden');
}

// Drag & Drop
const dz = document.getElementById('drop-zone');
if (dz) {
    ['dragenter','dragover'].forEach(e => dz.addEventListener(e, ev => { ev.preventDefault(); dz.classList.add('border-brand-500','bg-brand-50'); }));
    ['dragleave','drop'].forEach(e => dz.addEventListener(e, ev => { ev.preventDefault(); dz.classList.remove('border-brand-500','bg-brand-50'); }));
    dz.addEventListener('drop', ev => {
        const files = ev.dataTransfer.files;
        if (files.length > 0) {
            const input = document.getElementById('image_file');
            input.files = files;
            handleFileSelect(input);
        }
    });
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
