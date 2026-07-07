<?php
$pageTitle = 'Sales Report';
require_once __DIR__ . '/includes/header.php';

require_once dirname(__DIR__) . '/includes/analytics_dashboard_queries.php';

$ready = AnalyticsDashboardQueries::tablesExist($pdo);
$f = AnalyticsDashboardQueries::parseFilters();
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$rows = [];
$total = 0;

if ($ready) {
    [$where, $params] = AnalyticsDashboardQueries::salesWhereSql($f);
    $st = $pdo->prepare("SELECT COUNT(*) FROM sales_data WHERE {$where}");
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    $st = $pdo->prepare("SELECT * FROM sales_data WHERE {$where} ORDER BY sale_date DESC, id DESC LIMIT {$perPage} OFFSET {$offset}");
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
}

$qBase = array_filter([
    'date_from' => $f['from'],
    'date_to' => $f['to'],
    'branch' => $f['branch'],
    'country' => $f['country'],
]);
$pages = $total > 0 ? (int) ceil($total / $perPage) : 1;
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
        <span class="w-10 h-10 rounded-xl flex items-center justify-center text-white" style="background:#E60023"><i class="fas fa-table"></i></span>
        Sales data (Excel)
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
        <label class="text-xs text-gray-500 font-semibold block mb-1">Country</label>
        <select name="country" class="border rounded-lg px-3 py-2 text-sm bg-white min-w-[130px]">
            <option value="">All</option>
            <?php foreach (AnalyticsDashboardQueries::distinctCountries($pdo) as $c): ?>
            <option value="<?= htmlspecialchars($c) ?>" <?= $f['country'] === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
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
                    <th class="px-3 py-2 whitespace-nowrap">Bill</th>
                    <th class="px-3 py-2">Date</th>
                    <th class="px-3 py-2">Branch</th>
                    <th class="px-3 py-2">Country</th>
                    <th class="px-3 py-2 text-right">Total</th>
                    <th class="px-3 py-2 text-right">Disc</th>
                    <th class="px-3 py-2">Pay</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($rows as $r): ?>
                <tr class="hover:bg-gray-50/80">
                    <td class="px-3 py-2 font-mono"><?= htmlspecialchars($r['bill_no']) ?></td>
                    <td class="px-3 py-2 whitespace-nowrap"><?= htmlspecialchars($r['sale_date']) ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['branch'] ?? '') ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['country'] ?? '') ?></td>
                    <td class="px-3 py-2 text-right font-semibold">฿<?= number_format((float) $r['total_amount'], 0) ?></td>
                    <td class="px-3 py-2 text-right">฿<?= number_format((float) $r['discount'], 0) ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['payment_method'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">No rows — adjust filters or upload Sales Report.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-100 flex gap-2 flex-wrap">
        <?php
        for ($i = 1; $i <= min($pages, 20); $i++):
            $q = http_build_query(array_merge($qBase, ['p' => $i]));
        ?>
        <a href="?<?= htmlspecialchars($q) ?>" class="px-3 py-1 rounded-lg text-sm <?= $i === $page ? 'text-white font-bold' : 'bg-gray-100 text-gray-600' ?>" <?= $i === $page ? 'style="background:#E60023"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($pages > 20): ?><span class="text-gray-400 text-sm py-1">…</span><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
