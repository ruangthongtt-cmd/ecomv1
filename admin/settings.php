<?php
$pageTitle = 'Settings';
require_once __DIR__ . '/includes/header.php';

$message = '';
$tab = $_GET['tab'] ?? 'general';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
    $postAction = $_POST['form_action'] ?? '';

    if ($postAction === 'save_settings') {
        $settingsBatch = $_POST['settings'] ?? [];
        $uploadWarning = '';
        if (!empty($_FILES['site_logo_upload']) && is_array($_FILES['site_logo_upload'])) {
            $fu = $_FILES['site_logo_upload'];
            $fe = (int) ($fu['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($fe === UPLOAD_ERR_OK) {
                $savedPath = save_site_logo_upload($fu);
                if ($savedPath !== null) {
                    $settingsBatch['site_logo_url'] = $savedPath;
                } else {
                    $uploadWarning = 'Logo must be JPG, PNG, GIF, or WebP and under 2 MB.';
                }
            } elseif ($fe !== UPLOAD_ERR_NO_FILE) {
                $uploadWarning = 'Logo upload failed (file error).';
            }
        }
        if (!empty($_FILES['site_favicon_upload']) && is_array($_FILES['site_favicon_upload'])) {
            $ff = $_FILES['site_favicon_upload'];
            $fe = (int) ($ff['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($fe === UPLOAD_ERR_OK) {
                $savedFav = save_site_favicon_upload($ff);
                if ($savedFav !== null) {
                    $settingsBatch['site_favicon_url'] = $savedFav;
                } else {
                    $uploadWarning = ($uploadWarning === '' ? '' : $uploadWarning . ' ') . 'Favicon must be ICO, PNG, JPG, GIF, or WebP and under 512 KB.';
                }
            } elseif ($fe !== UPLOAD_ERR_NO_FILE) {
                $uploadWarning = ($uploadWarning === '' ? '' : $uploadWarning . ' ') . 'Favicon upload failed (file error).';
            }
        }
        foreach ($settingsBatch as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, trim((string) $val), trim((string) $val)]);
        }
        if (isset($_POST['checkboxes'])) {
            foreach ($_POST['checkboxes'] as $cbKey) {
                $val = isset($_POST['settings'][$cbKey]) ? '1' : '0';
                $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$cbKey, $val, $val]);
            }
        }
        $message = $uploadWarning === '' ? 'Settings saved successfully!' : $uploadWarning . ' Other settings were saved.';
    }
    }
}

$allSettings = [];
$rows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
foreach ($rows as $r) $allSettings[$r['setting_key']] = $r['setting_value'];

function s($key, $default = '') {
    global $allSettings;
    return htmlspecialchars($allSettings[$key] ?? $default);
}
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<!-- Tabs -->
<div class="flex flex-wrap items-center gap-2 mb-5">
    <a href="settings.php" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'general' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-cog mr-1"></i> General
    </a>
    <a href="?tab=payment" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'payment' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-credit-card mr-1"></i> Payment
    </a>
    <a href="?tab=contact" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'contact' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-address-book mr-1"></i> Contact Us
    </a>
    <a href="?tab=shipping" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'shipping' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-truck mr-1"></i> Shipping
    </a>
    <a href="?tab=wholesale" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'wholesale' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-boxes-stacked mr-1"></i> Wholesale
    </a>
    <a href="?tab=notifications" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'notifications' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-bell mr-1"></i> Notifications
    </a>
</div>

<div class="max-w-3xl">

<?php if ($tab === 'general'): ?>
<!-- General Settings -->
<form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
    <?php csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">

    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
        <div class="w-10 h-10 bg-gray-100 rounded-xl flex items-center justify-center"><i class="fas fa-store text-gray-600"></i></div>
        <div><h3 class="font-bold text-gray-800">Store Information</h3><p class="text-xs text-gray-400">Basic shop settings</p></div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-store text-brand-600 mr-1"></i> Site Name</label>
            <input type="text" name="settings[site_name]" value="<?= s('site_name') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-quote-left text-blue-500 mr-1"></i> Tagline</label>
            <input type="text" name="settings[site_tagline]" value="<?= s('site_tagline') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <p class="sm:col-span-2 text-xs text-gray-500 -mt-2">ชื่อร้าน / สโลแกนตามภาษา (ว่างได้ — ภาษาจีนจะใช้ค่าด้านล่างหรือข้อความสำรองอัตโนมัติ)</p>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Site name (ไทย)</label>
            <input type="text" name="settings[site_name_th]" value="<?= s('site_name_th') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="ถ้าว่าง ใช้ชื่อภาษาอังกฤษด้านบน">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Site name (中文)</label>
            <input type="text" name="settings[site_name_cn]" value="<?= s('site_name_cn') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="百铢泰国优选店">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tagline (ไทย)</label>
            <input type="text" name="settings[site_tagline_th]" value="<?= s('site_tagline_th') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tagline (中文)</label>
            <input type="text" name="settings[site_tagline_cn]" value="<?= s('site_tagline_cn') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-coins text-yellow-500 mr-1"></i> Currency</label>
            <input type="text" name="settings[currency]" value="<?= s('currency', 'THB') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-baht-sign text-yellow-500 mr-1"></i> Currency Symbol</label>
            <input type="text" name="settings[currency_symbol]" value="<?= s('currency_symbol', '฿') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-image text-green-500 mr-1"></i> Logo</label>
            <p class="text-xs text-gray-500 mb-2">อัปโหลดไฟล์ (JPG / PNG / GIF / WebP สูงสุด 2 MB) หรือใส่ URL ด้านล่าง</p>
            <div class="flex flex-wrap items-start gap-4">
                <div class="w-20 h-20 rounded-xl border border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center shrink-0">
                    <img src="<?= htmlspecialchars(storefront_logo_url()) ?>" alt="Logo preview" class="max-w-full max-h-full object-contain">
                </div>
                <div class="flex-1 min-w-[200px]">
                    <input type="file" name="site_logo_upload" accept="image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp"
                        class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer">
                </div>
            </div>
            <label class="block text-xs font-medium text-gray-500 mt-3 mb-1">Logo URL (optional — external or path; leave as saved path after upload)</label>
            <div class="flex gap-2">
                <input type="text" name="settings[site_logo_url]" id="settings_site_logo_url" value="<?= s('site_logo_url') ?>"
                    class="flex-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://... or assets/uploads/site/logo.png">
                <button type="button" onclick="AdminMediaPicker.open({ folder: 'site', onSelect: function(item){ document.getElementById('settings_site_logo_url').value = item.web; } })" class="whitespace-nowrap bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-3 py-2 rounded-lg"><i class="fas fa-photo-film mr-1"></i> <?= at('browse_library') ?></button>
            </div>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-icons text-purple-500 mr-1"></i> Favicon</label>
            <p class="text-xs text-gray-500 mb-2">อัปโหลด (ICO / PNG / JPG / GIF / WebP สูงสุด 512 KB) หรือใส่ URL — ใช้ทั้งหน้าร้านและหลังบ้าน</p>
            <div class="flex flex-wrap items-start gap-4">
                <div class="w-14 h-14 rounded-xl border border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center shrink-0">
                    <?php
                    $favRaw = trim($allSettings['site_favicon_url'] ?? '');
                    $favPreview = $favRaw !== '' ? storefront_asset_src($favRaw) : null;
                    ?>
                    <?php if ($favPreview): ?>
                    <img src="<?= htmlspecialchars($favPreview, ENT_QUOTES, 'UTF-8') ?>" alt="Favicon preview" class="max-w-full max-h-full object-contain">
                    <?php else: ?>
                    <i class="fas fa-globe text-gray-300 text-2xl"></i>
                    <?php endif; ?>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <input type="file" name="site_favicon_upload" accept="image/x-icon,image/vnd.microsoft.icon,image/png,image/jpeg,image/gif,image/webp,.ico,.png,.jpg,.jpeg,.gif,.webp"
                        class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100 cursor-pointer">
                </div>
            </div>
            <label class="block text-xs font-medium text-gray-500 mt-3 mb-1">Favicon URL (optional)</label>
            <div class="flex gap-2">
                <input type="text" name="settings[site_favicon_url]" id="settings_site_favicon_url" value="<?= s('site_favicon_url') ?>"
                    class="flex-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://... or assets/uploads/site/favicon.png">
                <button type="button" onclick="AdminMediaPicker.open({ folder: 'site', onSelect: function(item){ document.getElementById('settings_site_favicon_url').value = item.web; } })" class="whitespace-nowrap bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-3 py-2 rounded-lg"><i class="fas fa-photo-film mr-1"></i> <?= at('browse_library') ?></button>
            </div>
        </div>
    </div>

    <!-- Font Size Settings -->
    <div class="flex items-center gap-3 pt-4 pb-4 border-t border-b border-gray-100">
        <div class="w-10 h-10 bg-indigo-100 rounded-xl flex items-center justify-center"><i class="fas fa-text-height text-indigo-600"></i></div>
        <div><h3 class="font-bold text-gray-800">Typography (Frontend)</h3><p class="text-xs text-gray-400">ฟอนต์และขนาดหน้าร้าน / Storefront font &amp; size</p></div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-font text-indigo-500 mr-1"></i> Storefront font family</label>
            <select name="settings[storefront_font_family]" id="storefront_font_family" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:border-brand-600">
                <?php
                $sfRaw = strtolower(trim($allSettings['storefront_font_family'] ?? ''));
                $sfSel = isset(storefront_font_presets()[$sfRaw]) ? $sfRaw : 'kanit';
                $sfOpts = [
                    'kanit' => 'Kanit',
                    'inter' => 'Inter',
                    'sarabun' => 'Sarabun',
                    'prompt' => 'Prompt',
                    'noto_sans_thai' => 'Noto Sans Thai',
                    'system' => 'System UI (no Google Font)',
                ];
                foreach ($sfOpts as $val => $label): ?>
                <option value="<?= htmlspecialchars($val) ?>" <?= $sfSel === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="text-[11px] text-gray-400 mt-1">Applies to the customer site (home, products, cart, PTN QR menu, etc.). Save, then refresh the storefront to see changes.</p>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-2"><i class="fas fa-text-height text-indigo-500 mr-1"></i> Base Font Size</label>
            <div class="flex items-center gap-4">
                <input type="range" name="settings[font_size_base]" id="font_range" min="12" max="22" step="1"
                    value="<?= s('font_size_base', '16') ?>"
                    class="flex-1 h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-brand-600"
                    oninput="updateFontPreview(this.value)">
                <span id="font_val" class="bg-brand-600 text-white text-sm font-bold px-3 py-1 rounded-lg min-w-[50px] text-center"><?= s('font_size_base', '16') ?>px</span>
            </div>
            <div class="flex justify-between text-[10px] text-gray-400 mt-1 px-1">
                <span>12px (เล็ก)</span>
                <span>16px (ปกติ)</span>
                <span>22px (ใหญ่)</span>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-heading text-orange-500 mr-1"></i> Heading Scale</label>
            <select name="settings[font_heading_scale]" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:border-brand-600">
                <option value="normal" <?= s('font_heading_scale', 'normal') === 'normal' ? 'selected' : '' ?>>Normal</option>
                <option value="large" <?= s('font_heading_scale') === 'large' ? 'selected' : '' ?>>Large (+20%)</option>
                <option value="xlarge" <?= s('font_heading_scale') === 'xlarge' ? 'selected' : '' ?>>Extra Large (+40%)</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-tag text-green-500 mr-1"></i> Price Size</label>
            <select name="settings[font_price_scale]" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:border-brand-600">
                <option value="normal" <?= s('font_price_scale', 'normal') === 'normal' ? 'selected' : '' ?>>Normal</option>
                <option value="large" <?= s('font_price_scale') === 'large' ? 'selected' : '' ?>>Large (+25%)</option>
                <option value="xlarge" <?= s('font_price_scale') === 'xlarge' ? 'selected' : '' ?>>Extra Large (+50%)</option>
            </select>
        </div>
    </div>

    <!-- Admin panel (backend) typography -->
    <div class="flex items-center gap-3 pt-4 pb-4 border-t border-gray-100">
        <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center"><i class="fas fa-desktop text-slate-600"></i></div>
        <div>
            <h3 class="font-bold text-gray-800">Admin panel (Backend)</h3>
            <p class="text-xs text-gray-400">ฟอนต์และขนาดหน้าแอดมิน — บันทึกแล้วรีเฟรชหน้าหลังบ้าน</p>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-font text-slate-500 mr-1"></i> Font family</label>
            <select name="settings[admin_font_family]" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:border-brand-600">
                <?php
                $afRaw = strtolower(trim($allSettings['admin_font_family'] ?? ''));
                $afSel = $afRaw !== '' ? $afRaw : 'auto';
                $afOpts = [
                    'auto' => 'Auto (TH → Kanit, EN → Inter)',
                    'inter' => 'Inter',
                    'kanit' => 'Kanit',
                    'sarabun' => 'Sarabun',
                    'prompt' => 'Prompt',
                    'noto_sans_thai' => 'Noto Sans Thai',
                    'system' => 'System fonts (no Google Font)',
                ];
                foreach ($afOpts as $val => $label): ?>
                <option value="<?= htmlspecialchars($val) ?>" <?= $afSel === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2"><i class="fas fa-text-height text-slate-500 mr-1"></i> Base font size</label>
            <div class="flex items-center gap-4">
                <input type="range" name="settings[admin_font_size_base]" id="admin_font_range" min="12" max="20" step="1"
                    value="<?= s('admin_font_size_base', '14') ?>"
                    class="flex-1 h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-slate-600"
                    oninput="document.getElementById('admin_font_val').textContent = this.value + 'px'">
                <span id="admin_font_val" class="bg-slate-700 text-white text-sm font-bold px-3 py-1 rounded-lg min-w-[50px] text-center"><?= s('admin_font_size_base', '14') ?>px</span>
            </div>
            <div class="flex justify-between text-[10px] text-gray-400 mt-1 px-1">
                <span>12px</span>
                <span>14px</span>
                <span>20px</span>
            </div>
        </div>
        <div class="sm:col-span-2 bg-slate-50 rounded-xl p-4 border border-slate-200">
            <div class="text-[10px] text-gray-500 font-bold uppercase mb-2">Admin preview</div>
            <div class="rounded-lg bg-white border border-slate-100 p-3 shadow-sm" style="font-family: <?= htmlspecialchars(admin_ui_font_family_css(), ENT_QUOTES, 'UTF-8') ?>; font-size: <?= (int) admin_ui_font_size_px() ?>px;">
                <div class="font-bold text-gray-800">Products — สินค้า</div>
                <p class="text-gray-600 mt-1 mb-2">ตารางรายการ ราคา ฿59 · Stock 800 · Deal 2 for ฿100</p>
                <span class="inline-block text-xs bg-brand-100 text-brand-800 px-2 py-0.5 rounded">Sample badge</span>
            </div>
        </div>
    </div>

    <!-- Preview -->
    <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
        <div class="text-xs text-gray-400 mb-2 font-bold uppercase"><i class="fas fa-eye mr-1"></i> Storefront preview</div>
        <div id="font-preview" style="font-size: <?= s('font_size_base', '16') ?>px; font-family: <?= htmlspecialchars(storefront_font_family_css(), ENT_QUOTES, 'UTF-8') ?>;">
            <h2 class="font-black text-brand-700 mb-1" style="font-size: 1.5em;">MIX & MATCH 3 for ฿100</h2>
            <p class="text-gray-600 mb-2" style="font-size: 1em;">Quality Thai products. Mix & Match deals starting from ฿20/piece.</p>
            <div class="flex items-baseline gap-2">
                <span class="text-brand-600 font-black" style="font-size: 1.8em;">฿39.-</span>
                <span class="text-gray-400 line-through" style="font-size: 0.85em;">฿55</span>
                <span class="bg-brand-600 text-white text-xs font-bold px-2 py-0.5 rounded">-29%</span>
            </div>
        </div>
    </div>

    <script>
    <?php
    $sfPresetMap = [];
    foreach (storefront_font_presets() as $k => $_) {
        $sfPresetMap[$k] = [
            'url' => storefront_font_stylesheet_url_for_key($k),
            'css' => storefront_font_family_css_for_key($k),
        ];
    }
    ?>
    const storefrontFontPresets = <?= json_encode($sfPresetMap, JSON_UNESCAPED_UNICODE) ?>;

    function updateFontPreview(val) {
        document.getElementById('font_val').textContent = val + 'px';
        document.getElementById('font-preview').style.fontSize = val + 'px';
    }

    function applyStorefrontFontPreview(key) {
        const p = storefrontFontPresets[key] || storefrontFontPresets.kanit;
        const fp = document.getElementById('font-preview');
        if (fp) {
            fp.style.fontFamily = p.css;
        }
        let link = document.getElementById('storefront-font-preview-link');
        if (p.url) {
            if (!link) {
                link = document.createElement('link');
                link.rel = 'stylesheet';
                link.id = 'storefront-font-preview-link';
                document.head.appendChild(link);
            }
            link.href = p.url;
        } else if (link) {
            link.remove();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const sel = document.getElementById('storefront_font_family');
        if (sel) {
            sel.addEventListener('change', function () {
                applyStorefrontFontPreview(this.value);
            });
        }
    });
    </script>

    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
        <i class="fas fa-save"></i> Save General Settings
    </button>
</form>

<?php elseif ($tab === 'payment'): ?>
<!-- Payment Settings -->
<form method="POST" class="space-y-5">
    <?php csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">

    <!-- Payment Methods Toggle -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100 mb-4">
            <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center"><i class="fas fa-toggle-on text-green-600"></i></div>
            <div><h3 class="font-bold text-gray-800">Payment Methods</h3><p class="text-xs text-gray-400">Enable/disable payment options</p></div>
        </div>
        <input type="hidden" name="checkboxes[]" value="payment_qr_enabled">
        <input type="hidden" name="checkboxes[]" value="payment_bank_enabled">
        <input type="hidden" name="checkboxes[]" value="payment_cod_enabled">
        <input type="hidden" name="checkboxes[]" value="payment_credit_enabled">
        <input type="hidden" name="checkboxes[]" value="payment_gateway_enabled">

        <div class="grid sm:grid-cols-2 gap-3">
            <label class="flex items-center gap-3 p-4 rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50 transition">
                <input type="checkbox" name="settings[payment_qr_enabled]" value="1" <?= ($allSettings['payment_qr_enabled'] ?? '1') === '1' ? 'checked' : '' ?> class="rounded text-brand-600 w-5 h-5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center"><i class="fas fa-qrcode text-green-600 text-sm"></i></div>
                    <div><span class="font-medium text-sm text-gray-800">QR Code</span><p class="text-[10px] text-gray-400">PromptPay / QR</p></div>
                </div>
            </label>
            <label class="flex items-center gap-3 p-4 rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50 transition">
                <input type="checkbox" name="settings[payment_bank_enabled]" value="1" <?= ($allSettings['payment_bank_enabled'] ?? '1') === '1' ? 'checked' : '' ?> class="rounded text-brand-600 w-5 h-5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center"><i class="fas fa-building-columns text-blue-600 text-sm"></i></div>
                    <div><span class="font-medium text-sm text-gray-800">Bank Transfer</span><p class="text-[10px] text-gray-400">Direct bank</p></div>
                </div>
            </label>
            <label class="flex items-center gap-3 p-4 rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50 transition">
                <input type="checkbox" name="settings[payment_cod_enabled]" value="1" <?= ($allSettings['payment_cod_enabled'] ?? '1') === '1' ? 'checked' : '' ?> class="rounded text-brand-600 w-5 h-5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center"><i class="fas fa-money-bill-wave text-yellow-600 text-sm"></i></div>
                    <div><span class="font-medium text-sm text-gray-800">Cash on Delivery</span><p class="text-[10px] text-gray-400">Thailand only</p></div>
                </div>
            </label>
            <label class="flex items-center gap-3 p-4 rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50 transition">
                <input type="checkbox" name="settings[payment_credit_enabled]" value="1" <?= ($allSettings['payment_credit_enabled'] ?? '1') === '1' ? 'checked' : '' ?> class="rounded text-brand-600 w-5 h-5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center"><i class="fas fa-credit-card text-purple-600 text-sm"></i></div>
                    <div><span class="font-medium text-sm text-gray-800">Credit Card</span><p class="text-[10px] text-gray-400">Visa / Master</p></div>
                </div>
            </label>
            <label class="flex items-center gap-3 p-4 rounded-xl border border-gray-100 cursor-pointer hover:bg-gray-50 transition">
                <input type="checkbox" name="settings[payment_gateway_enabled]" value="1" <?= ($allSettings['payment_gateway_enabled'] ?? '0') === '1' ? 'checked' : '' ?> class="rounded text-brand-600 w-5 h-5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center"><i class="fas fa-shield-halved text-slate-600 text-sm"></i></div>
                    <div><span class="font-medium text-sm text-gray-800">Payment Gateway</span><p class="text-[10px] text-gray-400">KBank / ttb foundation</p></div>
                </div>
            </label>
        </div>
    </div>

    <!-- Bank Transfer Details -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100 mb-4">
            <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center"><i class="fas fa-building-columns text-blue-600"></i></div>
            <div><h3 class="font-bold text-gray-800">Bank Transfer Details</h3><p class="text-xs text-gray-400">Displayed to customers at checkout</p></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-bank text-blue-500 mr-1"></i> Bank Name</label>
                <input type="text" name="settings[payment_bank_name]" value="<?= s('payment_bank_name') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="Bangkok Bank">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-hashtag text-blue-500 mr-1"></i> Account Number</label>
                <input type="text" name="settings[payment_bank_account]" value="<?= s('payment_bank_account') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="123-456-7890">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-user text-blue-500 mr-1"></i> Account Holder Name</label>
                <input type="text" name="settings[payment_bank_holder]" value="<?= s('payment_bank_holder') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="Company Name Co., Ltd.">
            </div>
        </div>
    </div>

    <!-- QR Code -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100 mb-4">
            <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center"><i class="fas fa-qrcode text-green-600"></i></div>
            <div><h3 class="font-bold text-gray-800">QR Payment</h3><p class="text-xs text-gray-400">PromptPay QR code image</p></div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-image text-green-500 mr-1"></i> QR Code Image URL</label>
            <input type="text" name="settings[payment_qr_image]" value="<?= s('payment_qr_image') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="/assets/images/qr-payment.png">
            <p class="text-xs text-gray-400 mt-1">Upload QR image to assets/images/ folder and enter path, or use full URL</p>
        </div>
    </div>

    <!-- Payment Gateway Foundation -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100 mb-4">
            <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center"><i class="fas fa-shield-halved text-slate-600"></i></div>
            <div><h3 class="font-bold text-gray-800">Payment Gateway Foundation</h3><p class="text-xs text-gray-400">Prepare KBank / ttb integration. No live API calls yet.</p></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Provider</label>
                <?php $gwProvider = $allSettings['payment_gateway_provider'] ?? 'kbank'; ?>
                <select name="settings[payment_gateway_provider]" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
                    <option value="kbank" <?= $gwProvider === 'kbank' ? 'selected' : '' ?>>KBank</option>
                    <option value="ttb" <?= $gwProvider === 'ttb' ? 'selected' : '' ?>>ttb</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Mode</label>
                <?php $gwMode = $allSettings['payment_gateway_mode'] ?? 'sandbox'; ?>
                <select name="settings[payment_gateway_mode]" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
                    <option value="sandbox" <?= $gwMode === 'sandbox' ? 'selected' : '' ?>>Sandbox</option>
                    <option value="production" <?= $gwMode === 'production' ? 'selected' : '' ?>>Production</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Merchant ID</label>
                <input type="text" name="settings[payment_gateway_merchant_id]" value="<?= s('payment_gateway_merchant_id') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="Provided by bank">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">API Key / Public Key</label>
                <input type="text" name="settings[payment_gateway_api_key]" value="<?= s('payment_gateway_api_key') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="Provided by bank">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">API Secret / Private Key Path</label>
                <input type="text" name="settings[payment_gateway_api_secret]" value="<?= s('payment_gateway_api_secret') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="Keep this private">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Callback Secret</label>
                <input type="text" name="settings[payment_gateway_callback_secret]" value="<?= s('payment_gateway_callback_secret') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="For future signature verification">
            </div>
        </div>
        <div class="mt-4 rounded-xl bg-slate-50 border border-slate-100 p-4 text-xs text-slate-600 space-y-2">
            <p><strong>Return URL:</strong> <code class="bg-white px-1.5 py-0.5 rounded border"><?= e(baseUrl() . '/payment-return.php') ?></code></p>
            <p><strong>KBank Callback:</strong> <code class="bg-white px-1.5 py-0.5 rounded border"><?= e(baseUrl() . '/api/payment/callback.php?provider=kbank') ?></code></p>
            <p><strong>ttb Callback:</strong> <code class="bg-white px-1.5 py-0.5 rounded border"><?= e(baseUrl() . '/api/payment/callback.php?provider=ttb') ?></code></p>
            <p class="text-amber-700">Foundation only: do not enable live payment until official API docs/signature verification are implemented.</p>
        </div>
    </div>

    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
        <i class="fas fa-save"></i> Save Payment Settings
    </button>
</form>

<?php elseif ($tab === 'contact'): ?>
<!-- Contact Us Settings -->
<form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
    <?php csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">

    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
        <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center"><i class="fas fa-address-book text-orange-600"></i></div>
        <div><h3 class="font-bold text-gray-800">Contact Information</h3><p class="text-xs text-gray-400">Displayed on Contact Us page and footer</p></div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-envelope text-red-500 mr-1"></i> Email</label>
            <input type="email" name="settings[contact_email]" value="<?= s('contact_email') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-phone text-green-500 mr-1"></i> Phone</label>
            <input type="text" name="settings[contact_phone]" value="<?= s('contact_phone') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-line text-green-600 mr-1"></i> LINE ID</label>
            <input type="text" name="settings[contact_line]" value="<?= s('contact_line') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="@yourid">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-line text-green-600 mr-1"></i> LINE Official Account URL (optional)</label>
            <input type="url" name="settings[contact_line_oa_url]" value="<?= s('contact_line_oa_url') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://line.me/R/ti/p/... (overrides auto-link from LINE ID)">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-whatsapp text-green-500 mr-1"></i> WhatsApp</label>
            <input type="text" name="settings[contact_whatsapp]" value="<?= s('contact_whatsapp') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-map-marker-alt text-red-500 mr-1"></i> Address (EN)</label>
            <textarea name="settings[contact_address_en]" rows="2" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600"><?= s('contact_address_en') ?></textarea>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-map-marker-alt text-red-500 mr-1"></i> Address (TH)</label>
            <textarea name="settings[contact_address_th]" rows="2" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600"><?= s('contact_address_th') ?></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-clock text-blue-500 mr-1"></i> Working Hours</label>
            <input type="text" name="settings[contact_working_hours]" value="<?= s('contact_working_hours') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
    </div>

    <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
        <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center"><i class="fas fa-share-nodes text-blue-600"></i></div>
        <div><h3 class="font-bold text-gray-800">Social Media</h3><p class="text-xs text-gray-400">Social media links</p></div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-facebook text-blue-600 mr-1"></i> Facebook</label>
            <input type="url" name="settings[contact_facebook]" value="<?= s('contact_facebook') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://facebook.com/...">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-instagram text-pink-500 mr-1"></i> Instagram</label>
            <input type="url" name="settings[contact_instagram]" value="<?= s('contact_instagram') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://instagram.com/...">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-tiktok text-gray-800 mr-1"></i> TikTok</label>
            <input type="url" name="settings[contact_tiktok]" value="<?= s('contact_tiktok') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://tiktok.com/@...">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-youtube text-red-600 mr-1"></i> YouTube</label>
            <input type="url" name="settings[contact_youtube]" value="<?= s('contact_youtube') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://youtube.com/...">
        </div>
        <div class="sm:col-span-2">
            <label for="settings_contact_wechat" class="block text-sm font-medium text-gray-700 mb-1"><i class="fab fa-weixin text-green-600 mr-1"></i> <?= e(at('contact_wechat_label')) ?></label>
            <div class="flex gap-2">
                <input type="text" name="settings[contact_wechat]" id="settings_contact_wechat" value="<?= s('contact_wechat') ?>"
                    class="flex-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://... or /assets/uploads/.../wechat-qr.png" autocomplete="off">
                <button type="button" onclick="AdminMediaPicker.open({ folder: 'site', onSelect: function(item){ document.getElementById('settings_contact_wechat').value = item.web; } })" class="whitespace-nowrap bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-3 py-2 rounded-lg"><i class="fas fa-photo-film mr-1"></i> <?= e(at('browse_library')) ?></button>
            </div>
            <p class="text-xs text-gray-500 mt-1.5 leading-relaxed"><?= e(at('contact_wechat_hint')) ?></p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Lemon8</label>
            <input type="url" name="settings[contact_lemon8]" value="<?= s('contact_lemon8') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://...">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Rednote / 小红书 (Xiaohongshu)</label>
            <input type="url" name="settings[contact_rednote]" value="<?= s('contact_rednote') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://...">
        </div>
    </div>

    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
        <i class="fas fa-save"></i> Save Contact Settings
    </button>
</form>

<?php elseif ($tab === 'shipping'): ?>
<!-- Shipping Zones -->
<?php $zones = $pdo->query("SELECT * FROM shipping_zones ORDER BY id")->fetchAll(); ?>
<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-indigo-100 rounded-xl flex items-center justify-center"><i class="fas fa-truck text-indigo-600"></i></div>
            <div><h3 class="font-bold text-gray-800">Shipping Zones</h3><p class="text-xs text-gray-400"><?= count($zones) ?> zones configured</p></div>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-500"><i class="fas fa-globe mr-1"></i> Zone</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><i class="fas fa-flag mr-1"></i> Countries</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500"><i class="fas fa-coins mr-1"></i> Base Rate</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500 hidden md:table-cell">Per KG</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500 hidden lg:table-cell">Free Min</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><i class="fas fa-clock mr-1"></i> Days</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($zones as $z): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 font-semibold text-gray-800"><?= htmlspecialchars($z['zone_name']) ?></td>
                    <td class="px-4 py-3 text-xs text-gray-500 hidden md:table-cell max-w-[200px] truncate"><?= htmlspecialchars($z['countries']) ?></td>
                    <td class="px-4 py-3 text-right font-medium text-gray-700">฿<?= number_format($z['base_rate']) ?></td>
                    <td class="px-4 py-3 text-right text-gray-500 hidden md:table-cell">฿<?= number_format($z['per_kg_rate']) ?></td>
                    <td class="px-4 py-3 text-right text-gray-500 hidden lg:table-cell"><?= $z['free_shipping_min'] ? '฿'.number_format($z['free_shipping_min']) : '-' ?></td>
                    <td class="px-4 py-3 text-center text-gray-500 hidden md:table-cell"><?= htmlspecialchars($z['estimated_days']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="text-xs text-gray-400 mt-3"><i class="fas fa-info-circle mr-1"></i> Edit shipping zones directly in phpMyAdmin for advanced configuration.</p>

<?php elseif ($tab === 'wholesale'): ?>
<!-- Wholesale Settings -->
<form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
    <?php csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">

    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
        <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center"><i class="fas fa-boxes-stacked text-purple-600"></i></div>
        <div><h3 class="font-bold text-gray-800">Wholesale Pricing</h3><p class="text-xs text-gray-400">Discount tiers for bulk orders</p></div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-cubes text-purple-500 mr-1"></i> Minimum Wholesale Qty</label>
            <input type="number" name="settings[min_wholesale_qty]" value="<?= s('min_wholesale_qty', '50') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
    </div>

    <div class="bg-purple-50 rounded-xl p-4 border border-purple-100">
        <h4 class="text-sm font-bold text-purple-800 mb-3"><i class="fas fa-percent mr-1"></i> Discount Tiers</h4>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Tier 1 (50-99 pcs)</label>
                <div class="relative">
                    <input type="number" name="settings[wholesale_discount_tier1]" value="<?= s('wholesale_discount_tier1', '10') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600 pr-8">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">%</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Tier 2 (100-499 pcs)</label>
                <div class="relative">
                    <input type="number" name="settings[wholesale_discount_tier2]" value="<?= s('wholesale_discount_tier2', '20') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600 pr-8">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">%</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Tier 3 (500-999 pcs)</label>
                <div class="relative">
                    <input type="number" name="settings[wholesale_discount_tier3]" value="<?= s('wholesale_discount_tier3', '30') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600 pr-8">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">%</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Tier 4 (1000+ pcs)</label>
                <div class="relative">
                    <input type="number" name="settings[wholesale_discount_tier4]" value="<?= s('wholesale_discount_tier4', '40') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600 pr-8">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">%</span>
                </div>
            </div>
        </div>
    </div>

    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
        <i class="fas fa-save"></i> Save Wholesale Settings
    </button>
</form>
<?php elseif ($tab === 'notifications'): ?>
<!-- Notification Settings -->
<form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-6">
    <?php csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">

    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
        <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center"><i class="fas fa-bell text-green-600"></i></div>
        <div><h3 class="font-bold text-gray-800">Notification Settings</h3><p class="text-xs text-gray-400">Get alerted when customers send chat messages or place orders</p></div>
    </div>

    <!-- Browser Notification -->
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center flex-shrink-0"><i class="fas fa-desktop text-white"></i></div>
            <div>
                <h4 class="font-bold text-sm text-blue-800"><i class="fas fa-check-circle mr-1"></i> Browser Notification + Sound</h4>
                <p class="text-xs text-blue-600 mt-0.5">Automatically enabled! You'll get a sound alert and browser popup when new chat messages arrive. Make sure to allow notifications in your browser.</p>
            </div>
        </div>
    </div>

    <!-- LINE Messaging API -->
    <div class="border border-gray-200 rounded-xl p-4 space-y-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.627-.63h2.386c.349 0 .63.285.63.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.271.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.627-.63.349 0 .631.285.631.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.281.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>
            </div>
            <div class="flex-1">
                <h4 class="font-bold text-sm text-gray-800">LINE Messaging API</h4>
                <p class="text-xs text-gray-500 mt-0.5">Receive notifications via LINE Official Account (replaces LINE Notify which was discontinued Mar 2025)</p>
            </div>
            <label class="flex items-center cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="notify_line_enabled">
                <input type="checkbox" name="settings[notify_line_enabled]" value="1" <?= s('notify_line_enabled') === '1' ? 'checked' : '' ?>
                    class="w-5 h-5 rounded text-green-600 focus:ring-green-500">
            </label>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-key text-amber-500 mr-1"></i> Channel Access Token</label>
            <input type="text" name="settings[notify_line_channel_token]" value="<?= s('notify_line_channel_token') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-green-500 focus:ring-1 focus:ring-green-500"
                placeholder="Paste your Channel Access Token (long-lived)">
        </div>

        <!-- Send Mode Selector -->
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-3">
            <p class="font-bold text-xs text-amber-800 mb-2"><i class="fas fa-paper-plane mr-1"></i> Send Mode — เลือกว่าจะส่งแจ้งเตือนไปที่ไหน</p>
            <div class="grid sm:grid-cols-3 gap-2">
                <label class="flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer hover:bg-amber-100 transition
                    <?= !s('notify_line_group_id') && !s('notify_line_user_id') ? 'border-amber-400 bg-amber-100' : 'border-gray-200 bg-white' ?>">
                    <input type="radio" name="settings[notify_line_send_mode]" value="broadcast"
                        <?= s('notify_line_send_mode', 'broadcast') === 'broadcast' ? 'checked' : '' ?>
                        class="text-amber-600"> 
                    <div>
                        <span class="text-xs font-bold text-gray-700"><i class="fas fa-broadcast-tower mr-0.5"></i> Broadcast</span>
                        <p class="text-[10px] text-gray-400">ส่งถึงเพื่อนทุกคนของ Bot</p>
                    </div>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer hover:bg-green-50 transition
                    <?= s('notify_line_send_mode') === 'group' ? 'border-green-400 bg-green-50' : 'border-gray-200 bg-white' ?>">
                    <input type="radio" name="settings[notify_line_send_mode]" value="group"
                        <?= s('notify_line_send_mode') === 'group' ? 'checked' : '' ?>
                        class="text-green-600">
                    <div>
                        <span class="text-xs font-bold text-gray-700"><i class="fas fa-users mr-0.5"></i> Group Chat</span>
                        <p class="text-[10px] text-gray-400">ส่งเข้ากลุ่ม LINE</p>
                    </div>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer hover:bg-blue-50 transition
                    <?= s('notify_line_send_mode') === 'user' ? 'border-blue-400 bg-blue-50' : 'border-gray-200 bg-white' ?>">
                    <input type="radio" name="settings[notify_line_send_mode]" value="user"
                        <?= s('notify_line_send_mode') === 'user' ? 'checked' : '' ?>
                        class="text-blue-600">
                    <div>
                        <span class="text-xs font-bold text-gray-700"><i class="fas fa-user mr-0.5"></i> Personal</span>
                        <p class="text-[10px] text-gray-400">ส่งถึงคนเดียว</p>
                    </div>
                </label>
            </div>
        </div>

        <!-- Group ID -->
        <div id="line-group-section">
            <label class="block text-xs font-medium text-gray-600 mb-1">
                <i class="fas fa-users text-green-500 mr-1"></i> Group ID
                <span class="text-gray-400">(ส่งเข้ากลุ่ม LINE)</span>
                <?php if (s('notify_line_group_id')): ?>
                    <span class="ml-2 text-green-600 text-[10px]"><i class="fas fa-check-circle"></i> Auto-captured</span>
                <?php endif; ?>
            </label>
            <input type="text" name="settings[notify_line_group_id]" value="<?= s('notify_line_group_id') ?>" id="line-group-id-input"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-green-500 focus:ring-1 focus:ring-green-500"
                placeholder="Cab12cd34ef5678901234567890abcdef" oninput="validateLineId(this, 'C', 'line-gid-hint')">
            <div id="line-gid-hint" class="text-[11px] mt-1 text-gray-400">
                <i class="fas fa-info-circle mr-0.5"></i> Group ID ขึ้นต้นด้วย <strong>C</strong> + 32 hex ตัวอักษร หรือ ใช้ Webhook จับอัตโนมัติ (ดูวิธีด้านล่าง)
            </div>
        </div>

        <!-- User ID -->
        <div id="line-user-section">
            <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-user text-blue-500 mr-1"></i> Your User ID <span class="text-gray-400">(ส่งถึงตัวเอง)</span></label>
            <input type="text" name="settings[notify_line_user_id]" value="<?= s('notify_line_user_id') ?>" id="line-user-id-input"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-green-500 focus:ring-1 focus:ring-green-500"
                placeholder="Uab12cd34ef5678901234567890abcdef" oninput="validateLineId(this, 'U', 'line-uid-hint')">
            <div id="line-uid-hint" class="text-[11px] mt-1 text-gray-400">
                <i class="fas fa-info-circle mr-0.5"></i> ขึ้นต้นด้วย <strong>U</strong> + 32 hex ตัวอักษร. หาได้ที่: LINE Developers → Basic Settings → "Your user ID"
            </div>
        </div>

        <div class="border border-purple-100 bg-purple-50/50 rounded-lg p-3 space-y-2">
            <label class="block text-xs font-medium text-gray-700">
                <i class="fas fa-map-marker-alt text-purple-600 mr-1"></i> กลุ่ม LINE — สาขาประตูน้ำ (PTN / QR)
            </label>
            <p class="text-[11px] text-gray-500">ออเดอร์จาก <a href="<?= htmlspecialchars(rtrim(baseUrl(), '/') . '/ptn/', ENT_QUOTES, 'UTF-8') ?>" class="text-brand-600 underline" target="_blank" rel="noopener">หน้า PTN</a> จะส่ง push มาที่ Group ID นี้ (ใช้ Channel Access Token เดียวกับด้านบน) ถ้าเว้นว่าง ระบบใช้โหมดส่งหลัก (Broadcast / Group / User) แทน</p>
            <p class="text-[11px] text-purple-800/90 bg-white/80 rounded px-2 py-1 border border-purple-100">ถ้าใช้เฉพาะร้าน PTN และไม่ได้ใส่ Group ID ช่องหลัก — ใส่เฉพาะช่องนี้ได้ ออเดอร์ PTN จะแจ้งตาม Group ID นี้ และปุ่ม <strong>Send Test Message</strong> จะใช้ Group ID นี้เมื่อช่องหลักว่าง</p>
            <input type="text" name="settings[notify_line_group_id_ptn]" value="<?= s('notify_line_group_id_ptn') ?>"
                id="line-group-id-ptn-input"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-purple-500 focus:ring-1 focus:ring-purple-500 bg-white"
                placeholder="C… (Group ID สำหรับทีมประตูน้ำ)"
                oninput="validateLineId(document.getElementById('line-group-id-input'), 'C', 'line-gid-hint')">
        </div>

        <!-- Webhook for auto-capturing Group ID -->
        <div class="bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200 rounded-lg p-3 space-y-2">
            <p class="font-bold text-xs text-green-800"><i class="fas fa-magic mr-1"></i> วิธีจับ Group ID อัตโนมัติ (Webhook)</p>
            <div class="bg-white rounded-lg p-2 flex items-center gap-2">
                <code id="webhook-url" class="text-[11px] text-gray-700 font-mono flex-1 truncate"><?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'yourserver.com') ?>/project2/api/line_webhook.php</code>
                <button type="button" onclick="copyWebhook()" class="text-green-600 hover:text-green-800 text-xs px-2 py-1 rounded border border-green-200 hover:bg-green-50">
                    <i class="fas fa-copy"></i>
                </button>
            </div>
            <ol class="list-decimal list-inside text-[11px] text-green-700 space-y-0.5">
                <li>ไปที่ <a href="https://developers.line.biz/console/" target="_blank" class="font-bold underline">LINE Developers Console</a> → เลือก Channel</li>
                <li>ไปที่ "Messaging API" tab → ใส่ URL ด้านบนลงใน <strong>"Webhook URL"</strong></li>
                <li>เปิด <strong>"Use webhook"</strong> และ <strong>"Allow bot to join group chats"</strong></li>
                <li>เชิญ Bot เข้ากลุ่ม LINE ที่ต้องการ → <strong>Group ID จะถูกบันทึกอัตโนมัติ!</strong></li>
            </ol>
            <p class="text-[10px] text-green-600"><i class="fas fa-shield-halved mr-0.5"></i> Webhook ต้องเป็น HTTPS สำหรับ Production — ใช้ ngrok ได้ตอน dev</p>
            <?php $groupLog = s('notify_line_group_log'); if ($groupLog): ?>
                <div class="bg-green-100 rounded px-2 py-1 text-[10px] text-green-800">
                    <i class="fas fa-clock mr-0.5"></i> Last captured: <?= $groupLog ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Setup Guide -->
        <div class="bg-green-50 border border-green-200 rounded-lg p-3 text-xs text-green-800 space-y-1.5">
            <p class="font-bold"><i class="fas fa-book mr-1"></i> Setup Guide:</p>
            <ol class="list-decimal list-inside space-y-1 text-green-700">
                <li>Go to <a href="https://developers.line.biz/console/" target="_blank" class="font-bold underline">LINE Developers Console</a></li>
                <li>Create a Provider → Create a <strong>Messaging API Channel</strong></li>
                <li>In "Messaging API" tab → click <strong>"Issue"</strong> under Channel Access Token (long-lived)</li>
                <li>Copy the token and paste above</li>
                <li><strong>User ID:</strong> Found in "Basic Settings" tab → "Your user ID"</li>
                <li><strong>Group ID:</strong> Invite bot to group → ระบบจับ ID อัตโนมัติผ่าน Webhook</li>
                <li><strong>Add your bot as friend</strong> by scanning QR code in "Messaging API" tab</li>
            </ol>
            <p class="text-green-600 mt-1"><i class="fas fa-info-circle mr-0.5"></i> Free plan: 200 messages/month. Sufficient for notifications!</p>
        </div>

        <!-- Test LINE Button -->
        <button type="button" onclick="testLine()" id="test-line-btn"
            class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-2">
            <i class="fas fa-paper-plane"></i> Send Test Message
        </button>
        <div id="test-line-result" class="hidden text-xs mt-1 px-2 py-1 rounded-lg"></div>
    </div>

    <!-- Email Notification via SMTP -->
    <div class="border border-gray-200 rounded-xl p-4 space-y-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center flex-shrink-0"><i class="fas fa-envelope text-white text-lg"></i></div>
            <div class="flex-1">
                <h4 class="font-bold text-sm text-gray-800">Email Notification (SMTP)</h4>
                <p class="text-xs text-gray-500 mt-0.5">Receive email via Gmail SMTP or other providers</p>
            </div>
            <label class="flex items-center cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="notify_email_enabled">
                <input type="checkbox" name="settings[notify_email_enabled]" value="1" <?= s('notify_email_enabled') === '1' ? 'checked' : '' ?>
                    class="w-5 h-5 rounded text-blue-600 focus:ring-blue-500">
            </label>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-at text-blue-500 mr-1"></i> Send To Email</label>
            <input type="email" name="settings[notify_email_address]" value="<?= s('notify_email_address') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                placeholder="admin@example.com">
        </div>

        <div class="grid sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-server text-gray-400 mr-1"></i> SMTP Host</label>
                <input type="text" name="settings[notify_smtp_host]" value="<?= s('notify_smtp_host', 'smtp.gmail.com') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-blue-500"
                    placeholder="smtp.gmail.com">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-hashtag text-gray-400 mr-1"></i> SMTP Port</label>
                <select name="settings[notify_smtp_port]" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-blue-500">
                    <option value="587" <?= s('notify_smtp_port', '587') === '587' ? 'selected' : '' ?>>587 (TLS - Gmail)</option>
                    <option value="465" <?= s('notify_smtp_port') === '465' ? 'selected' : '' ?>>465 (SSL)</option>
                    <option value="25" <?= s('notify_smtp_port') === '25' ? 'selected' : '' ?>>25 (No encryption)</option>
                </select>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-user text-gray-400 mr-1"></i> SMTP Username</label>
                <input type="text" name="settings[notify_smtp_user]" value="<?= s('notify_smtp_user') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-blue-500"
                    placeholder="yourname@gmail.com">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-lock text-gray-400 mr-1"></i> SMTP Password</label>
                <input type="password" name="settings[notify_smtp_pass]" value="<?= s('notify_smtp_pass') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-blue-500"
                    placeholder="App Password">
            </div>
        </div>

        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-xs text-blue-800 space-y-1">
            <p class="font-bold"><i class="fas fa-book mr-1"></i> Gmail Setup:</p>
            <ol class="list-decimal list-inside space-y-0.5 text-blue-700">
                <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank" class="font-bold underline">Google App Passwords</a></li>
                <li>Select app "Mail" → Generate password</li>
                <li>Use your Gmail as SMTP Username, and the 16-character App Password as SMTP Password</li>
                <li>Requires 2-Step Verification enabled on your Google Account</li>
            </ol>
        </div>

        <!-- Test Email Button -->
        <button type="button" onclick="testEmail()" id="test-email-btn"
            class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-2">
            <i class="fas fa-paper-plane"></i> Send Test Email
        </button>
        <div id="test-email-result" class="hidden text-xs mt-1 px-2 py-1 rounded-lg"></div>
    </div>

    <!-- Telegram Notification -->
    <div class="border border-gray-200 rounded-xl p-4 space-y-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-sky-500 rounded-lg flex items-center justify-center flex-shrink-0"><i class="fab fa-telegram-plane text-white text-lg"></i></div>
            <div class="flex-1">
                <h4 class="font-bold text-sm text-gray-800">Telegram Notification</h4>
                <p class="text-xs text-gray-500 mt-0.5">Send Google review claim alerts to a Telegram group or chat</p>
            </div>
            <label class="flex items-center cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="notify_telegram_enabled">
                <input type="checkbox" name="settings[notify_telegram_enabled]" value="1" <?= s('notify_telegram_enabled') === '1' ? 'checked' : '' ?>
                    class="w-5 h-5 rounded text-sky-600 focus:ring-sky-500">
            </label>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-robot text-sky-500 mr-1"></i> Bot Token</label>
            <input type="text" name="settings[notify_telegram_bot_token]" value="<?= s('notify_telegram_bot_token') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-sky-500 focus:ring-1 focus:ring-sky-500"
                placeholder="123456789:AA...">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-comments text-sky-500 mr-1"></i> Chat ID</label>
            <input type="text" name="settings[notify_telegram_chat_id]" value="<?= s('notify_telegram_chat_id') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-sky-500 focus:ring-1 focus:ring-sky-500"
                placeholder="-1001234567890">
            <p class="text-[11px] text-gray-400 mt-1">Add your bot to the group, then get the chat_id from Telegram API getUpdates.</p>
        </div>
        <button type="button" onclick="testTelegram()" id="test-telegram-btn"
            class="bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-2">
            <i class="fas fa-paper-plane"></i> Send Test Telegram
        </button>
        <div id="test-telegram-result" class="hidden text-xs mt-1 px-2 py-1 rounded-lg"></div>
    </div>

    <!-- What triggers notifications -->
    <div class="border border-gray-200 rounded-xl p-4 space-y-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-emerald-500 rounded-lg flex items-center justify-center flex-shrink-0"><i class="fas fa-table text-white text-lg"></i></div>
            <div class="flex-1">
                <h4 class="font-bold text-sm text-gray-800">Google Sheet Sync for Survey</h4>
                <p class="text-xs text-gray-500 mt-0.5">Send each completed Customer Survey response to Google Sheets via Apps Script Web App.</p>
            </div>
            <label class="flex items-center cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="survey_google_sheet_enabled">
                <input type="checkbox" name="settings[survey_google_sheet_enabled]" value="1" <?= s('survey_google_sheet_enabled') === '1' ? 'checked' : '' ?>
                    class="w-5 h-5 rounded text-emerald-600 focus:ring-emerald-500">
            </label>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-link text-emerald-500 mr-1"></i> Apps Script Web App URL</label>
            <input type="url" name="settings[survey_google_sheet_webhook_url]" value="<?= s('survey_google_sheet_webhook_url') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                placeholder="https://script.google.com/macros/s/.../exec">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><i class="fas fa-shield-halved text-emerald-500 mr-1"></i> Secret Token</label>
            <input type="text" name="settings[survey_google_sheet_secret]" value="<?= s('survey_google_sheet_secret') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                placeholder="Create any long random text, then use the same value in Apps Script">
        </div>
        <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-3 text-xs text-emerald-800 space-y-1.5">
            <p class="font-bold"><i class="fas fa-code mr-1"></i> Apps Script payload fields</p>
            <p>Survey submit sends one JSON payload with flat fields such as <code>country</code>, <code>favorite_products</code>, <code>shipping_interest</code>, <code>live_platform</code>, <code>social_platform</code>, <code>dream_experience</code>, plus all answers under <code>answers.q1</code> ... <code>answers.q23</code>.</p>
            <p>Recommended behavior: Apps Script should verify <code>body.secret</code>, then append one row to your Google Sheet.</p>
            <?php if (s('survey_google_sheet_last_error')): ?>
            <p class="text-red-700 bg-white/80 border border-red-100 rounded px-2 py-1"><strong>Last error:</strong> <?= s('survey_google_sheet_last_error') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- What triggers notifications -->
    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4">
        <h4 class="font-bold text-sm text-gray-700 mb-2"><i class="fas fa-bolt text-amber-500 mr-1"></i> Notification Triggers</h4>
        <div class="space-y-2">
            <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="notify_customer_order_email">
                <input type="checkbox" name="settings[notify_customer_order_email]" value="1" <?= s('notify_customer_order_email', '1') === '1' ? 'checked' : '' ?>
                    class="w-4 h-4 rounded text-brand-600"> Email order confirmation to customer (uses SMTP above)
            </label>
            <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="notify_on_chat">
                <input type="checkbox" name="settings[notify_on_chat]" value="1" <?= s('notify_on_chat', '1') === '1' ? 'checked' : '' ?>
                    class="w-4 h-4 rounded text-brand-600"> New chat message
            </label>
            <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="notify_on_order">
                <input type="checkbox" name="settings[notify_on_order]" value="1" <?= s('notify_on_order', '1') === '1' ? 'checked' : '' ?>
                    class="w-4 h-4 rounded text-brand-600"> New order placed
            </label>
            <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="notify_on_wholesale">
                <input type="checkbox" name="settings[notify_on_wholesale]" value="1" <?= s('notify_on_wholesale') === '1' ? 'checked' : '' ?>
                    class="w-4 h-4 rounded text-brand-600"> New wholesale inquiry
            </label>
            <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                <input type="hidden" name="checkboxes[]" value="notify_on_review_claim">
                <input type="checkbox" name="settings[notify_on_review_claim]" value="1" <?= s('notify_on_review_claim', '1') === '1' ? 'checked' : '' ?>
                    class="w-4 h-4 rounded text-brand-600"> Google review gift claimed
            </label>
        </div>
    </div>

    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
        <i class="fas fa-save"></i> Save Notification Settings
    </button>
</form>

<script>
async function testLine() {
    const btn = document.getElementById('test-line-btn');
    const result = document.getElementById('test-line-result');
    const token = document.querySelector('input[name="settings[notify_line_channel_token]"]').value.trim();
    const mode = document.querySelector('input[name="settings[notify_line_send_mode]"]:checked')?.value || 'broadcast';
    let targetId = '';
    let usedPtnFallback = false;
    if (mode === 'group') {
        targetId = document.querySelector('input[name="settings[notify_line_group_id]"]').value.trim();
        if (!targetId) {
            targetId = document.querySelector('input[name="settings[notify_line_group_id_ptn]"]').value.trim();
            if (targetId) usedPtnFallback = true;
        }
    } else if (mode === 'user') {
        targetId = document.querySelector('input[name="settings[notify_line_user_id]"]').value.trim();
    }

    if (!token) { showResult(result, false, 'Please enter Channel Access Token first'); return; }
    if (mode === 'group' && !targetId) { showResult(result, false, 'กรุณาใส่ Group ID ช่องหลัก หรือ Group ID ช่อง PTN ด้านล่าง — หรือเชิญ Bot เข้ากลุ่มแล้วกด Save'); return; }
    if (mode === 'user' && !targetId) { showResult(result, false, 'กรุณาใส่ User ID'); return; }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    try {
        const res = await fetch('notify_test.php', { method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({type: 'line', token: token, target_id: targetId, send_mode: mode}) });
        const data = await res.json();
        let msg = data.message || '';
        if (data.success && usedPtnFallback) {
            msg += ' (ทดสอบส่งไปที่ Group ID ช่อง PTN — ช่องหลักว่าง)';
        }
        showResult(result, data.success, msg);
    } catch(e) { showResult(result, false, 'Network error'); }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Test Message';
}

async function testEmail() {
    const btn = document.getElementById('test-email-btn');
    const result = document.getElementById('test-email-result');
    const email = document.querySelector('input[name="settings[notify_email_address]"]').value.trim();
    const host = document.querySelector('input[name="settings[notify_smtp_host]"]').value.trim();
    const user = document.querySelector('input[name="settings[notify_smtp_user]"]').value.trim();
    const pass = document.querySelector('input[name="settings[notify_smtp_pass]"]').value.trim();
    if (!email) { showResult(result, false, 'Please enter email address first'); return; }
    if (!host || !user || !pass) { showResult(result, false, 'Please fill in all SMTP fields'); return; }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    try {
        const port = document.querySelector('select[name="settings[notify_smtp_port]"]').value;
        const res = await fetch('notify_test.php', { method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({type: 'email', email, host, port, user, pass}) });
        const data = await res.json();
        showResult(result, data.success, data.message);
    } catch(e) { showResult(result, false, 'Network error'); }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Test Email';
}

async function testTelegram() {
    const btn = document.getElementById('test-telegram-btn');
    const result = document.getElementById('test-telegram-result');
    const token = document.querySelector('input[name="settings[notify_telegram_bot_token]"]').value.trim();
    const chatId = document.querySelector('input[name="settings[notify_telegram_chat_id]"]').value.trim();
    if (!token || !chatId) { showResult(result, false, 'Please enter Bot Token and Chat ID first'); return; }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    try {
        const res = await fetch('notify_test.php', { method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({type: 'telegram', bot_token: token, chat_id: chatId}) });
        const data = await res.json();
        showResult(result, data.success, data.message);
    } catch(e) { showResult(result, false, 'Network error'); }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Test Telegram';
}

function showResult(el, success, msg) {
    el.className = 'text-xs mt-1 px-2 py-1.5 rounded-lg ' + (success ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600');
    el.innerHTML = (success ? '<i class="fas fa-check-circle mr-1"></i>' : '<i class="fas fa-times-circle mr-1"></i>') + msg;
    el.classList.remove('hidden');
}

function validateLineId(input, prefix, hintId) {
    const val = input.value.trim();
    const hint = document.getElementById(hintId);
    const label = prefix === 'C' ? 'Group ID' : 'User ID';
    if (!val) {
        if (hintId === 'line-gid-hint') {
            const ptnEl = document.getElementById('line-group-id-ptn-input');
            const ptnVal = ptnEl ? ptnEl.value.trim() : '';
            if (ptnVal && /^C[0-9a-fA-F]{32}$/.test(ptnVal)) {
                hint.className = 'text-[11px] mt-1 text-amber-700';
                hint.innerHTML = '<i class="fas fa-info-circle mr-0.5"></i> Group ID หลักว่าง — ออเดอร์ <strong>PTN</strong> ใช้ Group ID ช่องด้านล่าง; ปุ่มทดสอบจะใช้ Group ID PTN อัตโนมัติ';
                input.classList.remove('border-red-400', 'border-green-400');
                return;
            }
        }
        hint.className = 'text-[11px] mt-1 text-gray-400';
        hint.innerHTML = '<i class="fas fa-info-circle mr-0.5"></i> ' + label + ' ยังไม่ได้ใส่';
        input.classList.remove('border-red-400', 'border-green-400');
    } else if (new RegExp('^' + prefix + '[0-9a-fA-F]{32}$').test(val)) {
        hint.className = 'text-[11px] mt-1 text-green-600';
        hint.innerHTML = '<i class="fas fa-check-circle mr-0.5"></i> ' + label + ' format ถูกต้อง!';
        input.classList.remove('border-red-400');
        input.classList.add('border-green-400');
    } else {
        hint.className = 'text-[11px] mt-1 text-red-500';
        let msg = '<i class="fas fa-exclamation-triangle mr-0.5"></i> ';
        if (val[0]?.toUpperCase() !== prefix) msg += 'ต้องขึ้นต้นด้วย <strong>' + prefix + '</strong>. ';
        if (val.length !== 33) msg += 'ต้องยาว 33 ตัวอักษร (ตอนนี้ ' + val.length + '). ';
        if (/^[0-9]+$/.test(val)) msg += 'ดูเหมือนเบอร์โทร ไม่ใช่ LINE ID. ';
        hint.innerHTML = msg;
        input.classList.remove('border-green-400');
        input.classList.add('border-red-400');
    }
}

function copyWebhook() {
    const url = document.getElementById('webhook-url').textContent;
    navigator.clipboard.writeText(url).then(() => { if(typeof showToast==='function') showToast('Copied webhook URL!'); });
}

function toggleSendMode() {
    const mode = document.querySelector('input[name="settings[notify_line_send_mode]"]:checked')?.value || 'broadcast';
    document.getElementById('line-group-section').style.display = mode === 'group' ? 'block' : (mode === 'broadcast' ? 'none' : 'none');
    document.getElementById('line-user-section').style.display = mode === 'user' ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', () => {
    const uid = document.getElementById('line-user-id-input');
    if (uid && uid.value) validateLineId(uid, 'U', 'line-uid-hint');
    const gid = document.getElementById('line-group-id-input');
    if (gid) validateLineId(gid, 'C', 'line-gid-hint');
    document.querySelectorAll('input[name="settings[notify_line_send_mode]"]').forEach(r => r.addEventListener('change', toggleSendMode));
    toggleSendMode();
});
</script>

<?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
