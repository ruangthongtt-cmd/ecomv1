<?php
/**
 * admin/erp-promotions.php — Live viewer for ERP promotion campaigns.
 *
 * Read-only. Pulls data from resource=promotions via ErpClient.
 * No local writes. Use admin/promotions.php for the local GP planner.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/erp_client.php';

$pageTitle = 'ERP Promotions';
require_once __DIR__ . '/includes/header.php';

// ── Parameters ────────────────────────────────────────────────────────
$view        = (string) ($_GET['view'] ?? 'list');         // list | detail
$campaignId  = (int)   ($_GET['campaign_id'] ?? 0);
$typeFilter  = (string) ($_GET['type'] ?? '');
$activeOnly  = ($_GET['active_only'] ?? '1') !== '0' ? '1' : '0';
$q           = trim((string) ($_GET['q'] ?? ''));
$from        = trim((string) ($_GET['from'] ?? ''));
$to          = trim((string) ($_GET['to'] ?? ''));
$page        = max(1, (int) ($_GET['page'] ?? 1));
$limit       = 20;

$client = new ErpClient();
$erpOk  = $client->isConfigured();
$error  = '';

// ── Type map ──────────────────────────────────────────────────────────
$typeColors = [
    'A' => ['bg' => 'bg-emerald-100 text-emerald-700', 'dot' => '#10b981'],
    'B' => ['bg' => 'bg-blue-100 text-blue-700',     'dot' => '#3b82f6'],
    'C' => ['bg' => 'bg-cyan-100 text-cyan-700',      'dot' => '#06b6d4'],
    'D' => ['bg' => 'bg-red-100 text-red-700',        'dot' => '#ef4444'],
    'E' => ['bg' => 'bg-amber-100 text-amber-700',    'dot' => '#f59e0b'],
    'F' => ['bg' => 'bg-blue-100 text-blue-700',      'dot' => '#3b82f6'],
    'G' => ['bg' => 'bg-cyan-100 text-cyan-700',      'dot' => '#06b6d4'],
];
$typeNames = [];

// ── Fetch type list (cached in session for 1 hour) ─────────────────────
$cacheKey = 'erp_promo_types_' . date('YmdH');
if (empty($_SESSION[$cacheKey]) && $erpOk) {
    try {
        $resp = $client->get('promotions', 'types');
        if ($resp['ok'] && is_array($resp['data'])) {
            foreach ($resp['data'] as $t) {
                $typeNames[(string)$t['code']] = (string) $t['name'];
            }
            $_SESSION[$cacheKey] = $typeNames;
        }
    } catch (Throwable $e) { /* ignore */ }
} else {
    $typeNames = $_SESSION[$cacheKey] ?? [];
}

// ── Detail view ───────────────────────────────────────────────────────
$detailData  = null;
$detailItems = [];
$freeItems   = [];

if ($view === 'detail' && $campaignId > 0 && $erpOk) {
    try {
        $dr = $client->get('promotions', 'detail', ['campaign_id' => $campaignId]);
        if ($dr['ok']) $detailData = $dr['data'];

        $pr = $client->get('promotions', 'products', ['campaign_id' => $campaignId, 'limit' => 200]);
        if ($pr['ok'] && is_array($pr['data'])) $detailItems = $pr['data'];

        $fr = $client->get('promotions', 'free_items', ['campaign_id' => $campaignId, 'limit' => 50]);
        if ($fr['ok'] && is_array($fr['data'])) $freeItems = $fr['data'];
    } catch (Throwable $e) {
        $error = 'ERP error: ' . $e->getMessage();
    }
}

// ── List view ─────────────────────────────────────────────────────────
$listData  = [];
$totalRows = 0;
$totalPages = 1;
$metaDate   = '';

if ($view === 'list' && $erpOk) {
    try {
        $params = ['page' => $page, 'limit' => $limit, 'active_only' => $activeOnly];
        if ($typeFilter !== '') $params['promotion_type'] = $typeFilter;
        if ($q !== '') $params['q'] = $q;
        if ($from !== '') $params['from'] = $from;
        if ($to !== '') $params['to'] = $to;

        $resp = $client->get('promotions', 'list', $params);
        if ($resp['ok'] && is_array($resp['data'])) {
            $listData  = $resp['data'];
            $totalRows = (int) ($resp['meta']['total'] ?? 0);
            $totalPages = (int) ceil($totalRows / $limit);
            $metaDate   = (string) ($resp['meta']['data_as_of'] ?? '');
        }
    } catch (Throwable $e) {
        $error = 'ERP error: ' . $e->getMessage();
    }
}

// ── Helpers ───────────────────────────────────────────────────────────
function promoTypeLabel(string $code, array $names): string {
    if (isset($names[$code])) return $code . ' · ' . $names[$code];
    return $code;
}
function buildListUrl(array $overrides = []): string {
    $base = ['view' => 'list', 'active_only' => $_GET['active_only'] ?? '1',
             'type' => $_GET['type'] ?? '', 'q' => $_GET['q'] ?? '',
             'from' => $_GET['from'] ?? '', 'to' => $_GET['to'] ?? '',
             'page' => $_GET['page'] ?? 1];
    return '?' . http_build_query(array_merge($base, $overrides));
}
?>

<?php if (!$erpOk): ?>
<div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 text-amber-800">
    <i class="fas fa-triangle-exclamation mr-2"></i>
    ERP API ยังไม่ได้ตั้งค่า — ไปที่ <a href="settings.php#erp" class="underline font-bold">Settings → ERP</a> เพื่อกรอก Base URL
</div>
<?php require_once __DIR__ . '/includes/footer.php'; return; endif; ?>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 rounded-2xl p-4 text-red-800 text-sm mb-4">
    <i class="fas fa-circle-exclamation mr-2"></i><?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<?php if ($view === 'detail' && $detailData): ?>
<!-- ────────────────────────────────────────────────────────────────── -->
<!-- DETAIL VIEW                                                        -->
<!-- ────────────────────────────────────────────────────────────────── -->
<?php
    $d = $detailData;
    $tc = $typeColors[(string)($d['promotion_type'] ?? '')] ?? ['bg' => 'bg-gray-100 text-gray-600', 'dot' => '#6b7280'];
?>
<div class="mb-4">
    <a href="<?= buildListUrl(['view' => 'list', 'page' => 1]) ?>"
        class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-800">
        <i class="fas fa-arrow-left"></i> กลับรายการ
    </a>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-5">
    <div class="flex flex-wrap gap-4 items-start">
        <?php if (!empty($d['image_url'])): ?>
        <img src="<?= htmlspecialchars((string)$d['image_url']) ?>" alt="" class="w-24 h-24 object-cover rounded-xl border">
        <?php else: ?>
        <div class="w-24 h-24 rounded-xl flex items-center justify-center text-white text-3xl"
            style="background:linear-gradient(135deg,<?= $tc['dot'] ?>,<?= $tc['dot'] ?>88)">
            <i class="fas fa-tags"></i>
        </div>
        <?php endif; ?>

        <div class="flex-1">
            <div class="flex items-start flex-wrap gap-2 mb-1">
                <h2 class="font-bold text-gray-800 text-lg leading-tight"><?= htmlspecialchars((string)($d['name'] ?? '')) ?></h2>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $tc['bg'] ?>"><?= htmlspecialchars(promoTypeLabel((string)($d['promotion_type'] ?? ''), $typeNames)) ?></span>
                <?php if (($d['enable'] ?? '') === 'Y'): ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Active</span>
                <?php else: ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-500">Inactive</span>
                <?php endif; ?>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-3">
                <?php
                $meta = [
                    ['Code', $d['code'] ?? ''],
                    ['ช่วงเวลา', ($d['date_start'] ?? '') . ' → ' . ($d['date_stop'] ?? '')],
                    ['ราคาโปร', '฿' . number_format((float)($d['price'] ?? 0), 2)],
                    ['จำนวน', ($d['quantity'] ?? '0') . ' ชิ้น'],
                    ['สาขา', ($d['all_branch'] ?? '') === 'Y' ? 'ทุกสาขา' : 'บางสาขา'],
                    ['สินค้าในโปร', number_format((int)($d['product_count'] ?? 0)) . ' รายการ'],
                    ['ของแถม', number_format((int)($d['free_item_count'] ?? 0)) . ' รายการ'],
                ];
                foreach ($meta as [$ml, $mv]):
                ?>
                <div class="bg-gray-50 rounded-xl p-2.5">
                    <div class="text-[10px] font-bold text-gray-400 uppercase"><?= $ml ?></div>
                    <div class="text-sm font-bold text-gray-800 mt-0.5"><?= htmlspecialchars((string)$mv) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($d['branches'])): ?>
            <div class="mt-2 text-xs text-gray-500">
                <i class="fas fa-store mr-1 text-gray-400"></i> สาขา:
                <?= htmlspecialchars(implode(', ', array_map(fn($b) => $b['branch_name'] ?? '', $d['branches']))) ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Products in campaign -->
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden mb-5">
    <div class="px-5 py-3 border-b border-gray-50 flex items-center justify-between">
        <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-box text-gray-400 mr-2"></i>สินค้าในแคมเปญ <span class="text-gray-400 font-normal">(<?= count($detailItems) ?>)</span></h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-2.5 text-left">สินค้า</th>
                    <th class="px-4 py-2.5 text-left">Barcode</th>
                    <th class="px-4 py-2.5 text-right">ราคาขาย</th>
                    <th class="px-4 py-2.5 text-right">จำนวน/โปร</th>
                    <th class="px-4 py-2.5 text-center">รูป</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($detailItems)): ?>
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">ไม่มีสินค้า</td></tr>
                <?php else: foreach ($detailItems as $item): ?>
                <tr class="hover:bg-gray-50/80">
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-gray-800 text-xs"><?= htmlspecialchars((string)($item['product_name'] ?? $item['name'] ?? '')) ?></div>
                        <div class="text-[10px] text-gray-400"><?= htmlspecialchars((string)($item['product_id'] ?? '')) ?></div>
                    </td>
                    <td class="px-4 py-2.5 font-mono text-xs text-gray-500"><?= htmlspecialchars((string)($item['barcode'] ?? '')) ?></td>
                    <td class="px-4 py-2.5 text-right font-bold text-gray-700">
                        <?= isset($item['price']) ? '฿' . number_format((float)$item['price'], 2) : '—' ?>
                    </td>
                    <td class="px-4 py-2.5 text-right text-gray-600"><?= htmlspecialchars((string)($item['promo_quantity'] ?? $item['quantity'] ?? '')) ?></td>
                    <td class="px-4 py-2.5 text-center">
                        <?php if (!empty($item['image_url'])): ?>
                        <img src="<?= htmlspecialchars((string)$item['image_url']) ?>" class="w-10 h-10 object-cover rounded-lg mx-auto">
                        <?php else: ?>
                        <span class="text-gray-300 text-lg"><i class="fas fa-image"></i></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Free items -->
<?php if (!empty($freeItems)): ?>
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-50">
        <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-gift text-amber-400 mr-2"></i>ของแถม <span class="text-gray-400 font-normal">(<?= count($freeItems) ?>)</span></h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-2.5 text-left">ของแถม</th>
                    <th class="px-4 py-2.5 text-right">จำนวน</th>
                    <th class="px-4 py-2.5 text-center">รูป</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($freeItems as $fi): ?>
                <tr class="hover:bg-gray-50/80">
                    <td class="px-4 py-2.5 font-semibold text-gray-800 text-xs"><?= htmlspecialchars((string)($fi['product_name'] ?? $fi['name'] ?? '')) ?></td>
                    <td class="px-4 py-2.5 text-right text-gray-600"><?= htmlspecialchars((string)($fi['quantity'] ?? 1)) ?></td>
                    <td class="px-4 py-2.5 text-center">
                        <?php if (!empty($fi['image_url'])): ?>
                        <img src="<?= htmlspecialchars((string)$fi['image_url']) ?>" class="w-10 h-10 object-cover rounded-lg mx-auto">
                        <?php else: ?>
                        <span class="text-gray-300 text-lg"><i class="fas fa-image"></i></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php elseif ($view === 'detail'): ?>
<div class="text-gray-500 p-8 text-center">ไม่พบแคมเปญนี้ หรือ ERP ไม่ตอบสนอง</div>

<?php else: ?>
<!-- ────────────────────────────────────────────────────────────────── -->
<!-- LIST VIEW                                                          -->
<!-- ────────────────────────────────────────────────────────────────── -->

<!-- Filter bar -->
<form method="GET" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
    <input type="hidden" name="view" value="list">

    <div>
        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">ค้นหา</label>
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="ชื่อโปร / code..."
            class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm w-52 focus:border-red-400">
    </div>
    <div>
        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">ประเภท</label>
        <select name="type" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm bg-white">
            <option value="">ทั้งหมด</option>
            <?php foreach ($typeNames as $code => $name): ?>
            <option value="<?= htmlspecialchars($code) ?>" <?= $typeFilter === $code ? 'selected' : '' ?>><?= htmlspecialchars($code . ' · ' . $name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">จากวันที่</label>
        <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">ถึงวันที่</label>
        <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">สถานะ</label>
        <select name="active_only" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm bg-white">
            <option value="1" <?= $activeOnly === '1' ? 'selected' : '' ?>>Active เท่านั้น</option>
            <option value="0" <?= $activeOnly === '0' ? 'selected' : '' ?>>ทั้งหมด</option>
        </select>
    </div>
    <div class="flex gap-2">
        <button type="submit" class="px-4 py-1.5 rounded-lg text-sm font-bold text-white shadow" style="background:#E60023">
            <i class="fas fa-search mr-1"></i> ค้นหา
        </button>
        <a href="?view=list" class="px-4 py-1.5 rounded-lg text-sm font-bold text-gray-600 bg-gray-100 hover:bg-gray-200">Clear</a>
    </div>
    <?php if ($metaDate): ?>
    <div class="ml-auto text-[10px] text-gray-400 self-end">
        <i class="fas fa-clock mr-1"></i>ข้อมูล ณ <?= htmlspecialchars($metaDate) ?>
    </div>
    <?php endif; ?>
</form>

<!-- Stats row -->
<div class="flex flex-wrap gap-3 mb-4">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-4 py-2.5 flex items-center gap-2">
        <i class="fas fa-tags text-red-400"></i>
        <div>
            <div class="text-[10px] font-bold text-gray-400 uppercase">แคมเปญ<?= $activeOnly === '1' ? ' (Active)' : '' ?></div>
            <div class="text-xl font-black text-gray-800"><?= number_format($totalRows) ?></div>
        </div>
    </div>
    <?php foreach ($typeNames as $code => $name):
        $tc2 = $typeColors[$code] ?? ['bg' => 'bg-gray-100 text-gray-500']; ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-3 py-2 flex items-center gap-1.5">
        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-black <?= $tc2['bg'] ?>"><?= $code ?></span>
        <span class="text-xs text-gray-600 max-w-[120px] truncate" title="<?= htmlspecialchars($name) ?>"><?= htmlspecialchars($name) ?></span>
    </div>
    <?php endforeach; ?>
</div>

<!-- Campaign list -->
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
            <tr>
                <th class="px-4 py-2.5 text-left">แคมเปญ</th>
                <th class="px-4 py-2.5 text-center">ประเภท</th>
                <th class="px-4 py-2.5 text-right">ราคาโปร</th>
                <th class="px-4 py-2.5 text-right">จำนวน</th>
                <th class="px-4 py-2.5 text-center">สาขา</th>
                <th class="px-4 py-2.5 text-center">วันหมด</th>
                <th class="px-4 py-2.5 text-right">สินค้า</th>
                <th class="px-4 py-2.5 text-center">ดูรายละเอียด</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            <?php if (empty($listData)): ?>
            <tr><td colspan="8" class="px-4 py-12 text-center text-gray-400">
                <?= $error ? 'ERP ไม่ตอบสนอง' : 'ไม่มีผลลัพธ์' ?>
            </td></tr>
            <?php else: foreach ($listData as $row):
                $tc3 = $typeColors[(string)($row['promotion_type'] ?? '')] ?? ['bg' => 'bg-gray-100 text-gray-500', 'dot' => '#6b7280'];
                $isExpiring = !empty($row['date_stop']) && strtotime((string)$row['date_stop']) < strtotime('+7 days');
            ?>
            <tr class="hover:bg-gray-50/80 cursor-pointer" onclick="location.href='?view=detail&campaign_id=<?= (int)$row['id'] ?>&<?= http_build_query(['type' => $typeFilter, 'active_only' => $activeOnly, 'q' => $q, 'from' => $from, 'to' => $to, 'page' => $page]) ?>'">
                <td class="px-4 py-2.5">
                    <div class="flex items-center gap-2">
                        <?php if (!empty($row['image_url'])): ?>
                        <img src="<?= htmlspecialchars((string)$row['image_url']) ?>" class="w-8 h-8 rounded-lg object-cover flex-shrink-0">
                        <?php else: ?>
                        <div class="w-8 h-8 rounded-lg flex-shrink-0 flex items-center justify-center" style="background:<?= $tc3['dot'] ?>22">
                            <i class="fas fa-tag text-xs" style="color:<?= $tc3['dot'] ?>"></i>
                        </div>
                        <?php endif; ?>
                        <div>
                            <div class="font-semibold text-gray-800 text-xs leading-tight max-w-[220px]"><?= htmlspecialchars(mb_substr((string)($row['name'] ?? ''), 0, 70)) ?></div>
                            <div class="text-[10px] font-mono text-gray-400"><?= htmlspecialchars((string)($row['code'] ?? '')) ?></div>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-2.5 text-center">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $tc3['bg'] ?>"><?= htmlspecialchars((string)($row['promotion_type'] ?? '')) ?></span>
                </td>
                <td class="px-4 py-2.5 text-right font-bold text-gray-700">฿<?= number_format((float)($row['price'] ?? 0), 2) ?></td>
                <td class="px-4 py-2.5 text-right text-gray-600"><?= number_format((float)($row['quantity'] ?? 0)) ?> ชิ้น</td>
                <td class="px-4 py-2.5 text-center text-xs">
                    <?= ($row['all_branch'] ?? '') === 'Y'
                        ? '<span class="px-1.5 py-0.5 bg-gray-100 text-gray-600 rounded text-[10px]">ทุกสาขา</span>'
                        : '<span class="px-1.5 py-0.5 bg-blue-50 text-blue-600 rounded text-[10px]">บางสาขา</span>' ?>
                </td>
                <td class="px-4 py-2.5 text-center text-xs <?= $isExpiring ? 'text-red-500 font-bold' : 'text-gray-500' ?>">
                    <?= htmlspecialchars((string)($row['date_stop'] ?? '')) ?>
                    <?= $isExpiring ? ' <i class="fas fa-circle-exclamation"></i>' : '' ?>
                </td>
                <td class="px-4 py-2.5 text-right">
                    <span class="font-bold text-gray-700"><?= number_format((int)($row['product_count'] ?? 0)) ?></span>
                    <?php if ((int)($row['free_item_count'] ?? 0) > 0): ?>
                    <span class="text-amber-500 ml-1" title="ของแถม <?= (int)$row['free_item_count'] ?> รายการ">
                        <i class="fas fa-gift text-xs"></i><?= (int)$row['free_item_count'] ?>
                    </span>
                    <?php endif; ?>
                </td>
                <td class="px-4 py-2.5 text-center" onclick="event.stopPropagation()">
                    <a href="?view=detail&campaign_id=<?= (int)$row['id'] ?>"
                        class="px-2.5 py-1 rounded-lg text-[10px] font-bold text-white" style="background:#E60023">
                        ดู <i class="fas fa-arrow-right text-[9px]"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="flex items-center justify-between mt-4">
    <div class="text-xs text-gray-500">หน้า <?= $page ?> / <?= $totalPages ?> · ทั้งหมด <?= number_format($totalRows) ?> รายการ</div>
    <div class="flex gap-1.5">
        <?php if ($page > 1): ?>
        <a href="<?= buildListUrl(['page' => $page - 1]) ?>" class="px-3 py-1.5 rounded-lg text-sm bg-white border border-gray-200 hover:bg-gray-50">
            <i class="fas fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        <?php
        $start = max(1, $page - 2);
        $end   = min($totalPages, $page + 2);
        for ($p2 = $start; $p2 <= $end; $p2++):
        ?>
        <a href="<?= buildListUrl(['page' => $p2]) ?>"
            class="px-3 py-1.5 rounded-lg text-sm <?= $p2 === $page ? 'text-white font-bold shadow' : 'bg-white border border-gray-200 hover:bg-gray-50' ?>"
            <?= $p2 === $page ? 'style="background:#E60023"' : '' ?>>
            <?= $p2 ?>
        </a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
        <a href="<?= buildListUrl(['page' => $page + 1]) ?>" class="px-3 py-1.5 rounded-lg text-sm bg-white border border-gray-200 hover:bg-gray-50">
            <i class="fas fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
