<?php
$pageTitle = 'Campaign Report (Deprecated)';
require_once __DIR__ . '/includes/header.php';

require_once dirname(__DIR__) . '/includes/analytics_dashboard_queries.php';
?>

<div class="mb-5 rounded-2xl p-5 border border-rose-200 bg-gradient-to-br from-rose-50 to-amber-50">
    <div class="flex items-start gap-3">
        <div class="w-11 h-11 bg-rose-500 text-white rounded-xl flex items-center justify-center flex-shrink-0"><i class="fas fa-triangle-exclamation"></i></div>
        <div class="flex-1">
            <div class="font-bold text-rose-900 text-base">Campaign Report ถูกย้ายแล้ว</div>
            <p class="text-sm text-rose-800 mt-1">การวิเคราะห์แคมเปญย้ายไปที่ <a href="review-campaign-dashboard.php" class="font-bold underline hover:text-rose-600">Review Campaign Dashboard</a> ซึ่งดึง Sales Uplift จาก ChangSiam ERP โดยตรง — แม่นยำกว่า และไม่ต้องอัปโหลด Excel</p>
            <p class="text-xs text-rose-700 mt-2">หน้านี้ยังเปิดอยู่ชั่วคราวเพื่อให้ดูข้อมูลเก่าได้ แต่จะไม่มีการอัปเดต Excel campaign อีกต่อไป</p>
            <div class="mt-3 flex gap-2">
                <a href="review-campaign-dashboard.php" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold rounded-lg transition"><i class="fas fa-arrow-right mr-1"></i> เปิด Review Campaign Dashboard</a>
                <a href="analytics-dashboard.php" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-lg hover:bg-gray-50 transition">Analytics Dashboard</a>
            </div>
        </div>
    </div>
</div>

<?php

$ready = AnalyticsDashboardQueries::tablesExist($pdo);
$f = AnalyticsDashboardQueries::parseFilters();
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$rows = [];
$total = 0;

if ($ready) {
    $w = ['(start_date IS NULL OR start_date <= ?)', '(end_date IS NULL OR end_date >= ?)'];
    $p = [$f['to'], $f['from']];
    if ($f['branch'] !== '') {
        $w[] = 'branch = ?';
        $p[] = $f['branch'];
    }
    if ($f['campaign'] !== '') {
        $w[] = 'campaign_name = ?';
        $p[] = $f['campaign'];
    }
    $where = implode(' AND ', $w);

    $st = $pdo->prepare("SELECT COUNT(*) FROM campaign_data WHERE {$where}");
    $st->execute($p);
    $total = (int) $st->fetchColumn();

    $st = $pdo->prepare("SELECT * FROM campaign_data WHERE {$where} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}");
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
}

$qBase = array_filter([
    'date_from' => $f['from'],
    'date_to' => $f['to'],
    'branch' => $f['branch'],
    'campaign' => $f['campaign'],
]);
$pages = $total > 0 ? (int) ceil($total / $perPage) : 1;
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
        <span class="w-10 h-10 rounded-xl flex items-center justify-center text-white" style="background:#E60023"><i class="fas fa-bullhorn"></i></span>
        Campaign data (Excel)
    </h2>
    <a href="analytics-dashboard.php?<?= htmlspecialchars(http_build_query($qBase)) ?>" class="text-sm font-semibold" style="color:#E60023">← Analytics Dashboard</a>
</div>

<?php if (!$ready): ?>
<div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-amber-900 text-sm">Import <code>database_analytics.sql</code> first.</div>
<?php else: ?>

<form method="get" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 mb-4 flex flex-wrap gap-3 items-end">
    <input type="hidden" name="p" value="1">
    <div>
        <label class="text-xs text-gray-500 font-semibold block mb-1">From</label>
        <input type="date" name="date_from" value="<?= htmlspecialchars($f['from']) ?>" class="border rounded-lg px-3 py-2 text-sm">
    </div>
    <div>
        <label class="text-xs text-gray-500 font-semibold block mb-1">To</label>
        <input type="date" name="date_to" value="<?= htmlspecialchars($f['to']) ?>" class="border rounded-lg px-3 py-2 text-sm">
    </div>
    <div>
        <label class="text-xs text-gray-500 font-semibold block mb-1">Branch</label>
        <select name="branch" class="border rounded-lg px-3 py-2 text-sm bg-white min-w-[130px]">
            <option value="">All</option>
            <?php foreach (AnalyticsDashboardQueries::distinctBranches($pdo) as $b): ?>
            <option value="<?= htmlspecialchars($b) ?>" <?= $f['branch'] === $b ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="text-xs text-gray-500 font-semibold block mb-1">Campaign</label>
        <select name="campaign" class="border rounded-lg px-3 py-2 text-sm bg-white min-w-[160px]">
            <option value="">All</option>
            <?php foreach (AnalyticsDashboardQueries::distinctCampaigns($pdo) as $cn): ?>
            <option value="<?= htmlspecialchars($cn) ?>" <?= $f['campaign'] === $cn ? 'selected' : '' ?>><?= htmlspecialchars($cn) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="px-4 py-2 rounded-lg text-white text-sm font-bold" style="background:#E60023">Filter</button>
</form>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-4 py-3 border-b border-gray-100 text-sm text-gray-500"><?= number_format($total) ?> rows</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-3 py-2">Campaign</th>
                    <th class="px-3 py-2">Code</th>
                    <th class="px-3 py-2">Type</th>
                    <th class="px-3 py-2">Branch</th>
                    <th class="px-3 py-2">Start</th>
                    <th class="px-3 py-2">End</th>
                    <th class="px-3 py-2 text-right">Sales</th>
                    <th class="px-3 py-2 text-right">Disc</th>
                    <th class="px-3 py-2 text-right">Net</th>
                    <th class="px-3 py-2 text-right">Tax</th>
                    <th class="px-3 py-2 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($rows as $r): ?>
                <tr class="hover:bg-gray-50/80">
                    <td class="px-3 py-2 font-medium text-gray-800"><?= htmlspecialchars($r['campaign_name'] ?? '') ?></td>
                    <td class="px-3 py-2 font-mono"><?= htmlspecialchars($r['campaign_code'] ?? '') ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['campaign_type'] ?? '') ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['branch'] ?? '') ?></td>
                    <td class="px-3 py-2 whitespace-nowrap"><?= htmlspecialchars($r['start_date'] ?? '') ?></td>
                    <td class="px-3 py-2 whitespace-nowrap"><?= htmlspecialchars($r['end_date'] ?? '') ?></td>
                    <td class="px-3 py-2 text-right">฿<?= number_format((float) ($r['total_sales'] ?? 0), 0) ?></td>
                    <td class="px-3 py-2 text-right">฿<?= number_format((float) ($r['total_discount'] ?? 0), 0) ?></td>
                    <td class="px-3 py-2 text-right font-bold" style="color:#E60023">฿<?= number_format((float) ($r['net_sales'] ?? 0), 0) ?></td>
                    <td class="px-3 py-2 text-right">฿<?= number_format((float) ($r['tax_amount'] ?? 0), 0) ?></td>
                    <td class="px-3 py-2 text-right">฿<?= number_format((float) ($r['grand_total'] ?? 0), 0) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($rows)): ?>
                <tr><td colspan="11" class="px-4 py-10 text-center text-gray-400">No rows — upload Campaign Report.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-100 flex gap-2 flex-wrap">
        <?php for ($i = 1; $i <= min($pages, 20); $i++):
            $q = http_build_query(array_merge($qBase, ['p' => $i]));
        ?>
        <a href="?<?= htmlspecialchars($q) ?>" class="px-3 py-1 rounded-lg text-sm <?= $i === $page ? 'text-white font-bold' : 'bg-gray-100 text-gray-600' ?>" <?= $i === $page ? 'style="background:#E60023"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
