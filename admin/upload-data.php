<?php
$pageTitle = 'Upload Data';
require_once __DIR__ . '/includes/header.php';

require_once dirname(__DIR__) . '/includes/AnalyticsExcelImporter.php';

$uploadDir = dirname(__DIR__) . '/assets/uploads/analytics/';
$uploadWeb = '/project2/assets/uploads/analytics/';
$maxBytes = 25 * 1024 * 1024;

$flashOk = '';
$flashErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_excel'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $flashErr = 'Security check failed. Please refresh and try again.';
    } elseif (!AnalyticsExcelImporter::vendorLoaded()) {
        $flashErr = 'PhpSpreadsheet not installed. Run: composer install in project root.';
    } else {
        $type = $_POST['file_type'] ?? '';
        // Campaign upload is deprecated — Review Campaign Dashboard now owns campaign analytics.
        if (!in_array($type, ['sales'], true)) {
            $flashErr = 'Invalid file type selection.';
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
                $safeName = 'upload_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.xlsx';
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
                    $importer = new AnalyticsExcelImporter($pdo);
                    try {
                        $res = $importer->importSales($fullPath, $batchId);
                        $msg = 'Imported ' . (int) $res['rows'] . ' row(s). Skipped: ' . (int) $res['skipped'] . '.';
                        if (!empty($res['errors'])) {
                            $msg .= ' Notes: ' . implode('; ', array_slice($res['errors'], 0, 5));
                        }
                        try {
                            $log = $pdo->prepare('INSERT INTO upload_logs (filename, file_type, status, message, rows_imported, import_batch_id, uploaded_by) VALUES (?,?,?,?,?,?,?)');
                            $log->execute([
                                $safeName,
                                $type,
                                'success',
                                $msg,
                                (int) $res['rows'],
                                $batchId,
                                $adminId > 0 ? $adminId : null,
                            ]);
                        } catch (Throwable $logEx) {
                            $msg .= ' (upload_logs table missing — run database_analytics.sql)';
                        }
                        $flashOk = $msg;
                    } catch (Throwable $e) {
                        try {
                            $log = $pdo->prepare('INSERT INTO upload_logs (filename, file_type, status, message, rows_imported, import_batch_id, uploaded_by) VALUES (?,?,?,?,?,?,?)');
                            $log->execute([
                                $safeName,
                                $type,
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
    $recentLogs = $pdo->query('SELECT * FROM upload_logs ORDER BY created_at DESC LIMIT 25')->fetchAll(PDO::FETCH_ASSOC);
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
    <?php $erpReady = trim((string) setting('erp_api_base_url', '')) !== ''; ?>
    <?php if ($erpReady): ?>
    <div class="mb-5 rounded-2xl p-4 border border-emerald-200 bg-gradient-to-br from-emerald-50 to-cyan-50">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 bg-emerald-600 text-white rounded-xl flex items-center justify-center flex-shrink-0"><i class="fas fa-tower-cell"></i></div>
            <div class="flex-1">
                <div class="font-bold text-emerald-900 text-sm">ERP Sales Sync available — แนะนำให้ใช้แทน Excel</div>
                <p class="text-xs text-emerald-800 mt-1">เชื่อมตรงกับ ChangSiam ERP แล้วระบบจะดึงบิลขายจริงเข้า <code>sales_data</code> ให้อัตโนมัติ ทุก 30 นาที — ไม่ต้อง export Excel เอง</p>
                <a href="erp-sales-sync.php" class="inline-block mt-2 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition">
                    <i class="fas fa-arrow-right mr-1"></i> เปิดหน้า ERP Sales Sync
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="mb-6">
        <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center text-white shadow" style="background:#E60023"><i class="fas fa-file-excel"></i></span>
            Upload Sales (Excel fallback)
        </h2>
        <p class="text-sm text-gray-500 mt-1">Manual <code class="text-xs bg-gray-100 px-1 rounded">.xlsx</code> import — used for historical / one-off data. The default path is now ERP API sync.</p>
        <?php if (!AnalyticsExcelImporter::vendorLoaded()): ?>
        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 text-amber-900 text-sm px-4 py-3">
            <strong>Setup:</strong> Open terminal in <code class="bg-white px-1 rounded">project2</code> and run <code class="bg-white px-1 rounded">composer install</code>, then import <code class="bg-white px-1 rounded">database_analytics.sql</code> in phpMyAdmin.
        </div>
        <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl border border-gray-100 shadow-lg p-6 space-y-6" id="uploadForm">
        <?php csrf_field(); ?>
        <input type="hidden" name="upload_excel" value="1">

        <input type="hidden" name="file_type" value="sales">
        <div class="rounded-xl bg-gray-50 border border-gray-100 px-4 py-3 text-xs text-gray-600">
            <i class="fas fa-circle-info text-gray-400 mr-1"></i> รับเฉพาะ <strong>Sales Report (รายงานการขายหน้าร้าน)</strong> — Campaign analytics ย้ายไปที่ <a href="review-campaign-dashboard.php" class="text-rose-600 hover:underline font-bold">Review Campaign Dashboard</a> ที่ผูกกับ ERP แล้ว
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">Excel file (.xlsx)</label>
            <div id="dropZone" class="border-2 border-dashed border-gray-300 rounded-2xl p-8 text-center cursor-pointer hover:border-[#E60023] hover:bg-red-50/30 transition-colors">
                <input type="file" name="excel_file" id="excel_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="hidden" required>
                <div id="dropInner">
                    <i class="fas fa-cloud-arrow-up text-4xl text-gray-300 mb-3"></i>
                    <p class="text-gray-600 font-medium">Drag & drop here or <span class="text-[#E60023] font-bold">browse</span></p>
                    <p class="text-xs text-gray-400 mt-2">Max 25MB · แถวแรก = หัวคอลัมน์ (รองรับภาษาไทย เช่น เลขที่บิล, วันที่ขาย, สาขา, …)</p>
                </div>
                <div id="fileInfo" class="hidden text-left">
                    <p class="font-semibold text-gray-800" id="fileName"></p>
                    <p class="text-sm text-gray-500" id="fileSize"></p>
                </div>
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-xl font-bold text-white shadow-lg transition hover:opacity-95" style="background:#E60023">
            <i class="fas fa-upload mr-2"></i> Upload &amp; Import
        </button>
    </form>

    <div class="mt-8 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2"><i class="fas fa-history text-gray-400"></i> Upload log</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="text-left px-4 py-2">Time</th>
                        <th class="text-left px-4 py-2">File</th>
                        <th class="text-left px-4 py-2">Type</th>
                        <th class="text-center px-4 py-2">Status</th>
                        <th class="text-right px-4 py-2">Rows</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($recentLogs)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No logs yet — run database_analytics.sql if table missing.</td></tr>
                    <?php else: foreach ($recentLogs as $lg): ?>
                    <tr class="hover:bg-gray-50/80">
                        <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap"><?= htmlspecialchars($lg['created_at']) ?></td>
                        <td class="px-4 py-2.5 font-mono text-xs"><?= htmlspecialchars($lg['filename']) ?></td>
                        <td class="px-4 py-2.5"><?= $lg['file_type'] === 'sales' ? 'Sales' : ($lg['file_type'] === 'products' ? 'Products' : 'Campaign') ?></td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-full <?= $lg['status'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>"><?= htmlspecialchars($lg['status']) ?></span>
                        </td>
                        <td class="px-4 py-2.5 text-right"><?= (int) $lg['rows_imported'] ?></td>
                    </tr>
                    <?php if (!empty($lg['message']) && $lg['status'] === 'error'): ?>
                    <tr><td colspan="5" class="px-4 pb-2 text-xs text-red-600"><?= htmlspecialchars($lg['message']) ?></td></tr>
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
        if (!f || !f.name.endsWith('.xlsx')) { alert('Please select a .xlsx file'); return; }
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
