<?php
$pageTitle = 'Upload Products (ERP)';
require_once __DIR__ . '/includes/header.php';

require_once dirname(__DIR__) . '/includes/ProductErpImporter.php';

$uploadDir = dirname(__DIR__) . '/assets/uploads/erp_products/';
$maxBytes = 25 * 1024 * 1024;

$flashOk = '';
$flashErr = '';

$categories = [];
try {
    $categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $categories = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_erp_products'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $flashErr = 'Security check failed. Please refresh and try again.';
    } elseif (!ProductErpImporter::vendorLoaded()) {
        $flashErr = 'PhpSpreadsheet not installed. Run: composer install in project root.';
    } elseif (empty($categories)) {
        $flashErr = 'No categories found. Create a category first.';
    } else {
        $defaultCat = (int) ($_POST['default_category_id'] ?? 0);
        $validCat = false;
        foreach ($categories as $c) {
            if ((int) $c['id'] === $defaultCat) {
                $validCat = true;
                break;
            }
        }
        if (!$validCat) {
            $flashErr = 'Please select a default category.';
        } elseif (empty($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
            $flashErr = 'Please choose a valid .xlsx file.';
        } else {
            $f = $_FILES['excel_file'];
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if ($ext !== 'xlsx') {
                $flashErr = 'Only .xlsx files are allowed.';
            } elseif ($f['size'] > $maxBytes) {
                $flashErr = 'File too large (max 25MB).';
            } else {
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $safeName = 'erp_products_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.xlsx';
                $fullPath = $uploadDir . $safeName;
                if (!move_uploaded_file($f['tmp_name'], $fullPath)) {
                    $flashErr = 'Could not save uploaded file.';
                } else {
                    $batchId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                        random_int(0, 0xffff), random_int(0, 0xffff),
                        random_int(0, 0xffff),
                        random_int(0, 0x0fff) | 0x4000,
                        random_int(0, 0x3fff) | 0x8000,
                        random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
                    );
                    $adminId = (int) ($_SESSION['admin_id'] ?? 0);
                    $autoCat = !empty($_POST['auto_category']);
                    $defaultStock = max(0, (int) ($_POST['default_stock'] ?? 999));

                    $importer = new ProductErpImporter($pdo);
                    try {
                        $res = $importer->import($fullPath, $defaultCat, $autoCat, $defaultStock);
                        $msg = 'ประมวลผล ' . (int) $res['rows_ok'] . ' แถว (สินค้าใหม่หรืออัปเดตตามรหัส Code). ข้าม: ' . (int) $res['skipped'] . '.';
                        if (!empty($res['errors'])) {
                            $msg .= ' หมายเหตุ: ' . implode('; ', array_slice($res['errors'], 0, 8));
                        }
                        try {
                            $log = $pdo->prepare('INSERT INTO upload_logs (filename, file_type, status, message, rows_imported, import_batch_id, uploaded_by) VALUES (?,?,?,?,?,?,?)');
                            $log->execute([
                                $safeName,
                                'products',
                                'success',
                                $msg,
                                (int) $res['rows_ok'],
                                $batchId,
                                $adminId > 0 ? $adminId : null,
                            ]);
                        } catch (Throwable $logEx) {
                            $msg .= ' (อัปโหลดสำเร็จแต่บันทึก log ไม่ได้ — รัน database_products_erp_import.sql และตรวจ ENUM upload_logs)';
                        }
                        $flashOk = $msg;
                    } catch (Throwable $e) {
                        try {
                            $log = $pdo->prepare('INSERT INTO upload_logs (filename, file_type, status, message, rows_imported, import_batch_id, uploaded_by) VALUES (?,?,?,?,?,?,?)');
                            $log->execute([
                                $safeName,
                                'products',
                                'error',
                                $e->getMessage(),
                                0,
                                $batchId,
                                $adminId > 0 ? $adminId : null,
                            ]);
                        } catch (Throwable $logEx) { /* ignore */ }
                        $flashErr = $e->getMessage();
                    }
                }
            }
        }
    }
}

$recentLogs = [];
try {
    $recentLogs = $pdo->query("SELECT * FROM upload_logs WHERE file_type = 'products' ORDER BY created_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $recentLogs = [];
}
?>

<?php if ($flashOk): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($flashOk) ?>', 'success'));</script>
<?php endif; ?>
<?php if ($flashErr): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($flashErr) ?>', 'error'));</script>
<?php endif; ?>

<div class="max-w-3xl mx-auto">
    <div class="mb-5 rounded-2xl p-4 border border-cyan-200 bg-gradient-to-br from-cyan-50 to-blue-50">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 bg-cyan-600 text-white rounded-xl flex items-center justify-center flex-shrink-0"><i class="fas fa-bolt"></i></div>
            <div class="flex-1">
                <div class="font-bold text-cyan-900 text-sm">มี ERP API แล้ว ไม่ต้องอัปโหลด Excel เอง</div>
                <p class="text-xs text-cyan-800 mt-1">ตั้งค่า ChangSiam ERP Webservice แล้วระบบจะดึงสินค้า + อัปเดตราคาให้อัตโนมัติ (cron + manual). Excel ด้านล่างยังใช้ได้สำหรับนำเข้าข้อมูลจากไฟล์ภายนอก</p>
                <a href="erp-status.php" class="inline-block mt-2 px-3 py-1.5 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold rounded-lg transition">
                    <i class="fas fa-arrow-right mr-1"></i> เปิด ERP Sync (แนะนำ)
                </a>
            </div>
        </div>
    </div>

    <div class="mb-6">
        <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center text-white shadow" style="background:#E60023"><i class="fas fa-boxes-packing"></i></span>
            อัปโหลดสินค้า ERP (.xlsx)
        </h2>
        <p class="text-sm text-gray-500 mt-1">รองรับหัวคอลัมน์แบบไฟล์ <code class="text-xs bg-gray-100 px-1 rounded">rp_product_detail…xlsx</code>: Code, Barcode, ชื่อสินค้า, หน่วย, ราคาทุน, ราคาขาย, Category, … — คอลัมน์ <strong>Code</strong> (เช่น RT…, SV…, TS…, PM…) เก็บเป็น <code class="text-xs bg-gray-100 px-1 rounded">erp_sku</code> สำหรับแสดงและกรองในหน้า Products</p>
        <?php if (!ProductErpImporter::vendorLoaded()): ?>
        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 text-amber-900 text-sm px-4 py-3">
            <strong>Setup:</strong> รัน <code class="bg-white px-1 rounded">composer install</code> ที่โฟลเดอร์โปรเจกต์ และรัน <code class="bg-white px-1 rounded">database_products_erp_import.sql</code> ใน phpMyAdmin
        </div>
        <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl border border-gray-100 shadow-lg p-6 space-y-6" id="uploadForm">
        <?php csrf_field(); ?>
        <input type="hidden" name="upload_erp_products" value="1">

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">หมวดหมู่เริ่มต้น</label>
                <select name="default_category_id" required class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm bg-white focus:ring-2 focus:ring-red-500/30 focus:border-[#E60023]">
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-gray-400 mt-1">ใช้เมื่อไม่เปิดสร้างหมวดอัตโนมัติ หรือแถวไม่มี Category</p>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">สต็อกเริ่มต้น (สินค้าใหม่)</label>
                <input type="number" name="default_stock" value="999" min="0" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-red-500/30 focus:border-[#E60023]">
                <p class="text-xs text-gray-400 mt-1">ไม่อัปเดตสต็อกเมื่อ Code ซ้ำ (รีดจาก ERP)</p>
            </div>
        </div>

        <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700">
            <input type="checkbox" name="auto_category" value="1" class="rounded border-gray-300 text-[#E60023] focus:ring-[#E60023]">
            <span>สร้าง/จับคู่หมวดหมู่จากคอลัมน์ <strong>Category</strong> อัตโนมัติ (ชื่อเดียวกันใช้ id เดียวกัน)</span>
        </label>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">ไฟล์ Excel (.xlsx)</label>
            <div id="dropZone" class="border-2 border-dashed border-gray-300 rounded-2xl p-8 text-center cursor-pointer hover:border-[#E60023] hover:bg-red-50/30 transition-colors">
                <input type="file" name="excel_file" id="excel_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="hidden" required>
                <div id="dropInner">
                    <i class="fas fa-cloud-arrow-up text-4xl text-gray-300 mb-3"></i>
                    <p class="text-gray-600 font-medium">ลากวาง หรือ <span class="text-[#E60023] font-bold">เลือกไฟล์</span></p>
                    <p class="text-xs text-gray-400 mt-2">สูงสุด 25MB · แถวแรก = หัวคอลัมน์</p>
                </div>
                <div id="fileInfo" class="hidden text-left">
                    <p class="font-semibold text-gray-800" id="fileName"></p>
                    <p class="text-sm text-gray-500" id="fileSize"></p>
                </div>
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-xl font-bold text-white shadow-lg transition hover:opacity-95" style="background:#E60023">
            <i class="fas fa-upload mr-2"></i> อัปโหลดและนำเข้าสินค้า
        </button>
    </form>

    <div class="mt-8 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2"><i class="fas fa-history text-gray-400"></i> ประวัติอัปโหลดสินค้า</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="text-left px-4 py-2">เวลา</th>
                        <th class="text-left px-4 py-2">ไฟล์</th>
                        <th class="text-center px-4 py-2">สถานะ</th>
                        <th class="text-right px-4 py-2">แถว</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($recentLogs)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">ยังไม่มี log</td></tr>
                    <?php else: foreach ($recentLogs as $lg): ?>
                    <tr class="hover:bg-gray-50/80">
                        <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap"><?= htmlspecialchars($lg['created_at']) ?></td>
                        <td class="px-4 py-2.5 font-mono text-xs"><?= htmlspecialchars($lg['filename']) ?></td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-full <?= $lg['status'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>"><?= htmlspecialchars($lg['status']) ?></span>
                        </td>
                        <td class="px-4 py-2.5 text-right"><?= (int) $lg['rows_imported'] ?></td>
                    </tr>
                    <?php if (!empty($lg['message']) && $lg['status'] === 'error'): ?>
                    <tr><td colspan="4" class="px-4 pb-2 text-xs text-red-600"><?= htmlspecialchars($lg['message']) ?></td></tr>
                    <?php endif; ?>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    const dz = document.getElementById('dropZone');
    const input = document.getElementById('excel_file');
    const inner = document.getElementById('dropInner');
    const info = document.getElementById('fileInfo');
    const nameEl = document.getElementById('fileName');
    const sizeEl = document.getElementById('fileSize');
    function showFile(f) {
        if (!f || !f.name.endsWith('.xlsx')) { alert('เลือกไฟล์ .xlsx'); return; }
        const dt = new DataTransfer();
        dt.items.add(f);
        input.files = dt.files;
        inner.classList.add('hidden');
        info.classList.remove('hidden');
        nameEl.textContent = f.name;
        sizeEl.textContent = (f.size / 1024 / 1024).toFixed(2) + ' MB';
    }
    dz.addEventListener('click', () => input.click());
    input.addEventListener('change', () => { if (input.files[0]) showFile(input.files[0]); });
    dz.addEventListener('dragover', e => { e.preventDefault(); dz.classList.add('border-[#E60023]','bg-red-50/40'); });
    dz.addEventListener('dragleave', () => dz.classList.remove('border-[#E60023]','bg-red-50/40'));
    dz.addEventListener('drop', e => {
        e.preventDefault();
        dz.classList.remove('border-[#E60023]','bg-red-50/40');
        if (e.dataTransfer.files[0]) showFile(e.dataTransfer.files[0]);
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
