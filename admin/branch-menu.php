<?php
$pageTitle = 'PTN branch menu';
require_once __DIR__ . '/includes/header.php';

$branch = branchCodePtn();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed.';
    } else {
        $action = $_POST['form_action'] ?? '';

        if ($action === 'save_ptn_shipping') {
            $fee = max(0, (float) ($_POST['ptn_shipping_cost'] ?? 0));
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?');
            $stmt->execute(['ptn_shipping_cost', (string) $fee, (string) $fee]);
            $message = 'PTN delivery fee saved.';
        } elseif ($action === 'save_ptn_hero') {
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?');
            $bannerUrl = trim((string) ($_POST['ptn_page_banner_url'] ?? ''));
            $uploadErr = '';
            if (!empty($_FILES['ptn_hero_upload']) && is_array($_FILES['ptn_hero_upload'])) {
                $fu = $_FILES['ptn_hero_upload'];
                if ((int) ($fu['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $saved = save_ptn_hero_banner_upload($fu);
                    if ($saved !== null) {
                        $bannerUrl = $saved;
                    } else {
                        $uploadErr = 'รูปแบนเนอร์ต้องเป็น JPG / PNG / WebP และไม่เกิน 2.5 MB';
                    }
                }
            }
            if ($bannerUrl === '' && $uploadErr !== '') {
                $bannerUrl = trim(setting('ptn_page_banner_url', ''));
            }
            $stmt->execute(['ptn_page_banner_url', $bannerUrl, $bannerUrl]);
            $slidesRaw = trim((string) ($_POST['ptn_page_banner_slides'] ?? ''));
            $stmt->execute(['ptn_page_banner_slides', $slidesRaw, $slidesRaw]);
            $stmt->execute(['ptn_page_banner_title', trim((string) ($_POST['ptn_page_banner_title'] ?? '')), trim((string) ($_POST['ptn_page_banner_title'] ?? ''))]);
            $stmt->execute(['ptn_page_banner_subtitle', trim((string) ($_POST['ptn_page_banner_subtitle'] ?? '')), trim((string) ($_POST['ptn_page_banner_subtitle'] ?? ''))]);
            $stmt->execute(['ptn_page_promo_tag', trim((string) ($_POST['ptn_page_promo_tag'] ?? '')), trim((string) ($_POST['ptn_page_promo_tag'] ?? ''))]);
            $midSlidesRaw = trim((string) ($_POST['ptn_mid_banner_slides'] ?? ''));
            $stmt->execute(['ptn_mid_banner_slides', $midSlidesRaw, $midSlidesRaw]);
            $message = $uploadErr !== '' ? $uploadErr . ' — บันทึกข้อความแล้ว' : 'บันทึกหน้า PTN (แบนเนอร์) แล้ว';
        } elseif ($action === 'save_ptn_content') {
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?');
            $custom = (string) ($_POST['ptn_custom_html'] ?? '');
            $uploadAppendMsg = '';
            if (!empty($_FILES['ptn_custom_html_upload']) && is_array($_FILES['ptn_custom_html_upload'])) {
                $fu = $_FILES['ptn_custom_html_upload'];
                if ((int) ($fu['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $savedPath = save_ptn_custom_html_image_upload($fu);
                    if ($savedPath !== null) {
                        $noAppend = isset($_POST['ptn_custom_html_no_append']) && $_POST['ptn_custom_html_no_append'] === '1';
                        if (!$noAppend) {
                            $srcEsc = htmlspecialchars($savedPath, ENT_QUOTES, 'UTF-8');
                            $custom .= "\n<div class=\"text-center my-3\"><img src=\"{$srcEsc}\" alt=\"\" loading=\"lazy\" class=\"max-w-full h-auto rounded-xl shadow-lg mx-auto\" /></div>\n";
                        }
                        $uploadAppendMsg = $noAppend
                            ? ('อัปโหลดรูปแล้ว — path: ' . $savedPath . ' (ใส่ใน src ของแท็ก img ได้)')
                            : 'อัปโหลดรูปแล้ว — แทรกรูปในกล่อง Custom HTML ให้แล้ว';
                    } else {
                        $uploadAppendMsg = 'รูปสำหรับ Custom HTML ต้องเป็น JPG / PNG / WebP และไม่เกิน 2.5 MB — บันทึกข้อความอื่นแล้ว';
                    }
                }
            }
            $stmt->execute(['ptn_custom_html', $custom, $custom]);
            $flashOn = isset($_POST['ptn_flash_enabled']) && $_POST['ptn_flash_enabled'] === '1' ? '1' : '0';
            $stmt->execute(['ptn_flash_enabled', $flashOn, $flashOn]);
            $stmt->execute(['ptn_flash_title', trim((string) ($_POST['ptn_flash_title'] ?? '')), trim((string) ($_POST['ptn_flash_title'] ?? ''))]);
            $stmt->execute(['ptn_flash_subtitle', trim((string) ($_POST['ptn_flash_subtitle'] ?? '')), trim((string) ($_POST['ptn_flash_subtitle'] ?? ''))]);
            $endRaw = trim((string) ($_POST['ptn_flash_end_at'] ?? ''));
            if ($endRaw !== '') {
                $endRaw = str_replace('T', ' ', $endRaw);
                if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $endRaw)) {
                    $endRaw .= ':00';
                }
            }
            $stmt->execute(['ptn_flash_end_at', $endRaw, $endRaw]);
            $stmt->execute(['ptn_flash_product_ids', trim((string) ($_POST['ptn_flash_product_ids'] ?? '')), trim((string) ($_POST['ptn_flash_product_ids'] ?? ''))]);
            $message = trim($uploadAppendMsg ?? '') !== ''
                ? ($uploadAppendMsg . ' · บันทึกแล้ว')
                : 'บันทึก Flash Sale / Custom HTML หน้า PTN แล้ว';
        } elseif ($action === 'add_product') {
            $pid = (int) ($_POST['product_id'] ?? 0);
            if ($pid < 1) {
                $message = 'Enter a valid product ID.';
            } else {
                $chk = $pdo->prepare('SELECT id FROM products WHERE id = ? AND is_active = 1');
                $chk->execute([$pid]);
                if (!$chk->fetch()) {
                    $message = 'Product not found or inactive.';
                } else {
                    try {
                        $mxSt = $pdo->prepare('SELECT COALESCE(MAX(sort_order),0) FROM branch_menu_items WHERE branch_code = ?');
                        $mxSt->execute([$branch]);
                        $mx = (int) $mxSt->fetchColumn();
                        $ins = $pdo->prepare('INSERT INTO branch_menu_items (branch_code, product_id, sort_order, is_active) VALUES (?,?,?,1)
                            ON DUPLICATE KEY UPDATE is_active = 1, sort_order = VALUES(sort_order)');
                        $ins->execute([$branch, $pid, $mx + 1]);
                        $message = 'Product added to PTN menu.';
                    } catch (Throwable $e) {
                        $message = 'Database error — run database_branch_ptn.sql if this table is missing.';
                    }
                }
            }
        } elseif ($action === 'remove' && isset($_POST['item_id'])) {
            $iid = (int) $_POST['item_id'];
            try {
                $pdo->prepare('DELETE FROM branch_menu_items WHERE id = ? AND branch_code = ?')->execute([$iid, $branch]);
                $message = 'Removed from menu.';
            } catch (Throwable $e) {
                $message = 'Remove failed.';
            }
        } elseif ($action === 'save_order') {
            $orders = $_POST['sort'] ?? [];
            if (is_array($orders)) {
                try {
                    $u = $pdo->prepare('UPDATE branch_menu_items SET sort_order = ? WHERE id = ? AND branch_code = ?');
                    foreach ($orders as $id => $ord) {
                        $u->execute([(int) $ord, (int) $id, $branch]);
                    }
                    $message = 'Order updated.';
                } catch (Throwable $e) {
                    $message = 'Save failed.';
                }
            }
        }
    }
}

$ptnFee = trim(setting('ptn_shipping_cost', '0'));
$menuRows = [];
try {
    $st = $pdo->prepare(
        'SELECT bmi.id, bmi.sort_order, bmi.product_id, p.name, p.price, p.stock, p.image, p.slug
         FROM branch_menu_items bmi INNER JOIN products p ON p.id = bmi.product_id
         WHERE bmi.branch_code = ? AND bmi.is_active = 1
         ORDER BY bmi.sort_order ASC, p.name ASC'
    );
    $st->execute([$branch]);
    $menuRows = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $menuRows = [];
}

$ptnUrl = branchPtnStorefrontUrl();

$flashProductIdPreview = [];
try {
    $fidList = ptn_parse_flash_product_ids((string) ($pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'ptn_flash_product_ids'")->fetchColumn() ?: ''));
    if ($fidList !== []) {
        $ph = implode(',', array_fill(0, count($fidList), '?'));
        $fieldInts = implode(',', array_map('intval', $fidList));
        $pst = $pdo->prepare("SELECT id, name FROM products WHERE id IN ($ph) ORDER BY FIELD(id, $fieldInts)");
        $pst->execute($fidList);
        $flashProductIdPreview = $pst->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $flashProductIdPreview = [];
}

$allSettings = [];
foreach ($pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $allSettings[$r['setting_key']] = $r['setting_value'];
}

/** Settings row for forms (HTML-escaped). */
function branchMenuS(string $key, string $default = ''): string {
    global $allSettings;

    return htmlspecialchars((string) ($allSettings[$key] ?? $default), ENT_QUOTES, 'UTF-8');
}
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<div class="max-w-4xl">
    <div class="flex items-start justify-between gap-4 mb-6">
        <div>
            <h1 class="font-bold text-gray-800 text-xl flex items-center gap-2"><i class="fas fa-qrcode text-brand-600"></i> PTN — Pratunam QR menu</h1>
            <p class="text-sm text-gray-500 mt-1">จัดรายการสินค้าที่ลูกค้าแสกน QR แล้วเห็นในหน้า PTN (~30 รายการแนะนำ)</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6 space-y-2">
        <div class="text-xs font-semibold text-gray-500 uppercase">ลิงก์สำหรับ QR</div>
        <div class="flex flex-wrap items-center gap-2">
            <code class="text-sm bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 break-all flex-1 min-w-[200px]"><?= htmlspecialchars($ptnUrl, ENT_QUOTES, 'UTF-8') ?></code>
            <a href="<?= htmlspecialchars($ptnUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-600 text-white text-sm font-medium hover:bg-brand-700">
                <i class="fas fa-external-link-alt"></i> เปิดหน้า PTN
            </a>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-gradient-to-br from-slate-900 via-purple-900/90 to-brand-900 rounded-xl border border-white/10 shadow-lg p-6 mb-6 text-white">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_ptn_hero">
        <h2 class="font-bold text-lg mb-1 flex items-center gap-2"><i class="fas fa-panorama text-amber-300"></i> หน้า PTN — Hero / Banner</h2>
        <p class="text-xs text-white/70 mb-4">ปรับได้แยกจากแบนเนอร์หน้าแรก · แนะนำรูปแนวนอน 1920×630 px (JPG/PNG/WebP ไม่เกิน 2.5 MB)</p>
        <div class="grid md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-white/80 mb-1">แท็กด้านบน (เช่น PTN Sale)</label>
                <input type="text" name="ptn_page_promo_tag" value="<?= branchMenuS('ptn_page_promo_tag') ?>"
                    class="w-full border border-white/20 rounded-lg px-3 py-2 text-sm bg-white/10 text-white placeholder-white/40 focus:ring-2 focus:ring-amber-400/50">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-white/80 mb-1">หัวข้อหลัก</label>
                <input type="text" name="ptn_page_banner_title" value="<?= branchMenuS('ptn_page_banner_title') ?>"
                    class="w-full border border-white/20 rounded-lg px-3 py-2 text-sm bg-white/10 text-white placeholder-white/40 focus:ring-2 focus:ring-amber-400/50" placeholder="ว่างได้ = ใช้ข้อความดีฟอลต์หน้าร้าน">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-white/80 mb-1">คำอธิบายย่อย</label>
                <input type="text" name="ptn_page_banner_subtitle" value="<?= branchMenuS('ptn_page_banner_subtitle') ?>"
                    class="w-full border border-white/20 rounded-lg px-3 py-2 text-sm bg-white/10 text-white placeholder-white/40 focus:ring-2 focus:ring-amber-400/50">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-white/80 mb-1">URL รูปแบนเนอร์ (หรือเว้นว่างแล้วอัปโหลดด้านล่าง)</label>
                <input type="text" name="ptn_page_banner_url" value="<?= branchMenuS('ptn_page_banner_url') ?>"
                    class="w-full border border-white/20 rounded-lg px-3 py-2 text-sm bg-white/10 text-white font-mono text-xs placeholder-white/40 focus:ring-2 focus:ring-amber-400/50" placeholder="assets/uploads/site/ptn-hero.jpg หรือ https://...">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-white/80 mb-1">อัปโหลดรูป Hero</label>
                <input type="file" name="ptn_hero_upload" accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-sm text-white/90 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-amber-500 file:text-slate-900 file:font-semibold hover:file:bg-amber-400">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-white/80 mb-1">สไลด์หลายรูป (บรรทัดละ 1 URL หรือ path — ถ้ามี 2 รูปขึ้นไปจะเป็นสไลด์อัตโนมัติ)</label>
                <textarea name="ptn_page_banner_slides" rows="4" placeholder="assets/uploads/site/banner1.jpg&#10;https://example.com/banner2.webp"
                    class="w-full border border-white/20 rounded-lg px-3 py-2 text-sm bg-white/10 text-white placeholder-white/35 focus:ring-2 focus:ring-amber-400/50 font-mono text-xs"><?= htmlspecialchars(branchMenuS('ptn_page_banner_slides'), ENT_QUOTES, 'UTF-8') ?></textarea>
                <p class="text-[11px] text-white/55 mt-1">เว้นว่าง = ใช้แค่ URL/อัปโหลดด้านบน · รูปเดียวในช่องนี้ก็ใช้เป็นแบนเนอร์เดียวได้</p>
            </div>
            <div class="md:col-span-2 border-t border-white/15 pt-4 mt-2">
                <label class="block text-xs font-medium text-white/80 mb-1"><i class="fas fa-images text-amber-300 mr-1"></i> แบนเนอร์สไลด์ — ระหว่าง Flash กับรายการสินค้า (Campaign)</label>
                <textarea name="ptn_mid_banner_slides" rows="3" placeholder="assets/uploads/site/promo1.jpg&#10;assets/uploads/site/promo2.jpg"
                    class="w-full border border-white/20 rounded-lg px-3 py-2 text-sm bg-white/10 text-white placeholder-white/35 focus:ring-2 focus:ring-amber-400/50 font-mono text-xs"><?= branchMenuS('ptn_mid_banner_slides') ?></textarea>
                <p class="text-[11px] text-white/55 mt-1">บรรทัดละ 1 path หรือ URL · 2 รูปขึ้นไป = สไลด์อัตโนมัติ · เว้นว่าง = ไม่แสดงแถบนี้</p>
            </div>
        </div>
        <button type="submit" class="mt-4 w-full sm:w-auto px-6 py-2.5 rounded-xl bg-amber-400 text-slate-900 font-bold text-sm hover:bg-amber-300 transition">บันทึกแบนเนอร์ PTN</button>
    </form>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6 space-y-4">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_ptn_content">
        <h2 class="font-bold text-gray-800 text-lg flex items-center gap-2"><i class="fas fa-bolt text-amber-500"></i> Flash Sale + บล็อก HTML (หน้า PTN)</h2>
        <p class="text-xs text-gray-500">แสดงใต้ Hero · ใช้ HTML ได้ (เช่น <code class="bg-gray-100 px-1 rounded">&lt;img src="..." alt=""&gt;</code>) — ระบบจะตัด <code class="bg-gray-100 px-1 rounded">&lt;script&gt;</code> ออก</p>
        <div class="flex items-center gap-2">
            <input type="checkbox" name="ptn_flash_enabled" value="1" id="ptn_flash_enabled" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500" <?= (trim($allSettings['ptn_flash_enabled'] ?? '') === '1') ? 'checked' : '' ?>>
            <label for="ptn_flash_enabled" class="text-sm font-medium text-gray-700">เปิดแถบ Flash Sale (โดดเด่น)</label>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">หัวข้อ Flash Sale</label>
                <input type="text" name="ptn_flash_title" value="<?= branchMenuS('ptn_flash_title') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="เช่น ลดพิเศษ วันนี้เท่านั้น">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">คำอธิบายย่อย (ถ้ามี)</label>
                <input type="text" name="ptn_flash_subtitle" value="<?= branchMenuS('ptn_flash_subtitle') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="รายละเอียดสั้นๆ">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-gray-600 mb-1">นับถอยหลังถึง (เวลาสิ้นสุด — ตามเครื่องเซิร์ฟเวอร์)</label>
                <input type="datetime-local" name="ptn_flash_end_at" value="<?= htmlspecialchars(ptn_datetime_local_input_value((string) ($allSettings['ptn_flash_end_at'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full max-w-md border border-gray-200 rounded-lg px-3 py-2 text-sm">
                <p class="text-[11px] text-gray-400 mt-1">เว้นว่าง = ไม่แสดงตัวนับถอยหลัง (ยังโชว์แถบ Flash ได้)</p>
            </div>
            <div class="sm:col-span-2 rounded-lg border border-brand-100 bg-brand-50/60 p-4 space-y-2">
                <label class="block text-xs font-semibold text-gray-800 mb-1"><i class="fas fa-shopping-bag text-brand-600 mr-1"></i> สินค้าในแถบ Flash (เลือกเอง)</label>
                <textarea name="ptn_flash_product_ids" rows="4" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono text-xs" placeholder="พิมพ์ Product ID คั่นด้วยจุลภาคหรือขึ้นบรรทัดใหม่ เช่น&#10;12&#10;34&#10;56"><?= branchMenuS('ptn_flash_product_ids') ?></textarea>
                <p class="text-[11px] text-gray-600">ลำดับบนหน้าเว็บตามที่พิมพ์ · ดูรหัสสินค้าได้จากเมนู <strong>Products</strong> ในแอดมิน</p>
                <?php if (!empty($flashProductIdPreview)): ?>
                <ul class="text-xs text-gray-700 space-y-1 border-t border-brand-100/80 pt-2 mt-1">
                    <?php foreach ($flashProductIdPreview as $fp): ?>
                    <li><span class="font-mono font-bold text-brand-600"><?= (int) $fp['id'] ?></span> — <?= htmlspecialchars((string) $fp['name'], ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
        <div class="rounded-lg border border-amber-200 bg-amber-50/80 p-4 space-y-2">
            <label class="block text-xs font-semibold text-amber-900 mb-1"><i class="fas fa-image text-amber-600 mr-1"></i> อัปโหลดรูปสำหรับบล็อกนี้ (ไม่ต้องหา path เอง)</label>
            <input type="file" name="ptn_custom_html_upload" accept="image/jpeg,image/png,image/webp"
                class="block w-full text-sm text-gray-700 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-amber-500 file:text-white file:font-semibold hover:file:bg-amber-600">
            <div class="flex items-start gap-2">
                <input type="checkbox" name="ptn_custom_html_no_append" value="1" id="ptn_custom_html_no_append" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500 mt-0.5">
                <label for="ptn_custom_html_no_append" class="text-xs text-gray-600 leading-snug">อัปโหลดอย่างเดียว — ไม่แทรกรูปในกล่องด้านล่าง (ใช้เมื่ออยากวาง HTML เอง)</label>
            </div>
            <p class="text-[11px] text-amber-900/80">JPG / PNG / WebP ไม่เกิน 2.5 MB · กดบันทึกด้านล่างเพื่ออัปโหลดและบันทึก — ระบบจะแทรกแท็กรูปให้อัตโนมัติ (ยกเว้นติ๊กช่องด้านบน)</p>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Custom HTML (รูป / แบนเนอร์เพิ่ม)</label>
            <textarea name="ptn_custom_html" id="ptn_custom_html" rows="8" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono text-xs" placeholder='<div class="text-center"><img src="https://..." alt="Promo" class="max-w-full rounded-xl" /></div>'><?php
                echo htmlspecialchars((string) ($allSettings['ptn_custom_html'] ?? ''), ENT_QUOTES, 'UTF-8');
?></textarea>
            <details class="mt-2 text-xs text-gray-500">
                <summary class="cursor-pointer font-medium text-gray-600 hover:text-brand-600">ตัวอย่าง HTML คัดลอกได้</summary>
                <pre class="mt-2 p-3 bg-gray-50 border border-gray-200 rounded-lg overflow-x-auto text-[11px] leading-relaxed whitespace-pre-wrap">&lt;div class="text-center my-3"&gt;
  &lt;p class="text-amber-100/90 text-sm mb-2"&gt;โปรโมชัน&lt;/p&gt;
  &lt;img src="assets/uploads/site/ชื่อไฟล์.jpg" alt="" loading="lazy" class="max-w-full rounded-xl mx-auto" /&gt;
&lt;/div&gt;</pre>
            </details>
        </div>
        <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-600 text-white font-semibold text-sm hover:bg-brand-700 transition">บันทึก Flash / HTML</button>
    </form>

    <form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_ptn_shipping">
        <label class="block text-sm font-medium text-gray-700 mb-1">ค่าส่งโซนประตูน้ำ (บาท)</label>
        <div class="flex flex-wrap items-end gap-3">
            <input type="number" name="ptn_shipping_cost" value="<?= htmlspecialchars($ptnFee, ENT_QUOTES, 'UTF-8') ?>" min="0" step="1"
                class="w-32 border border-gray-200 rounded-lg px-3 py-2 text-sm">
            <button type="submit" class="px-4 py-2 rounded-lg bg-gray-800 text-white text-sm font-medium hover:bg-gray-900">บันทึกค่าส่ง</button>
        </div>
        <p class="text-xs text-gray-400 mt-2">ใช้ในหน้าเช็คเอาท์ PTN (ค่าเริ่มต้น 0 = ส่งฟรีในโซน)</p>
    </form>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
        <h2 class="font-bold text-gray-800 text-sm mb-3">เพิ่มสินค้าในเมนู</h2>
        <form method="POST" class="flex flex-wrap items-end gap-3">
            <?php csrf_field(); ?>
            <input type="hidden" name="form_action" value="add_product">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Product ID</label>
                <input type="number" name="product_id" min="1" required placeholder="e.g. 12"
                    class="border border-gray-200 rounded-lg px-3 py-2 text-sm w-40">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-brand-600 text-white text-sm font-medium hover:bg-brand-700">เพิ่ม</button>
        </form>
    </div>

    <form method="POST" id="branchMenuSortForm" class="hidden">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_order">
    </form>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-bold text-gray-800 text-sm">สินค้าในเมนู PTN (<?= count($menuRows) ?>)</h2>
            <?php if (!empty($menuRows)): ?>
            <button type="submit" form="branchMenuSortForm" class="text-sm text-brand-600 font-medium hover:underline"><i class="fas fa-sort mr-1"></i> บันทึกลำดับ</button>
            <?php endif; ?>
        </div>
        <?php if (empty($menuRows)): ?>
        <div class="p-8 text-center text-gray-500 text-sm">ยังไม่มีสินค้า — เพิ่ม Product ID ด้านบน หรือรัน <code class="bg-gray-100 px-1 rounded">database_branch_ptn.sql</code> ถ้ายังไม่มีตาราง</div>
        <?php else: ?>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-4 py-2 w-20">ลำดับ</th>
                    <th class="px-4 py-2">สินค้า</th>
                    <th class="px-4 py-2">ราคา</th>
                    <th class="px-4 py-2 w-24"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($menuRows as $row): ?>
                <tr>
                    <td class="px-4 py-2">
                        <input type="number" form="branchMenuSortForm" name="sort[<?= (int) $row['id'] ?>]" value="<?= (int) $row['sort_order'] ?>"
                            class="w-16 border border-gray-200 rounded px-2 py-1 text-sm">
                    </td>
                    <td class="px-4 py-2">
                        <div class="font-medium text-gray-800"><?= htmlspecialchars($row['name']) ?></div>
                        <div class="text-xs text-gray-400">ID <?= (int) $row['product_id'] ?> · <?= htmlspecialchars($row['slug'] ?? '') ?></div>
                    </td>
                    <td class="px-4 py-2">฿<?= number_format((float) $row['price']) ?></td>
                    <td class="px-4 py-2 text-right">
                        <form method="POST" class="inline" onsubmit="return confirm('Remove from PTN menu?');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="remove">
                            <input type="hidden" name="item_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" class="text-red-500 hover:text-red-700 text-xs"><i class="fas fa-times"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
