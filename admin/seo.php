<?php
$pageTitle = 'SEO Management';
require_once __DIR__ . '/includes/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
    $postAction = $_POST['form_action'] ?? '';

    if ($postAction === 'save_page') {
        $id        = intval($_POST['page_id'] ?? 0);
        $pageName  = trim($_POST['page_name']);
        $data = [
            'page_name'        => $pageName,
            'meta_title'       => trim($_POST['meta_title']),
            'meta_description' => trim($_POST['meta_description']),
            'meta_keywords'    => trim($_POST['meta_keywords']),
            'og_title'         => trim($_POST['og_title']),
            'og_description'   => trim($_POST['og_description']),
            'og_image'         => trim($_POST['og_image']),
            'canonical_url'    => trim($_POST['canonical_url']),
            'robots'           => trim($_POST['robots']),
            'custom_head_code' => trim($_POST['custom_head_code']),
        ];

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE seo_pages SET page_name=?, meta_title=?, meta_description=?, meta_keywords=?, og_title=?, og_description=?, og_image=?, canonical_url=?, robots=?, custom_head_code=? WHERE id=?");
            $stmt->execute([...array_values($data), $id]);
            $message = 'SEO settings updated!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO seo_pages (page_name, meta_title, meta_description, meta_keywords, og_title, og_description, og_image, canonical_url, robots, custom_head_code) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute(array_values($data));
            $message = 'SEO page added!';
        }
    }

    if ($postAction === 'delete') {
        $pdo->prepare("DELETE FROM seo_pages WHERE id = ?")->execute([intval($_POST['page_id'])]);
        $message = 'SEO page removed.';
    }

    if ($postAction === 'save_global') {
        $globalSettings = [
            'seo_google_analytics'  => trim($_POST['seo_google_analytics'] ?? ''),
            'seo_google_tag'        => trim($_POST['seo_google_tag'] ?? ''),
            'seo_facebook_pixel'    => trim($_POST['seo_facebook_pixel'] ?? ''),
            'seo_robots_txt'        => trim($_POST['seo_robots_txt'] ?? ''),
            'seo_sitemap_url'       => trim($_POST['seo_sitemap_url'] ?? ''),
            'google_maps_browser_key' => trim($_POST['google_maps_browser_key'] ?? ''),
        ];
        foreach ($globalSettings as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $val, $val]);
        }
        $message = 'Global SEO settings saved!';
    }
    }
}

$seoPages = $pdo->query("SELECT * FROM seo_pages ORDER BY page_name")->fetchAll();
$editPage = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM seo_pages WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $editPage = $stmt->fetch();
}

$tab = $_GET['tab'] ?? 'pages';

$globalSeo = [];
$gRows = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'seo_%' OR setting_key = 'google_maps_browser_key'")->fetchAll();
foreach ($gRows as $r) $globalSeo[$r['setting_key']] = $r['setting_value'];
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<!-- Tabs -->
<div class="flex items-center gap-2 mb-5">
    <a href="seo.php" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'pages' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-file-alt mr-1"></i> Page SEO
    </a>
    <a href="?tab=global" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'global' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-globe mr-1"></i> Global / Tracking
    </a>
</div>

<?php if ($tab === 'global'): ?>
<!-- Global SEO Settings -->
<div class="max-w-3xl">
    <form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_global">

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-google text-blue-500 mr-1"></i> Google Analytics ID</label>
            <input type="text" name="seo_google_analytics" value="<?= htmlspecialchars($globalSeo['seo_google_analytics'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="G-XXXXXXXXXX">
            <p class="text-xs text-gray-400 mt-1">Google Analytics 4 / Google tag (gtag.js) — ใส่ Measurement ID (รูปแบบ <code class="bg-gray-100 px-1 rounded">G-XXXXXXXXXX</code>)</p>
            <p class="text-xs text-gray-500 mt-1">บันทึกแล้วระบบจะแทรกสคริปต์ใน <code class="bg-gray-100 px-1 rounded">&lt;head&gt;</code> ทุกหน้าหน้าร้าน (storefront) อัตโนมัติ</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-map-marked-alt text-green-600 mr-1"></i> Google Maps API key (browser)</label>
            <input type="text" name="google_maps_browser_key" value="<?= htmlspecialchars($globalSeo['google_maps_browser_key'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600 font-mono" placeholder="AIza...">
            <p class="text-xs text-gray-400 mt-1">ใช้หน้า <strong>Our Stores / locations</strong> และแผนที่ในหน้าสาขา (โหมด JavaScript) — ต้องเปิด <strong>Maps JavaScript API</strong> และเปิด <strong>Billing</strong> ใน Google Cloud</p>
            <ul class="text-xs text-gray-600 mt-2 space-y-1 list-decimal pl-5">
                <li>APIs &amp; Services → Enable APIs → <code class="bg-gray-100 px-1 rounded">Maps JavaScript API</code></li>
                <li>Billing → ผูกบัญชีกับโปรเจกต์ (ไม่มี billing มัก error)</li>
                <li>Credentials → คีย์นี้ → Application restrictions: ถ้าเลือก <strong>HTTP referrers</strong> ให้เพิ่มให้ครบ เช่น <code class="bg-gray-100 px-1 rounded">http://localhost/*</code> <code class="bg-gray-100 px-1 rounded">http://127.0.0.1/*</code> (XAMPP) และ <code class="bg-gray-100 px-1 rounded">https://โดเมนจริง/*</code> — ถ้า referrer ไม่ตรงจะขึ้นแผนที่เทา</li>
                <li>API restrictions: เลือก “Restrict key” แล้วเลือก Maps JavaScript API — หรือชั่วคราวเลือก “Don’t restrict” เพื่อทดสอบ</li>
            </ul>
            <p class="text-xs text-amber-800 mt-2 bg-amber-50 border border-amber-100 rounded px-2 py-1.5">ถ้าแผนที่ขึ้น “Sorry! Something went wrong” หรือ “For development purposes only” → ตรวจ billing + referrer + เปิด API ตามข้างบน แล้วกด F12 ดู Console</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-google text-yellow-500 mr-1"></i> Google Tag Manager ID</label>
            <input type="text" name="seo_google_tag" value="<?= htmlspecialchars($globalSeo['seo_google_tag'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="GTM-XXXXXXX">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-facebook text-blue-600 mr-1"></i> Facebook Pixel ID</label>
            <input type="text" name="seo_facebook_pixel" value="<?= htmlspecialchars($globalSeo['seo_facebook_pixel'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="1234567890">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-sitemap text-green-500 mr-1"></i> Sitemap URL</label>
            <input type="text" name="seo_sitemap_url" value="<?= htmlspecialchars($globalSeo['seo_sitemap_url'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://yoursite.com/sitemap.xml">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-robot text-gray-500 mr-1"></i> Custom robots.txt Content</label>
            <textarea name="seo_robots_txt" rows="4" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-brand-600 focus:ring-1 focus:ring-brand-600"><?= htmlspecialchars($globalSeo['seo_robots_txt'] ?? "User-agent: *\nAllow: /\nSitemap: ") ?></textarea>
        </div>

        <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
            <i class="fas fa-save"></i> Save Global Settings
        </button>
    </form>
</div>

<?php elseif ($editPage || isset($_GET['action']) && $_GET['action'] === 'add'): ?>
<!-- Add/Edit SEO Page -->
<div class="max-w-3xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="seo.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $editPage ? 'Edit' : 'Add' ?> Page SEO</h2>
    </div>

    <form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_page">
        <?php if ($editPage): ?><input type="hidden" name="page_id" value="<?= $editPage['id'] ?>"><?php endif; ?>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-file text-blue-500 mr-1"></i> Page Name (Identifier)</label>
            <input type="text" name="page_name" required value="<?= htmlspecialchars($editPage['page_name'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="e.g. home, products, contact">
        </div>

        <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
            <h4 class="font-semibold text-blue-800 text-sm mb-3"><i class="fas fa-search mr-1"></i> Meta Tags</h4>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Meta Title <span class="text-gray-400">(50-60 chars recommended)</span></label>
                    <input type="text" name="meta_title" value="<?= htmlspecialchars($editPage['meta_title'] ?? '') ?>" maxlength="200"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Meta Description <span class="text-gray-400">(150-160 chars recommended)</span></label>
                    <textarea name="meta_description" rows="2" maxlength="500" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600"><?= htmlspecialchars($editPage['meta_description'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Meta Keywords <span class="text-gray-400">(comma separated)</span></label>
                    <input type="text" name="meta_keywords" value="<?= htmlspecialchars($editPage['meta_keywords'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600">
                </div>
            </div>
        </div>

        <div class="bg-purple-50 rounded-xl p-4 border border-purple-100">
            <h4 class="font-semibold text-purple-800 text-sm mb-3"><i class="fab fa-facebook mr-1"></i> Open Graph (Social)</h4>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">OG Title</label>
                    <input type="text" name="og_title" value="<?= htmlspecialchars($editPage['og_title'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">OG Description</label>
                    <textarea name="og_description" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600"><?= htmlspecialchars($editPage['og_description'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">OG Image URL</label>
                    <input type="url" name="og_image" value="<?= htmlspecialchars($editPage['og_image'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600" placeholder="https://...">
                </div>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-link text-green-500 mr-1"></i> Canonical URL</label>
                <input type="url" name="canonical_url" value="<?= htmlspecialchars($editPage['canonical_url'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600" placeholder="https://...">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-robot text-gray-500 mr-1"></i> Robots Directive</label>
                <select name="robots" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:border-brand-600">
                    <?php foreach (['index, follow','noindex, follow','index, nofollow','noindex, nofollow'] as $r): ?>
                    <option value="<?= $r ?>" <?= ($editPage['robots'] ?? 'index, follow') === $r ? 'selected' : '' ?>><?= $r ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-code text-orange-500 mr-1"></i> Custom Head Code</label>
            <textarea name="custom_head_code" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:border-brand-600"><?= htmlspecialchars($editPage['custom_head_code'] ?? '') ?></textarea>
            <p class="text-xs text-gray-400 mt-1">Injected in &lt;head&gt; for this page (schema, custom scripts, etc.)</p>
        </div>

        <div class="flex items-center gap-3 pt-4 border-t">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
                <i class="fas fa-save"></i> <?= $editPage ? 'Update' : 'Create' ?>
            </button>
            <a href="seo.php" class="text-gray-500 hover:text-gray-700 px-4 py-2.5 text-sm transition">Cancel</a>
        </div>
    </form>
</div>

<?php else: ?>
<!-- Pages List -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <span class="text-sm text-gray-500"><i class="fas fa-search mr-1"></i> <?= count($seoPages) ?> pages configured</span>
    <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow-lg shadow-red-200">
        <i class="fas fa-plus"></i> Add Page
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-500"><i class="fas fa-file mr-1"></i> Page</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><i class="fas fa-heading mr-1"></i> Meta Title</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden lg:table-cell"><i class="fas fa-robot mr-1"></i> Robots</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><i class="fas fa-clock mr-1"></i> Updated</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($seoPages)): ?>
                <tr><td colspan="5" class="px-4 py-12 text-center text-gray-400"><i class="fas fa-search text-4xl mb-3 block text-gray-300"></i>No SEO pages configured</td></tr>
                <?php else: ?>
                <?php foreach ($seoPages as $sp): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center"><i class="fas fa-file-alt text-blue-600 text-xs"></i></div>
                            <span class="font-semibold text-gray-800"><?= htmlspecialchars($sp['page_name']) ?></span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-gray-500 hidden md:table-cell">
                        <span class="truncate max-w-[200px] block text-xs"><?= htmlspecialchars($sp['meta_title'] ?: '-') ?></span>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        <span class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs"><?= htmlspecialchars($sp['robots']) ?></span>
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-400 hidden md:table-cell"><?= date('M j, Y', strtotime($sp['updated_at'])) ?></td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="?edit=<?= $sp['id'] ?>" class="p-2 text-gray-400 hover:text-blue-600 transition" title="Edit"><i class="fas fa-pen-to-square"></i></a>
                            <form method="POST" class="inline" onsubmit="return confirmDelete('Delete SEO settings for this page?')">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="page_id" value="<?= $sp['id'] ?>">
                                <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition" title="Delete"><i class="fas fa-trash-alt"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- SEO Tips -->
<div class="mt-6 bg-gradient-to-r from-blue-50 to-purple-50 rounded-xl p-5 border border-blue-100">
    <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2"><i class="fas fa-lightbulb text-yellow-500"></i> SEO Tips</h3>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs text-gray-600">
        <div class="flex items-start gap-2"><i class="fas fa-check-circle text-green-500 mt-0.5"></i> Keep meta titles 50-60 characters</div>
        <div class="flex items-start gap-2"><i class="fas fa-check-circle text-green-500 mt-0.5"></i> Meta descriptions 150-160 characters</div>
        <div class="flex items-start gap-2"><i class="fas fa-check-circle text-green-500 mt-0.5"></i> Use unique titles per page</div>
        <div class="flex items-start gap-2"><i class="fas fa-check-circle text-green-500 mt-0.5"></i> Include target keywords naturally</div>
        <div class="flex items-start gap-2"><i class="fas fa-check-circle text-green-500 mt-0.5"></i> Set OG images to 1200x630px</div>
        <div class="flex items-start gap-2"><i class="fas fa-check-circle text-green-500 mt-0.5"></i> Submit sitemap to Google Console</div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
