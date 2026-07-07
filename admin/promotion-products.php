<?php
/**
 * admin/promotion-products.php — Analyze + confirm/exclude products for a promotion.
 *
 * Flow:
 *   1. Select promotion (?id=X)
 *   2. Click "Analyze from ERP" → PromotionEngine::analyze() runs
 *   3. Products appear with GP% color-coding
 *   4. Admin clicks ✅ / ❌ per product, or uses bulk actions
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/promotion_engine.php';

$promotionId = (int) ($_GET['id'] ?? 0);
if ($promotionId < 1) {
    header('Location: promotions.php');
    exit;
}

$engine = new PromotionEngine($pdo);

// POST handlers — before header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $_SESSION['pp_flash'] = ['type' => 'error', 'msg' => 'Security check failed.'];
    } else {
        $action = (string) ($_POST['form_action'] ?? '');
        $adminId = (int) ($_SESSION['admin_id'] ?? 0);

        if ($action === 'analyze') {
            @set_time_limit(300);
            try {
                $res = $engine->analyze($promotionId);
                $_SESSION['pp_flash'] = [
                    'type' => 'success',
                    'msg' => "วิเคราะห์แล้ว {$res['analyzed']} สินค้า — ผ่าน {$res['pass']}, Borderline {$res['border']}, ไม่ผ่าน {$res['fail']}"
                        . (!empty($res['errors']) ? ' · warnings: ' . implode('; ', array_slice($res['errors'], 0, 3)) : ''),
                ];
            } catch (Throwable $e) {
                $_SESSION['pp_flash'] = ['type' => 'error', 'msg' => 'Analyze failed: ' . $e->getMessage()];
            }
        } elseif ($action === 'set_status') {
            $ppId = (int) ($_POST['pp_id'] ?? 0);
            $newStatus = (string) ($_POST['new_status'] ?? '');
            $engine->setProductStatus($ppId, $newStatus, $adminId);
        } elseif ($action === 'bulk_confirm_pass') {
            $n = $engine->bulkSetByGpStatus($promotionId, 'pass', 'confirmed', $adminId);
            $_SESSION['pp_flash'] = ['type' => 'success', 'msg' => "Confirmed $n สินค้าที่ GP ผ่าน"];
        } elseif ($action === 'bulk_exclude_fail') {
            $n = $engine->bulkSetByGpStatus($promotionId, 'fail', 'excluded', $adminId);
            $_SESSION['pp_flash'] = ['type' => 'success', 'msg' => "Excluded $n สินค้าที่ GP ไม่ผ่าน"];
        } elseif ($action === 'reset_all') {
            $pdo->prepare("UPDATE promotion_products SET status='suggested', confirmed_by=NULL, confirmed_at=NULL WHERE promotion_id=?")->execute([$promotionId]);
            $_SESSION['pp_flash'] = ['type' => 'info', 'msg' => 'Reset ทั้งหมดเป็น suggested'];
        }
    }
    header("Location: promotion-products.php?id={$promotionId}&f=" . ($_GET['f'] ?? ''));
    exit;
}

$pageTitle = 'Promotion Products';
require_once __DIR__ . '/includes/header.php';

$promo = $pdo->prepare("SELECT * FROM promotions WHERE id = ?") && false ? null
    : (function() use ($pdo, $promotionId) {
        $s = $pdo->prepare("SELECT * FROM promotions WHERE id = ?");
        $s->execute([$promotionId]);
        return $s->fetch(PDO::FETCH_ASSOC) ?: null;
    })();

if (!$promo) {
    echo '<div class="text-red-600 font-bold p-6">Promotion not found.</div>';
    require_once __DIR__ . '/includes/footer.php';
    return;
}

$flash = $_SESSION['pp_flash'] ?? null;
unset($_SESSION['pp_flash']);

$filter = (string) ($_GET['f'] ?? 'all');
$summary = $engine->getSummary($promotionId);
$products = $engine->getProducts($promotionId, $filter, 500);

$pricePerItem = (int) $promo['items_per_deal'] > 0
    ? round((float) $promo['promo_price'] / (int) $promo['items_per_deal'], 2)
    : (float) $promo['promo_price'];

$statusColor = ['active' => 'bg-emerald-100 text-emerald-700', 'draft' => 'bg-gray-100 text-gray-600', 'ended' => 'bg-red-100 text-red-700'];
$gpColors = [
    'pass'   => ['bar' => '#10b981', 'badge' => 'bg-emerald-100 text-emerald-700', 'label' => 'Pass ✅'],
    'border' => ['bar' => '#f59e0b', 'badge' => 'bg-amber-100 text-amber-700',   'label' => 'Borderline ⚠️'],
    'fail'   => ['bar' => '#ef4444', 'badge' => 'bg-red-100 text-red-700',        'label' => 'Fail ❌'],
];
$statusBtn = [
    'suggested' => ['confirm' => ['label' => '✅ Confirm', 'cls' => 'bg-emerald-500 hover:bg-emerald-600 text-white'], 'exclude' => ['label' => '❌ Exclude', 'cls' => 'bg-red-100 hover:bg-red-200 text-red-700']],
    'confirmed' => ['exclude' => ['label' => '❌ Exclude', 'cls' => 'bg-red-100 hover:bg-red-200 text-red-700'], 'reset' => ['label' => '↩ Reset', 'cls' => 'bg-gray-100 hover:bg-gray-200 text-gray-600']],
    'excluded'  => ['confirm' => ['label' => '✅ Confirm', 'cls' => 'bg-emerald-500 hover:bg-emerald-600 text-white'], 'reset' => ['label' => '↩ Reset', 'cls' => 'bg-gray-100 hover:bg-gray-200 text-gray-600']],
];
?>

<?php if ($flash): ?>
<div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold
    <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($flash['type'] === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-blue-50 text-blue-800 border border-blue-200') ?>">
    <?= htmlspecialchars((string) $flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Promo header -->
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 mb-5">
    <div class="flex flex-wrap items-center gap-4">
        <div class="w-16 h-16 rounded-2xl flex flex-col items-center justify-center text-white shadow"
            style="background:linear-gradient(135deg,#E60023,#ff6b6b)">
            <div class="text-xl font-black">฿<?= number_format((float)$promo['promo_price'], 0) ?></div>
            <div class="text-[11px] font-bold opacity-80"><?= (int)$promo['items_per_deal'] ?> ชิ้น</div>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-2 flex-wrap">
                <h2 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars((string)$promo['name']) ?></h2>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $statusColor[$promo['status']] ?? '' ?>"><?= htmlspecialchars((string)$promo['status']) ?></span>
            </div>
            <div class="flex flex-wrap gap-4 mt-1 text-sm text-gray-600">
                <span><i class="fas fa-tag text-gray-400 mr-1"></i> ฿<?= number_format($pricePerItem, 2) ?>/ชิ้น</span>
                <span><i class="fas fa-percent text-gray-400 mr-1"></i> GP min <?= (float)$promo['min_gp_percent'] ?>%</span>
                <?php if ($promo['last_analyzed_at']): ?>
                <span class="text-gray-400 text-xs"><i class="fas fa-clock mr-1"></i>Analyzed: <?= htmlspecialchars((string)$promo['last_analyzed_at']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <form method="POST">
                <?php csrf_field(); ?>
                <input type="hidden" name="form_action" value="analyze">
                <button type="submit" onclick="this.innerHTML='<i class=\'fas fa-spinner fa-spin mr-1\'></i> Analyzing...';this.disabled=true;"
                    class="px-4 py-2 rounded-lg text-sm font-bold text-white shadow" style="background:#0891b2">
                    <i class="fas fa-magnifying-glass-chart mr-1"></i> Analyze from ERP
                </button>
            </form>
            <a href="promotions.php?edit=<?= $promotionId ?>" class="px-4 py-2 rounded-lg text-sm font-bold text-gray-600 bg-gray-100 hover:bg-gray-200">
                <i class="fas fa-pen mr-1"></i> Edit promo
            </a>
        </div>
    </div>

    <!-- Summary KPIs -->
    <div class="grid grid-cols-3 sm:grid-cols-6 gap-3 mt-4 pt-4 border-t border-gray-50">
        <?php
        $kpis = [
            ['Total', $summary['total'], 'text-gray-800', ''],
            ['✅ Confirmed', $summary['by_status']['confirmed'], 'text-emerald-600', ''],
            ['Suggested', $summary['by_status']['suggested'], 'text-gray-600', ''],
            ['❌ Excluded', $summary['by_status']['excluded'], 'text-red-600', ''],
            ['GP Pass', $summary['by_gp']['pass'], 'text-emerald-600', ''],
            ['Avg GP (conf.)', ($summary['avg_gp_confirmed'] !== null ? $summary['avg_gp_confirmed'] . '%' : '—'), 'text-blue-600', ''],
        ];
        foreach ($kpis as $k):
        ?>
        <div class="text-center">
            <div class="text-[10px] font-bold text-gray-400 uppercase"><?= $k[0] ?></div>
            <div class="text-xl font-black <?= $k[2] ?> mt-0.5"><?= is_int($k[1]) ? number_format($k[1]) : $k[1] ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Bulk actions -->
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-4 flex flex-wrap gap-2 items-center">
    <span class="text-xs font-bold text-gray-500 uppercase mr-2">Bulk:</span>
    <form method="POST" class="inline">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="bulk_confirm_pass">
        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-500 hover:bg-emerald-600 text-white">
            <i class="fas fa-check-double mr-1"></i> Confirm All (GP Pass)
        </button>
    </form>
    <form method="POST" class="inline">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="bulk_exclude_fail">
        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-red-50 hover:bg-red-100 text-red-700">
            <i class="fas fa-ban mr-1"></i> Exclude All (GP Fail)
        </button>
    </form>
    <form method="POST" class="inline ml-auto" onsubmit="return confirm('Reset ทั้งหมดกลับเป็น suggested?')">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="reset_all">
        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 hover:bg-gray-200 text-gray-600">
            <i class="fas fa-rotate-left mr-1"></i> Reset All
        </button>
    </form>
</div>

<!-- Filter tabs -->
<div class="flex flex-wrap gap-2 mb-4">
    <?php
    $tabs = [
        ['', 'All', $summary['total']],
        ['confirmed', '✅ Confirmed', $summary['by_status']['confirmed']],
        ['suggested', 'Suggested', $summary['by_status']['suggested']],
        ['excluded', '❌ Excluded', $summary['by_status']['excluded']],
        ['pass', '🟢 GP Pass', $summary['by_gp']['pass']],
        ['border', '🟡 Borderline', $summary['by_gp']['border']],
        ['fail', '🔴 Fail', $summary['by_gp']['fail']],
    ];
    foreach ($tabs as [$fv, $fl, $fc]):
        $active = ($filter === $fv || ($fv === '' && $filter === 'all'));
    ?>
    <a href="?id=<?= $promotionId ?>&f=<?= urlencode($fv ?: 'all') ?>"
        class="px-3 py-1.5 rounded-full text-xs font-bold transition
        <?= $active ? 'text-white shadow' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>"
        <?= $active ? 'style="background:#E60023"' : '' ?>>
        <?= htmlspecialchars($fl) ?> <span class="<?= $active ? 'opacity-80' : 'text-gray-400' ?>">(<?= number_format((int)$fc) ?>)</span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Product table -->
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-gray-800 text-sm">สินค้า <span class="text-gray-400 font-normal">(<?= count($products) ?>)</span></h3>
        <?php if (empty($products) && $summary['total'] === 0): ?>
        <span class="text-xs text-amber-600 font-semibold"><i class="fas fa-triangle-exclamation mr-1"></i> กด "Analyze from ERP" ก่อน</span>
        <?php endif; ?>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-2.5 text-left">สินค้า</th>
                    <th class="px-4 py-2.5 text-right">ต้นทุน</th>
                    <th class="px-4 py-2.5 text-right">ราคาขาย</th>
                    <th class="px-4 py-2.5 text-right">ราคาโปร/ชิ้น</th>
                    <th class="px-4 py-2.5 text-center w-36">GP%</th>
                    <th class="px-4 py-2.5 text-center">สถานะ</th>
                    <th class="px-4 py-2.5 text-center">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($products)): ?>
                <tr><td colspan="7" class="px-4 py-12 text-center text-gray-400">
                    <?= $summary['total'] === 0
                        ? 'ยังไม่มีข้อมูล — กด "Analyze from ERP" ด้านบนเพื่อดึงสินค้า'
                        : 'ไม่มีสินค้าในฟิลเตอร์นี้' ?>
                </td></tr>
                <?php else: foreach ($products as $row):
                    $gp = (float) ($row['gp_percent'] ?? 0);
                    $gpSt = (string) ($row['gp_status'] ?? 'fail');
                    $gc = $gpColors[$gpSt] ?? $gpColors['fail'];
                    $pStatus = (string) ($row['status'] ?? 'suggested');
                    $rowCls = $pStatus === 'confirmed' ? 'bg-emerald-50/40' : ($pStatus === 'excluded' ? 'opacity-50' : '');
                    $statusBadgeCls = match($pStatus) {
                        'confirmed' => 'bg-emerald-100 text-emerald-700',
                        'excluded'  => 'bg-gray-100 text-gray-500',
                        default     => 'bg-blue-50 text-blue-600',
                    };
                    $actions = $statusBtn[$pStatus] ?? [];
                ?>
                <tr class="hover:bg-gray-50/80 <?= $rowCls ?>">
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-gray-800 text-xs"><?= htmlspecialchars(mb_substr((string)$row['product_name'], 0, 60)) ?></div>
                        <div class="text-[10px] font-mono text-gray-400"><?= htmlspecialchars((string)($row['erp_sku'] ?? '')) ?></div>
                    </td>
                    <td class="px-4 py-2.5 text-right font-bold text-gray-700">
                        <?= $row['cost'] !== null ? '฿' . number_format((float)$row['cost'], 2) : '—' ?>
                    </td>
                    <td class="px-4 py-2.5 text-right text-gray-500">
                        <?= $row['regular_price'] !== null ? '฿' . number_format((float)$row['regular_price'], 2) : '—' ?>
                    </td>
                    <td class="px-4 py-2.5 text-right font-bold" style="color:#E60023">
                        ฿<?= number_format((float)$row['promo_price_per_item'], 2) ?>
                    </td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-gray-100 rounded-full h-2">
                                <div class="h-2 rounded-full" style="width:<?= min(100, max(0, $gp)) ?>%; background:<?= $gc['bar'] ?>"></div>
                            </div>
                            <span class="w-14 text-right text-xs font-bold" style="color:<?= $gc['bar'] ?>"><?= number_format($gp, 1) ?>%</span>
                        </div>
                        <div class="text-center mt-0.5">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold <?= $gc['badge'] ?>"><?= $gc['label'] ?></span>
                        </div>
                    </td>
                    <td class="px-4 py-2.5 text-center">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $statusBadgeCls ?>"><?= ucfirst($pStatus) ?></span>
                    </td>
                    <td class="px-4 py-2.5 text-center">
                        <div class="flex gap-1 justify-center flex-wrap">
                            <?php foreach ($actions as $newSt => $btnCfg): ?>
                            <form method="POST">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="form_action" value="set_status">
                                <input type="hidden" name="pp_id" value="<?= (int)$row['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= htmlspecialchars($newSt === 'reset' ? 'suggested' : $newSt) ?>">
                                <button type="submit" class="px-2 py-1 rounded text-[10px] font-bold <?= $btnCfg['cls'] ?>"><?= $btnCfg['label'] ?></button>
                            </form>
                            <?php endforeach; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
