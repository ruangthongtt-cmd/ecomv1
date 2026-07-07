<?php
/**
 * admin/promotions.php — Promotion designer with LIVE eligibility preview.
 *
 * Layout:
 *   ┌──── Form (sticky) ────┐ ┌──────── Live Preview (AJAX) ───────┐
 *   │ name / price / items  │ │ price/ชิ้น · GP slider summary       │
 *   │ GP slider · dates     │ │ Eligible products (sorted GP desc)  │
 *   │ [Save]                │ │ Color-coded: pass / border / fail   │
 *   └───────────────────────┘ └─────────────────────────────────────┘
 *   ┌──── Existing promotions list (below) ───────────────────────────┐
 *
 * On Save → POST → INSERT into promotions + run engine->analyze() →
 * redirect to promotion-products.php for fine-tuning (confirm / exclude).
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/promotion_engine.php';

$schemaReady = true;
try { $pdo->query('SELECT 1 FROM promotions LIMIT 1'); }
catch (Throwable $e) { $schemaReady = false; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $schemaReady) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $_SESSION['promo_flash'] = ['type' => 'error', 'msg' => 'Security check failed.'];
    } else {
        $action = (string) ($_POST['form_action'] ?? '');
        $engine = new PromotionEngine($pdo);

        if ($action === 'create') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $price = max(1, (float) ($_POST['promo_price'] ?? 100));
            $items = max(1, (int) ($_POST['items_per_deal'] ?? 3));
            $minGp = max(0, min(100, (float) ($_POST['min_gp_percent'] ?? 20)));
            $from = (string) ($_POST['start_date'] ?? '');
            $to = (string) ($_POST['end_date'] ?? '');
            $desc = trim((string) ($_POST['description'] ?? ''));
            if ($name === '') {
                $_SESSION['promo_flash'] = ['type' => 'error', 'msg' => 'ชื่อโปรโมชั่นห้ามว่าง'];
            } else {
                $pdo->prepare("INSERT INTO promotions (name, promo_price, items_per_deal, min_gp_percent, start_date, end_date, description, status, created_by)
                               VALUES (?, ?, ?, ?, ?, ?, ?, 'draft', ?)")
                    ->execute([$name, $price, $items, $minGp, $from ?: null, $to ?: null, $desc, (int)($_SESSION['admin_id'] ?? 0)]);
                $newId = (int) $pdo->lastInsertId();
                @set_time_limit(180);
                try {
                    $engine->analyze($newId);
                    $_SESSION['promo_flash'] = ['type' => 'success', 'msg' => "สร้างโปร \"$name\" + วิเคราะห์สินค้าเรียบร้อย"];
                } catch (Throwable $e) {
                    $_SESSION['promo_flash'] = ['type' => 'warn', 'msg' => "สร้างโปรแล้ว แต่ analyze ล้มเหลว: " . $e->getMessage()];
                }
                header("Location: promotion-products.php?id=$newId");
                exit;
            }
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $price = max(1, (float) ($_POST['promo_price'] ?? 100));
            $items = max(1, (int) ($_POST['items_per_deal'] ?? 3));
            $minGp = max(0, min(100, (float) ($_POST['min_gp_percent'] ?? 20)));
            $from = (string) ($_POST['start_date'] ?? '');
            $to = (string) ($_POST['end_date'] ?? '');
            $desc = trim((string) ($_POST['description'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'draft');
            if (!in_array($status, ['draft','active','ended'], true)) $status = 'draft';
            $pdo->prepare("UPDATE promotions SET name=?, promo_price=?, items_per_deal=?, min_gp_percent=?, start_date=?, end_date=?, description=?, status=?, updated_at=NOW()
                           WHERE id=?")
                ->execute([$name, $price, $items, $minGp, $from ?: null, $to ?: null, $desc, $status, $id]);
            $_SESSION['promo_flash'] = ['type' => 'success', 'msg' => "อัปเดตแล้ว"];
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM promotion_products WHERE promotion_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM promotions WHERE id = ?")->execute([$id]);
            $_SESSION['promo_flash'] = ['type' => 'success', 'msg' => 'ลบโปรแล้ว'];
        }
    }
    header('Location: promotions.php');
    exit;
}

$pageTitle = 'Promotion Designer';
require_once __DIR__ . '/includes/header.php';

if (!$schemaReady) { ?>
    <div class="max-w-3xl mx-auto bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800">
        <h2 class="font-bold text-lg flex items-center gap-2"><i class="fas fa-database"></i> Migration needed</h2>
        <p class="mt-2 text-sm">Import <code class="px-2 py-0.5 bg-amber-100 rounded font-mono">database_promotions.sql</code> ใน phpMyAdmin ก่อน</p>
    </div>
    <?php require_once __DIR__ . '/includes/footer.php'; return;
}

$flash = $_SESSION['promo_flash'] ?? null;
unset($_SESSION['promo_flash']);

$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId > 0) {
    $st = $pdo->prepare("SELECT * FROM promotions WHERE id = ?");
    $st->execute([$editId]);
    $editRow = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$promotions = $pdo->query("SELECT p.*, COUNT(pp.id) AS total_products,
                             SUM(pp.status = 'confirmed') AS confirmed_products
                            FROM promotions p
                       LEFT JOIN promotion_products pp ON pp.promotion_id = p.id
                        GROUP BY p.id ORDER BY p.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

$statusColor = ['draft' => 'bg-gray-100 text-gray-600', 'active' => 'bg-emerald-100 text-emerald-700', 'ended' => 'bg-red-100 text-red-700'];
$statusLabel = ['draft' => 'Draft', 'active' => 'Active', 'ended' => 'Ended'];

$initPrice = (float) ($editRow['promo_price'] ?? 100);
$initItems = (int)   ($editRow['items_per_deal'] ?? 3);
$initMinGp = (float) ($editRow['min_gp_percent'] ?? 20);
?>

<?php if ($flash): ?>
<div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold
    <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200'
        : ($flash['type'] === 'warn' ? 'bg-amber-50 text-amber-800 border border-amber-200'
        : 'bg-red-50 text-red-800 border border-red-200') ?>">
    <?= htmlspecialchars((string) $flash['msg']) ?>
</div>
<?php endif; ?>

<!-- ──────────────── Designer (Form + Live Preview) ──────────────── -->
<div class="grid lg:grid-cols-5 gap-5 mb-8">

    <!-- Form col (2/5) -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 sticky top-4">
            <h2 class="font-bold text-gray-800 text-base mb-4 flex items-center gap-2">
                <i class="fas fa-<?= $editRow ? 'pen' : 'plus' ?> text-red-500"></i>
                <?= $editRow ? 'แก้ไขโปรโมชั่น' : 'ออกแบบโปรโมชั่นใหม่' ?>
            </h2>
            <form method="POST" class="space-y-4" id="promo-form">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="<?= $editRow ? 'update' : 'create' ?>">
                <?php if ($editRow): ?>
                <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
                <?php endif; ?>

                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">ชื่อโปรโมชั่น *</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars((string)($editRow['name'] ?? '')) ?>"
                        placeholder="เช่น 3 ชิ้น 100 บาท"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-red-400 focus:ring-1 focus:ring-red-300">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">ราคาโปร (฿)</label>
                        <input type="number" name="promo_price" id="f_price" min="1" step="1" required
                            value="<?= htmlspecialchars((string)$initPrice) ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm text-center font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">จำนวนชิ้น</label>
                        <input type="number" name="items_per_deal" id="f_items" min="1" max="100" required
                            value="<?= htmlspecialchars((string)$initItems) ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm text-center font-bold">
                    </div>
                </div>

                <div class="rounded-xl bg-gradient-to-r from-red-50 to-amber-50 border border-red-100 p-3 text-center">
                    <div class="text-[10px] uppercase font-bold text-gray-400">ราคาต่อชิ้น</div>
                    <div id="price-per-item" class="text-2xl font-black text-red-600 mt-1">฿<?= number_format($initPrice / max(1,$initItems), 2) ?></div>
                    <div class="text-xs text-gray-500 mt-1">= ราคาโปร ÷ จำนวนชิ้น</div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">
                        GP% ขั้นต่ำ <span class="normal-case text-gray-400">(สินค้าที่ต่ำกว่านี้จะไม่ผ่าน)</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="range" name="min_gp_percent" id="f_gp" min="0" max="80" step="1"
                            value="<?= (int)$initMinGp ?>" class="flex-1"
                            oninput="document.getElementById('gp-val').textContent=this.value">
                        <span class="w-14 text-center font-black text-red-600 text-lg" id="gp-val"><?= (int)$initMinGp ?></span>
                        <span class="text-gray-500 text-sm">%</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">เริ่ม</label>
                        <input type="date" name="start_date" value="<?= htmlspecialchars((string)($editRow['start_date'] ?? '')) ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">หมด</label>
                        <input type="date" name="end_date" value="<?= htmlspecialchars((string)($editRow['end_date'] ?? '')) ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">หมายเหตุ</label>
                    <textarea name="description" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars((string)($editRow['description'] ?? '')) ?></textarea>
                </div>

                <?php if ($editRow): ?>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">สถานะ</label>
                    <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">
                        <?php foreach ($statusLabel as $v => $l): ?>
                        <option value="<?= $v ?>" <?= ($editRow['status'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <button type="submit" id="save-btn" class="w-full py-2.5 rounded-xl text-white font-bold text-sm shadow" style="background:#E60023">
                    <i class="fas fa-<?= $editRow ? 'save' : 'rocket' ?> mr-1"></i>
                    <?= $editRow ? 'บันทึกการแก้ไข' : 'บันทึก + Analyze' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="promotions.php" class="block text-center text-sm text-gray-500 hover:text-gray-700">ยกเลิก</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Live preview col (3/5) -->
    <div class="lg:col-span-3">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">

            <!-- Header / KPIs -->
            <div class="px-5 py-4 border-b border-gray-100">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h3 class="font-bold text-gray-800 text-base flex items-center gap-2">
                            <i class="fas fa-bolt text-amber-500"></i> สินค้าที่ใช้โปรนี้ได้
                            <span id="prev-loading" class="hidden text-xs text-gray-400 font-normal">
                                <i class="fas fa-circle-notch fa-spin"></i> กำลังคำนวณ...
                            </span>
                        </h3>
                        <p class="text-xs text-gray-400 mt-0.5" id="prev-meta">ปรับฟอร์มทางซ้าย — รายการจะ refresh อัตโนมัติ</p>
                    </div>
                    <div class="flex gap-2 items-center">
                        <input type="text" id="prev-search" placeholder="ค้นชื่อสินค้า / SKU"
                            class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm w-48 focus:border-red-400">
                    </div>
                </div>

                <!-- Source / Filter bar -->
                <div class="bg-gray-50 rounded-xl border border-gray-100 p-3 mt-3 space-y-2">
                    <div class="flex flex-wrap gap-3 items-center text-xs">
                        <div class="flex items-center gap-1">
                            <span class="text-gray-500 font-bold mr-1">แหล่งต้นทุน:</span>
                            <label class="inline-flex items-center gap-1 cursor-pointer">
                                <input type="radio" name="src" id="src-ts" value="top_sellers" checked class="accent-red-600">
                                <span title="cost_per_unit จากการขายจริง (POS bills)">Top sellers</span>
                            </label>
                            <label class="inline-flex items-center gap-1 cursor-pointer ml-3">
                                <input type="radio" name="src" id="src-erp" value="erp_products" class="accent-red-600">
                                <span title="cost จาก catalog (purchase price)">ERP catalog</span>
                            </label>
                        </div>
                        <div class="flex items-center gap-1 src-ts-only">
                            <span class="text-gray-500 font-bold ml-2 mr-1">ช่วง:</span>
                            <select id="f-days" class="border border-gray-200 rounded-lg px-2 py-1 bg-white">
                                <option value="30">30 วัน</option>
                                <option value="90" selected>90 วัน</option>
                                <option value="180">180 วัน</option>
                                <option value="365">1 ปี</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="text-gray-500 font-bold ml-2 mr-1">ABC:</span>
                            <select id="f-abc" class="border border-gray-200 rounded-lg px-2 py-1 bg-white">
                                <option value="">ทั้งหมด</option>
                                <option value="A">A (ขายดี)</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D (ขายช้า)</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3 items-center text-xs">
                        <div class="flex items-center gap-1">
                            <span class="text-gray-500 font-bold mr-1">ราคาขาย ≥</span>
                            <input type="number" id="f-minprice" min="0" step="1" value="0" class="border border-gray-200 rounded-lg px-2 py-1 w-20 text-center">
                            <span class="text-gray-400">฿</span>
                        </div>
                        <label class="inline-flex items-center gap-1 cursor-pointer ml-2">
                            <input type="checkbox" id="f-raw" class="accent-red-600">
                            <span class="text-gray-600">รวมวัตถุดิบ</span>
                        </label>
                        <button type="button" id="prev-refresh" title="Re-fetch from ERP"
                            class="ml-auto px-3 py-1 rounded-lg text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200">
                            <i class="fas fa-rotate"></i> Refresh จาก ERP
                        </button>
                    </div>
                </div>

                <!-- Summary chips -->
                <div class="grid grid-cols-4 gap-2 mt-3">
                    <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-2.5 text-center">
                        <div class="text-[10px] uppercase font-bold text-emerald-600">Pass</div>
                        <div class="text-2xl font-black text-emerald-700 mt-0.5" id="cnt-pass">—</div>
                        <div class="text-[10px] text-emerald-500">GP ≥ min</div>
                    </div>
                    <div class="rounded-xl bg-amber-50 border border-amber-100 p-2.5 text-center">
                        <div class="text-[10px] uppercase font-bold text-amber-600">Border</div>
                        <div class="text-2xl font-black text-amber-700 mt-0.5" id="cnt-border">—</div>
                        <div class="text-[10px] text-amber-500">ใกล้เกณฑ์</div>
                    </div>
                    <div class="rounded-xl bg-red-50 border border-red-100 p-2.5 text-center">
                        <div class="text-[10px] uppercase font-bold text-red-600">Fail</div>
                        <div class="text-2xl font-black text-red-700 mt-0.5" id="cnt-fail">—</div>
                        <div class="text-[10px] text-red-500">ขาดทุน/ต่ำ</div>
                    </div>
                    <div class="rounded-xl bg-gray-50 border border-gray-100 p-2.5 text-center">
                        <div class="text-[10px] uppercase font-bold text-gray-500">รวม</div>
                        <div class="text-2xl font-black text-gray-700 mt-0.5" id="cnt-total">—</div>
                        <div class="text-[10px] text-gray-400" id="cnt-source">—</div>
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="px-5 py-2 border-b border-gray-50 bg-gray-50/40 flex gap-2 items-center text-xs">
                <span class="text-gray-500 font-bold mr-1">แสดง:</span>
                <button type="button" data-filter="pass" class="prev-tab px-2.5 py-1 rounded-full font-bold bg-emerald-100 text-emerald-700 ring-2 ring-emerald-300">
                    Pass
                </button>
                <button type="button" data-filter="border" class="prev-tab px-2.5 py-1 rounded-full font-bold bg-amber-50 text-amber-600 hover:bg-amber-100">
                    Border
                </button>
                <button type="button" data-filter="fail" class="prev-tab px-2.5 py-1 rounded-full font-bold bg-red-50 text-red-600 hover:bg-red-100">
                    Fail
                </button>
                <button type="button" data-filter="all" class="prev-tab px-2.5 py-1 rounded-full font-bold bg-gray-100 text-gray-600 hover:bg-gray-200">
                    ทั้งหมด
                </button>
                <div class="ml-auto text-gray-400">แสดงสูงสุด 200 รายการ</div>
            </div>

            <!-- Product table -->
            <div class="overflow-y-auto" style="max-height: 600px;">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase sticky top-0">
                        <tr>
                            <th class="px-3 py-2 text-left">สินค้า</th>
                            <th class="px-2 py-2 text-center w-10">ABC</th>
                            <th class="px-2 py-2 text-right">ขาย</th>
                            <th class="px-2 py-2 text-right">ต้นทุน</th>
                            <th class="px-2 py-2 text-right">ราคา</th>
                            <th class="px-2 py-2 text-center w-32">GP% (โปร)</th>
                            <th class="px-2 py-2 text-center w-16" title="GP% จากการขายจริง (ERP)">ERP</th>
                        </tr>
                    </thead>
                    <tbody id="prev-rows" class="divide-y divide-gray-50">
                        <tr><td colspan="7" class="px-4 py-16 text-center text-gray-400">
                            <i class="fas fa-circle-notch fa-spin mr-2"></i> กำลังโหลดข้อมูลแรก...
                        </td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ──────────────── Existing promotions list ──────────────── -->
<div class="mt-2">
    <div class="flex items-center justify-between mb-4">
        <h2 class="font-bold text-gray-800 text-base flex items-center gap-2">
            <i class="fas fa-list text-gray-400"></i> โปรโมชั่นที่บันทึกไว้
            <span class="text-gray-400 font-normal text-sm">(<?= count($promotions) ?>)</span>
        </h2>
    </div>

    <?php if (empty($promotions)): ?>
    <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
        <i class="fas fa-tags text-5xl mb-4"></i>
        <p class="font-semibold">ยังไม่มีโปรโมชั่น</p>
        <p class="text-sm mt-1">ออกแบบโปรแรกจากฟอร์มด้านบน — ดูสินค้าที่ใช้ได้แบบ Live</p>
    </div>
    <?php else: ?>
    <div class="grid md:grid-cols-2 gap-3">
        <?php foreach ($promotions as $promo):
            $pricePerItem = (int)$promo['items_per_deal'] > 0
                ? round((float)$promo['promo_price'] / (int)$promo['items_per_deal'], 2) : 0;
        ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-md transition">
            <div class="p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 flex-1">
                        <div class="w-12 h-12 rounded-xl flex flex-col items-center justify-center text-white shadow-md flex-shrink-0"
                            style="background:linear-gradient(135deg,#E60023,#ff6b6b)">
                            <div class="text-base font-black leading-none">฿<?= number_format((float)$promo['promo_price'], 0) ?></div>
                            <div class="text-[9px] font-bold opacity-80"><?= (int)$promo['items_per_deal'] ?> ชิ้น</div>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-gray-800 text-sm truncate"><?= htmlspecialchars((string)$promo['name']) ?></h3>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $statusColor[$promo['status']] ?? 'bg-gray-100 text-gray-600' ?>">
                                    <?= $statusLabel[$promo['status']] ?? $promo['status'] ?>
                                </span>
                                <span class="text-[11px] text-gray-500">฿<?= number_format($pricePerItem, 2) ?>/ชิ้น</span>
                                <span class="text-[11px] text-gray-500">GP <?= (float)$promo['min_gp_percent'] ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-1 mt-3 pt-3 border-t border-gray-50 text-center">
                    <div>
                        <div class="text-[9px] font-bold text-gray-400 uppercase">สินค้า</div>
                        <div class="text-base font-black text-gray-800"><?= number_format((int)$promo['total_products']) ?></div>
                    </div>
                    <div>
                        <div class="text-[9px] font-bold text-gray-400 uppercase">Confirmed</div>
                        <div class="text-base font-black text-emerald-600"><?= number_format((int)$promo['confirmed_products']) ?></div>
                    </div>
                    <div class="flex flex-col gap-1">
                        <a href="promotion-products.php?id=<?= (int)$promo['id'] ?>"
                            class="px-2 py-1 rounded text-[10px] font-bold text-white" style="background:#E60023">
                            <i class="fas fa-list-check mr-0.5"></i> Products
                        </a>
                        <div class="flex gap-1">
                            <a href="promotions.php?edit=<?= (int)$promo['id'] ?>"
                                class="flex-1 px-2 py-1 rounded text-[10px] font-bold text-gray-600 bg-gray-100 hover:bg-gray-200">
                                <i class="fas fa-pen"></i>
                            </a>
                            <form method="POST" class="flex-1" onsubmit="return confirm('ลบโปรนี้?')">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$promo['id'] ?>">
                                <button type="submit" class="w-full px-2 py-1 rounded text-[10px] font-bold text-red-600 bg-red-50 hover:bg-red-100">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
(function() {
    // ── Form refs ──────────────────────────────────────────────────
    const fPrice  = document.getElementById('f_price');
    const fItems  = document.getElementById('f_items');
    const fGp     = document.getElementById('f_gp');
    const fSearch = document.getElementById('prev-search');
    const ppi     = document.getElementById('price-per-item');
    const loading = document.getElementById('prev-loading');
    const metaEl  = document.getElementById('prev-meta');

    // Source/filter controls
    const fSrcTs  = document.getElementById('src-ts');
    const fDays   = document.getElementById('f-days');
    const fAbc    = document.getElementById('f-abc');
    const fMinPx  = document.getElementById('f-minprice');
    const fRaw    = document.getElementById('f-raw');
    const tsOnly  = document.querySelectorAll('.src-ts-only');

    const cPass   = document.getElementById('cnt-pass');
    const cBorder = document.getElementById('cnt-border');
    const cFail   = document.getElementById('cnt-fail');
    const cTotal  = document.getElementById('cnt-total');
    const cSrc    = document.getElementById('cnt-source');

    const tbody   = document.getElementById('prev-rows');
    const tabs    = document.querySelectorAll('.prev-tab');

    let currentFilter = 'pass';
    let lastData = null;
    let debounceTimer = null;
    let lastFetchKey = '';

    // ── Helpers ────────────────────────────────────────────────────
    function fmt(n, d) {
        d = (typeof d === 'number') ? d : 2;
        return Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: d, maximumFractionDigits: d });
    }
    function updatePricePerItem() {
        const p = parseFloat(fPrice.value) || 0;
        const n = parseInt(fItems.value) || 1;
        ppi.textContent = '฿' + (p / n).toFixed(2);
    }

    // ── Render ─────────────────────────────────────────────────────
    function render() {
        if (!lastData) return;
        const s = lastData.summary || {pass:0,border:0,fail:0,total:0};
        cPass.textContent   = (s.pass || 0).toLocaleString();
        cBorder.textContent = (s.border || 0).toLocaleString();
        cFail.textContent   = (s.fail || 0).toLocaleString();
        cTotal.textContent  = (s.total || 0).toLocaleString();
        cSrc.textContent    = lastData.source ? ('จาก ' + lastData.source.toUpperCase()) : '';

        const filtered = (lastData.products || []).filter(p => currentFilter === 'all' || p.gp_status === currentFilter);

        if (filtered.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-16 text-center text-gray-400">ไม่มีสินค้าตามเงื่อนไขนี้</td></tr>';
            return;
        }

        const barColor = { pass: '#10b981', border: '#f59e0b', fail: '#ef4444' };
        const badgeCls = {
            pass:   'bg-emerald-100 text-emerald-700',
            border: 'bg-amber-100 text-amber-700',
            fail:   'bg-red-100 text-red-700'
        };
        const rowCls = {
            pass: 'bg-emerald-50/30',
            border: '',
            fail: 'opacity-60'
        };

        const abcColor = {
            A: 'bg-emerald-100 text-emerald-700',
            B: 'bg-blue-100 text-blue-700',
            C: 'bg-amber-100 text-amber-700',
            D: 'bg-gray-200 text-gray-600',
        };

        const html = filtered.map(p => {
            const gp = parseFloat(p.gp_percent || 0);
            const w  = Math.max(0, Math.min(100, gp));
            const cost = p.cost != null ? '฿' + fmt(p.cost) : '—';
            const reg  = p.regular_price != null ? '฿' + fmt(p.regular_price) : '—';
            const abc  = (p.abc_branch || '').toUpperCase();
            const abcCell = abc
                ? `<span class="px-1.5 py-0.5 rounded text-[9px] font-bold ${abcColor[abc] || 'bg-gray-100 text-gray-500'}">${abc}</span>`
                : '<span class="text-gray-300">—</span>';
            const qty = (p.qty_sold != null) ? Math.round(p.qty_sold).toLocaleString() : '—';
            const erpGp = (p.gp_pct_erp != null && p.gp_pct_erp !== '')
                ? `<span class="text-[10px] font-bold text-gray-600">${fmt(parseFloat(p.gp_pct_erp), 1)}%</span>`
                : '<span class="text-gray-300 text-[10px]">—</span>';
            return `<tr class="hover:bg-gray-50/80 ${rowCls[p.gp_status] || ''}">
                <td class="px-3 py-2">
                    <div class="font-semibold text-gray-800 text-xs leading-tight">${escapeHtml((p.name || '').slice(0,80))}</div>
                    <div class="text-[10px] font-mono text-gray-400">${escapeHtml(p.sku || '')} ${p.category ? '· ' + escapeHtml(p.category) : ''}</div>
                </td>
                <td class="px-2 py-2 text-center">${abcCell}</td>
                <td class="px-2 py-2 text-right text-gray-500 text-[11px]">${qty}</td>
                <td class="px-2 py-2 text-right font-bold text-gray-700 text-xs">${cost}</td>
                <td class="px-2 py-2 text-right text-gray-500 text-xs">${reg}</td>
                <td class="px-2 py-2">
                    <div class="flex items-center gap-1.5">
                        <div class="flex-1 bg-gray-100 rounded-full h-1.5">
                            <div class="h-1.5 rounded-full" style="width:${w}%; background:${barColor[p.gp_status] || '#888'}"></div>
                        </div>
                        <span class="w-12 text-right text-[11px] font-bold" style="color:${barColor[p.gp_status] || '#444'}">${fmt(gp, 1)}%</span>
                    </div>
                    <div class="text-center mt-0.5">
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold ${badgeCls[p.gp_status]}">${p.gp_status}</span>
                    </div>
                </td>
                <td class="px-2 py-2 text-center">${erpGp}</td>
            </tr>`;
        }).join('');
        tbody.innerHTML = html;
    }
    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    // ── Fetch ──────────────────────────────────────────────────────
    function todayISO()   { return new Date().toISOString().slice(0,10); }
    function pastISO(days){
        const d = new Date(); d.setDate(d.getDate() - parseInt(days || 30));
        return d.toISOString().slice(0,10);
    }
    function currentSource() {
        return document.querySelector('input[name="src"]:checked').value;
    }

    function fetchPreview(forceRefresh) {
        const price    = parseFloat(fPrice.value) || 100;
        const items    = parseInt(fItems.value) || 1;
        const gp       = parseInt(fGp.value) || 0;
        const q        = fSearch.value.trim();
        const source   = currentSource();
        const days     = source === 'top_sellers' ? (parseInt(fDays.value) || 30) : 30;
        const abc      = fAbc.value || '';
        const minPrice = parseFloat(fMinPx.value) || 0;
        const incRaw   = fRaw.checked ? 1 : 0;

        const key = [price, items, gp, q, source, days, abc, minPrice, incRaw, forceRefresh ? 1 : 0].join('|');
        if (key === lastFetchKey && !forceRefresh) return;
        lastFetchKey = key;

        loading.classList.remove('hidden');
        const params = new URLSearchParams({
            promo_price: price,
            items_per_deal: items,
            min_gp_percent: gp,
            q: q,
            source: source,
            from: pastISO(days),
            to: todayISO(),
            min_price: minPrice,
            abc: abc,
            include_raw: incRaw,
            limit: 200,
        });
        if (forceRefresh) params.set('refresh', '1');
        const url = 'promotion-preview.php?' + params.toString();

        fetch(url, { credentials: 'same-origin' })
            .then(r => r.json())
            .then(json => {
                loading.classList.add('hidden');
                if (!json.ok) {
                    metaEl.textContent = 'Error: ' + (json.error || 'unknown');
                    metaEl.classList.add('text-red-500');
                    return;
                }
                lastData = json.data;
                const srcLabel = { top_sellers: 'Top sellers (POS)', erp_products: 'ERP catalog', local: 'Local DB', empty: 'No data' }[lastData.source] || lastData.source;
                if (lastData.cached_at) {
                    const ageMin = Math.floor((Date.now()/1000 - lastData.cached_at) / 60);
                    metaEl.textContent = `${srcLabel} · cache ${ageMin} นาทีที่แล้ว · กด Refresh เพื่อดึงใหม่จาก ERP`;
                } else {
                    metaEl.textContent = `${srcLabel} · ปรับฟอร์มทางซ้าย — รายการ refresh อัตโนมัติ`;
                }
                metaEl.classList.remove('text-red-500');
                render();
            })
            .catch(err => {
                loading.classList.add('hidden');
                metaEl.textContent = 'Network error: ' + err.message;
                metaEl.classList.add('text-red-500');
            });
    }

    function toggleSourceUI() {
        const isTs = currentSource() === 'top_sellers';
        tsOnly.forEach(el => el.style.display = isTs ? '' : 'none');
    }

    function debouncedFetch() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchPreview(false), 250);
    }

    // ── Events ─────────────────────────────────────────────────────
    [fPrice, fItems, fGp].forEach(el => {
        el.addEventListener('input', () => { updatePricePerItem(); debouncedFetch(); });
    });
    fSearch.addEventListener('input', debouncedFetch);
    document.getElementById('prev-refresh').addEventListener('click', () => fetchPreview(true));

    // Source toggle + filter controls
    [fSrcTs, document.getElementById('src-erp')].forEach(el => {
        el.addEventListener('change', () => { toggleSourceUI(); debouncedFetch(); });
    });
    [fDays, fAbc, fMinPx, fRaw].forEach(el => {
        el.addEventListener('change', debouncedFetch);
    });

    tabs.forEach(btn => btn.addEventListener('click', () => {
        currentFilter = btn.dataset.filter;
        tabs.forEach(b => b.classList.remove('ring-2','ring-emerald-300','ring-amber-300','ring-red-300','ring-gray-300'));
        const ringMap = {pass:'ring-emerald-300', border:'ring-amber-300', fail:'ring-red-300', all:'ring-gray-300'};
        btn.classList.add('ring-2', ringMap[currentFilter]);
        render();
    }));

    // ── Boot ───────────────────────────────────────────────────────
    updatePricePerItem();
    toggleSourceUI();
    fetchPreview(false);

    // Confirm save shows brief loading
    document.getElementById('promo-form').addEventListener('submit', () => {
        const btn = document.getElementById('save-btn');
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-1"></i> กำลังบันทึก + Analyze...';
        btn.disabled = true;
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
