<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'Dashboard รีวิว Google Map' : 'Google Review Campaign Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/review_campaign_helpers.php';
require_once __DIR__ . '/../includes/review_campaign_queries.php';
require_once __DIR__ . '/../includes/erp_widgets.php';

$q = new ReviewCampaignQueries($pdo);
if (!$q->tablesExist()) {
    echo '<div class="bg-amber-50 border border-amber-300 rounded-xl p-6 text-amber-800">Tables not found. Run <code>database_review_campaign.sql</code> first.</div>';
    require_once __DIR__ . '/includes/footer.php'; exit;
}

$f        = $q->parseFilters();
$kpi      = $q->kpiSummary($f);
$funnel   = $q->funnelSteps($f);
$daily    = $q->dailyTrend($f, 30);
$branches = $q->topBranches($f, 10);
$staff    = $q->topStaff($f, 10);
$countries = $q->countryBreakdown($f, 15);
$ratings  = $q->ratingDistribution($f);
$campaigns = $q->allCampaigns();
$countryAnswers = $q->answerBreakdown($f, 'customer_country', 10);
$thailandVisits = $q->answerBreakdown($f, 'thailand_visit_count', 10);
$shopVisits = $q->answerBreakdown($f, 'shop_visit_count', 10);
$shoppingFor = $q->answerBreakdown($f, 'shopping_for', 10);
$discoverySources = $q->answerBreakdown($f, 'discovery_source', 10);
$recentClaims = $q->recentClaimsWithAnswers($f, 25);

$topBranch = !empty($branches[0]['name_en']) ? $branches[0]['name_en'] : ($branches[0]['name_th'] ?? '—');
$topStaff  = $staff[0]['name'] ?? '—';
$topCountry = $countryAnswers[0]['label'] ?? '—';
$topSource = $discoverySources[0]['label'] ?? '—';
$firstThailand = 0;
foreach ($thailandVisits as $row) {
    if (($row['label'] ?? '') === 'First time') $firstThailand = (int)$row['total'];
}
$firstShop = 0;
foreach ($shopVisits as $row) {
    if (($row['label'] ?? '') === 'First time') $firstShop = (int)$row['total'];
}

function fmtNum(int $n): string { return number_format($n); }

// ── ERP uplift integration ────────────────────────────────────────────────
$erpUplift = [];
$erpUpliftWindow = null;
if (erp_widgets_enabled() && !empty($branches)) {
    $dFrom = $f['dateFrom'] ?: date('Y-m-d', strtotime('-29 days'));
    $dTo   = $f['dateTo']   ?: date('Y-m-d');
    $ts1 = strtotime($dFrom);
    $ts2 = strtotime($dTo);
    if ($ts1 && $ts2 && $ts2 >= $ts1) {
        $len = max(1, (int) (($ts2 - $ts1) / 86400) + 1);
        $priorTo = date('Y-m-d', strtotime($dFrom . ' -1 day'));
        $priorFrom = date('Y-m-d', strtotime($priorTo . ' -' . ($len - 1) . ' days'));
        $erpUpliftWindow = compact('dFrom', 'dTo', 'priorFrom', 'priorTo', 'len');

        $during = erp_sales_by_branch($dFrom, $dTo);
        $prior  = erp_sales_by_branch($priorFrom, $priorTo);

        // Build a fuzzy lookup so review store_locations match ERP branch names.
        $erpMap = [];
        try {
            $rows = $pdo->query('SELECT erp_branch_id, erp_name, erp_shortcode, local_store_location_id FROM erp_branch_map')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $erpMap[(int) $r['erp_branch_id']] = $r;
            }
        } catch (Throwable $e) { /* table may not exist */ }

        $lookupByLocalId = [];
        foreach ($erpMap as $erpBranchId => $r) {
            if (!empty($r['local_store_location_id'])) {
                $lookupByLocalId[(int) $r['local_store_location_id']] = (int) $erpBranchId;
            }
        }

        $bySc = [];
        foreach ($during as $r) {
            $key = strtoupper(trim((string) ($r['shortcode'] ?? '')));
            if ($key !== '') $bySc['sc:' . $key] = $r;
            $bySc['name:' . mb_strtolower(trim((string) ($r['name'] ?? '')))] = $r;
        }
        $bySc2 = [];
        foreach ($prior as $r) {
            $key = strtoupper(trim((string) ($r['shortcode'] ?? '')));
            if ($key !== '') $bySc2['sc:' . $key] = $r;
            $bySc2['name:' . mb_strtolower(trim((string) ($r['name'] ?? '')))] = $r;
        }

        foreach ($branches as $b) {
            $bId = (int) ($b['id'] ?? 0);
            $bName = trim((string) ($b['name_en'] ?: $b['name_th'] ?: ''));
            $bNameLow = mb_strtolower($bName);

            $rev = 0.0; $revPrev = 0.0; $orders = 0; $ordersPrev = 0; $matched = false;
            $erpBranchId = $lookupByLocalId[$bId] ?? 0;
            if ($erpBranchId > 0) {
                $erpName = trim((string) ($erpMap[$erpBranchId]['erp_name'] ?? ''));
                $erpSc = strtoupper(trim((string) ($erpMap[$erpBranchId]['erp_shortcode'] ?? '')));
                if ($erpSc !== '' && isset($bySc['sc:' . $erpSc])) {
                    $row = $bySc['sc:' . $erpSc]; $rev = (float) $row['revenue']; $orders = (int) $row['orders']; $matched = true;
                    if (isset($bySc2['sc:' . $erpSc])) { $revPrev = (float) $bySc2['sc:' . $erpSc]['revenue']; $ordersPrev = (int) $bySc2['sc:' . $erpSc]['orders']; }
                } elseif ($erpName !== '' && isset($bySc['name:' . mb_strtolower($erpName)])) {
                    $row = $bySc['name:' . mb_strtolower($erpName)]; $rev = (float) $row['revenue']; $orders = (int) $row['orders']; $matched = true;
                    if (isset($bySc2['name:' . mb_strtolower($erpName)])) { $revPrev = (float) $bySc2['name:' . mb_strtolower($erpName)]['revenue']; $ordersPrev = (int) $bySc2['name:' . mb_strtolower($erpName)]['orders']; }
                }
            }
            if (!$matched && $bNameLow !== '' && isset($bySc['name:' . $bNameLow])) {
                $row = $bySc['name:' . $bNameLow]; $rev = (float) $row['revenue']; $orders = (int) $row['orders']; $matched = true;
                if (isset($bySc2['name:' . $bNameLow])) { $revPrev = (float) $bySc2['name:' . $bNameLow]['revenue']; $ordersPrev = (int) $bySc2['name:' . $bNameLow]['orders']; }
            }

            $upliftPct = $revPrev > 0 ? (($rev / $revPrev) - 1) * 100 : null;
            $erpUplift[] = [
                'branch_id'   => $bId,
                'name'        => $bName ?: '—',
                'scans'       => (int) $b['scans'],
                'gifts'       => (int) $b['gifts'],
                'revenue'     => $rev,
                'revenue_prev'=> $revPrev,
                'orders'      => $orders,
                'orders_prev' => $ordersPrev,
                'uplift_pct'  => $upliftPct,
                'matched'     => $matched,
            ];
        }

        // Sort by uplift desc (matched first, then by absolute revenue).
        usort($erpUplift, static function ($a, $b) {
            if ($a['matched'] !== $b['matched']) return $b['matched'] <=> $a['matched'];
            $au = $a['uplift_pct'] ?? -9999;
            $bu = $b['uplift_pct'] ?? -9999;
            if ($au === $bu) return $b['revenue'] <=> $a['revenue'];
            return $bu <=> $au;
        });
    }
}

$erpTotalRev = 0.0; $erpTotalRevPrev = 0.0; $erpMatchedCount = 0;
foreach ($erpUplift as $u) {
    if (empty($u['matched'])) continue;
    $erpMatchedCount++;
    $erpTotalRev += (float) $u['revenue'];
    $erpTotalRevPrev += (float) $u['revenue_prev'];
}
$erpOverallUplift = $erpTotalRevPrev > 0 ? (($erpTotalRev / $erpTotalRevPrev) - 1) * 100 : null;
?>

<!-- Filters -->
<form method="get" class="bg-white rounded-xl border border-gray-100 shadow-sm px-4 py-3 mb-6 flex flex-wrap gap-3 items-end text-sm">
    <div>
        <label class="block text-xs text-gray-400 mb-1">Campaign</label>
        <select name="campaign_id" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
            <option value="">All campaigns</option>
            <?php foreach ($campaigns as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $f['campaignId'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name_en'] ?: $c['slug']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-xs text-gray-400 mb-1">From</label>
        <input type="date" name="date_from" value="<?= e($f['dateFrom']) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
    </div>
    <div>
        <label class="block text-xs text-gray-400 mb-1">To</label>
        <input type="date" name="date_to" value="<?= e($f['dateTo']) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
    </div>
    <button type="submit" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-medium">
        <i class="fas fa-filter mr-1"></i><?= $adLang === 'th' ? 'กรอง' : 'Filter' ?>
    </button>
    <a href="review-campaign-dashboard.php" class="px-4 py-2 border border-gray-200 rounded-lg text-gray-500 text-sm hover:bg-gray-50"><?= $adLang === 'th' ? 'ล้าง' : 'Clear' ?></a>
    <a href="review-campaigns.php" class="ml-auto text-xs text-gray-400 hover:text-gray-600 self-center"><i class="fas fa-cog mr-1"></i>Manage campaigns</a>
</form>

<!-- KPI Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php
    $kpiCards = [
        ['label' => 'QR Scan',                'value' => fmtNum($kpi['qr_scans']),        'icon' => 'fa-qrcode',         'color' => 'text-blue-600',   'bg' => 'bg-blue-50'],
        ['label' => 'Open Google Review',     'value' => fmtNum($kpi['maps_opened']),      'icon' => 'fab fa-google',     'color' => 'text-sky-600',    'bg' => 'bg-sky-50'],
        ['label' => 'Est. Posted Reviews',    'value' => fmtNum($kpi['est_posted']),       'icon' => 'fa-star',           'color' => 'text-yellow-600', 'bg' => 'bg-yellow-50'],
        ['label' => 'Conversion Rate',        'value' => $kpi['conversion_rate'] . '%',    'icon' => 'fa-percent',        'color' => 'text-green-600',  'bg' => 'bg-green-50'],
        ['label' => 'Gift Claimed',           'value' => fmtNum($kpi['gift_claimed']),     'icon' => 'fa-gift',           'color' => 'text-rose-600',   'bg' => 'bg-rose-50'],
        ['label' => 'Avg Rating',             'value' => $kpi['avg_rating'] ?? '—',        'icon' => 'fa-star-half-alt',  'color' => 'text-amber-600',  'bg' => 'bg-amber-50'],
        ['label' => 'Top Branch',             'value' => $topBranch,                       'icon' => 'fa-map-marker-alt', 'color' => 'text-purple-600', 'bg' => 'bg-purple-50'],
        ['label' => 'Top Staff',              'value' => $topStaff,                        'icon' => 'fa-user',           'color' => 'text-teal-600',   'bg' => 'bg-teal-50'],
        ['label' => 'Top Country',            'value' => $topCountry,                      'icon' => 'fa-globe',          'color' => 'text-sky-600',    'bg' => 'bg-sky-50'],
        ['label' => 'First-time Thailand',    'value' => fmtNum($firstThailand),           'icon' => 'fa-plane-arrival',  'color' => 'text-indigo-600', 'bg' => 'bg-indigo-50'],
        ['label' => 'First-time Shop',        'value' => fmtNum($firstShop),               'icon' => 'fa-store',          'color' => 'text-pink-600',   'bg' => 'bg-pink-50'],
        ['label' => 'Top Discovery',          'value' => $topSource,                       'icon' => 'fa-bullhorn',       'color' => 'text-orange-600', 'bg' => 'bg-orange-50'],
    ];
    foreach ($kpiCards as $card): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 flex items-center gap-3 stat-card transition-all">
        <div class="w-11 h-11 rounded-xl <?= $card['bg'] ?> flex items-center justify-center flex-shrink-0">
            <i class="fas <?= $card['icon'] ?> <?= $card['color'] ?> text-lg"></i>
        </div>
        <div class="min-w-0">
            <p class="text-xs text-gray-400 truncate"><?= $card['label'] ?></p>
            <p class="text-xl font-extrabold text-gray-800 truncate"><?= e($card['value']) ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Charts row -->
<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <!-- Funnel -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-filter text-brand-600 mr-2"></i>Conversion Funnel</h3>
        <div class="space-y-2">
            <?php
            $steps = [
                ['label' => 'QR Scan',          'val' => (int)($funnel['scans'] ?? 0)],
                ['label' => 'Branch Selected',  'val' => (int)($funnel['branch_selected'] ?? 0)],
                ['label' => 'Feedback Done',    'val' => (int)($funnel['feedback_selected'] ?? 0)],
                ['label' => 'Text Copied',      'val' => (int)($funnel['text_copied'] ?? 0)],
                ['label' => 'Maps Opened',      'val' => (int)($funnel['maps_opened'] ?? 0)],
                ['label' => 'Posted Review',    'val' => (int)($funnel['posted'] ?? 0)],
                ['label' => 'Gift Claimed',     'val' => (int)($funnel['claimed'] ?? 0)],
            ];
            $max = max(1, $steps[0]['val']);
            foreach ($steps as $i => $step):
                $pct = round($step['val'] / $max * 100);
                $colors = ['bg-blue-500','bg-sky-400','bg-indigo-400','bg-amber-400','bg-orange-400','bg-green-500','bg-rose-500'];
                $color  = $colors[$i] ?? 'bg-gray-400';
            ?>
            <div>
                <div class="flex justify-between text-xs text-gray-500 mb-0.5">
                    <span><?= $step['label'] ?></span>
                    <span class="font-semibold"><?= number_format($step['val']) ?></span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-5 overflow-hidden">
                    <div class="<?= $color ?> h-5 rounded-full flex items-center justify-end pr-2 text-white text-[10px] font-bold transition-all" style="width:<?= max(4, $pct) ?>%"><?= $pct ?>%</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Daily trend -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 lg:col-span-2">
        <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-chart-line text-blue-500 mr-2"></i>30-Day Trend</h3>
        <canvas id="trendChart" height="120"></canvas>
    </div>
</div>

<?php if (!empty($erpUplift) && $erpUpliftWindow): ?>
<!-- Sales Uplift (ERP) -->
<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-6">
    <div class="px-5 py-3 border-b border-gray-100 bg-gradient-to-r from-emerald-50 to-cyan-50 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-gray-800 text-sm"><i class="fas fa-arrow-trend-up text-emerald-500 mr-1"></i> Sales uplift vs. previous period (live from ERP)</h3>
            <p class="text-[11px] text-gray-500 mt-0.5">Campaign window: <span class="font-mono"><?= e($erpUpliftWindow['dFrom']) ?> → <?= e($erpUpliftWindow['dTo']) ?></span> · Previous: <span class="font-mono"><?= e($erpUpliftWindow['priorFrom']) ?> → <?= e($erpUpliftWindow['priorTo']) ?></span> · <?= (int) $erpUpliftWindow['len'] ?> days each</p>
        </div>
        <div class="text-right">
            <div class="text-[10px] uppercase tracking-wider text-gray-400 font-bold">Overall uplift</div>
            <?php if ($erpOverallUplift === null): ?>
            <div class="text-xl font-black text-gray-400">—</div>
            <?php else:
                $cls = $erpOverallUplift >= 0 ? 'text-emerald-600' : 'text-red-600';
            ?>
            <div class="text-2xl font-black <?= $cls ?>"><?= ($erpOverallUplift >= 0 ? '+' : '') . number_format($erpOverallUplift, 1) ?>%</div>
            <div class="text-[10px] text-gray-500">฿<?= number_format($erpTotalRev, 0) ?> vs ฿<?= number_format($erpTotalRevPrev, 0) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-3 py-2 text-left">Branch</th>
                    <th class="px-3 py-2 text-right">Scans</th>
                    <th class="px-3 py-2 text-right">Gifts</th>
                    <th class="px-3 py-2 text-right">Revenue (during)</th>
                    <th class="px-3 py-2 text-right">Revenue (prior)</th>
                    <th class="px-3 py-2 text-right">Uplift</th>
                    <th class="px-3 py-2 text-right">Orders Δ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($erpUplift as $u):
                    $up = $u['uplift_pct'];
                    $orderDelta = $u['orders'] - $u['orders_prev'];
                    $upCls = $up === null ? 'text-gray-400' : ($up >= 0 ? 'text-emerald-600' : 'text-red-600');
                ?>
                <tr class="hover:bg-emerald-50/40 <?= empty($u['matched']) ? 'opacity-60' : '' ?>">
                    <td class="px-3 py-2">
                        <span class="font-bold text-gray-800"><?= e($u['name']) ?></span>
                        <?php if (empty($u['matched'])): ?>
                        <span class="ml-1 text-[10px] text-amber-700 bg-amber-100 px-1.5 py-0.5 rounded font-bold" title="No erp_branch_map row for this store_location">Not mapped</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-2 text-right text-gray-600"><?= number_format($u['scans']) ?></td>
                    <td class="px-3 py-2 text-right text-gray-600"><?= number_format($u['gifts']) ?></td>
                    <td class="px-3 py-2 text-right font-bold text-gray-800">฿<?= number_format($u['revenue'], 0) ?></td>
                    <td class="px-3 py-2 text-right text-gray-500">฿<?= number_format($u['revenue_prev'], 0) ?></td>
                    <td class="px-3 py-2 text-right font-black <?= $upCls ?>">
                        <?= $up === null ? '—' : (($up >= 0 ? '+' : '') . number_format($up, 1) . '%') ?>
                    </td>
                    <td class="px-3 py-2 text-right text-gray-600"><?= ($orderDelta >= 0 ? '+' : '') . number_format($orderDelta) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="px-5 py-2 border-t border-gray-100 text-[10px] text-gray-400 bg-gray-50/50">
        Branches without an <code>erp_branch_map</code> entry show "Not mapped". Set the mapping under <a href="erp-status.php" class="text-cyan-600 hover:underline">ERP Sync</a> after running <code>cron/sync_branches.php</code>.
    </div>
</div>
<?php endif; ?>

<!-- Branch / Staff / Country -->
<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <!-- Top Branches -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-3"><i class="fas fa-map-marker-alt text-purple-500 mr-2"></i>Top Branches</h3>
        <?php if (empty($branches)): ?>
        <p class="text-xs text-gray-400 text-center py-6">No data yet</p>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach (array_slice($branches, 0, 8) as $i => $b):
                $bName = $b['name_en'] ?: $b['name_th'] ?: '—';
                $maxB  = max(1, $branches[0]['scans']);
                $pct   = round($b['scans'] / $maxB * 100);
            ?>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-gray-400 w-4"><?= $i+1 ?></span>
                <div class="flex-1 min-w-0">
                    <div class="flex justify-between text-xs mb-0.5">
                        <span class="truncate text-gray-700"><?= e($bName) ?></span>
                        <span class="font-semibold text-gray-500 ml-2"><?= number_format($b['gifts']) ?> <i class="fas fa-gift text-rose-400"></i></span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div class="bg-purple-400 h-2 rounded-full" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Top Staff -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-3"><i class="fas fa-user text-teal-500 mr-2"></i>Top Staff</h3>
        <?php if (empty($staff)): ?>
        <p class="text-xs text-gray-400 text-center py-6">No data yet</p>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach (array_slice($staff, 0, 8) as $i => $s):
                $sName  = $s['name'] ?: $s['staff_code'] ?: '—';
                $branch = $s['branch_name_en'] ?: $s['branch_name_th'] ?: '';
                $maxS   = max(1, $staff[0]['scans']);
                $pct    = round($s['scans'] / $maxS * 100);
            ?>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-gray-400 w-4"><?= $i+1 ?></span>
                <div class="flex-1 min-w-0">
                    <div class="flex justify-between text-xs mb-0.5">
                        <span class="truncate text-gray-700"><?= e($sName) ?> <span class="text-gray-400"><?= $branch ? '· ' . e($branch) : '' ?></span></span>
                        <span class="font-semibold text-gray-500 ml-2"><?= number_format($s['gifts']) ?> <i class="fas fa-gift text-rose-400"></i></span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div class="bg-teal-400 h-2 rounded-full" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Country / Language -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-3"><i class="fas fa-globe text-sky-500 mr-2"></i>Customer Origin</h3>
        <canvas id="countryChart" height="180"></canvas>
    </div>
</div>

<!-- Customer insights -->
<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-3"><i class="fas fa-bullhorn text-orange-500 mr-2"></i>Discovery Sources</h3>
        <canvas id="discoveryChart" height="180"></canvas>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-3"><i class="fas fa-plane-arrival text-indigo-500 mr-2"></i>Thailand Visits</h3>
        <div class="space-y-2">
            <?php foreach ($thailandVisits as $row): ?>
            <div class="flex justify-between text-sm border-b border-gray-50 pb-1">
                <span class="text-gray-600"><?= e($row['label']) ?></span>
                <span class="font-bold text-gray-800"><?= number_format((int)$row['total']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($thailandVisits)): ?><p class="text-xs text-gray-400 text-center py-6">No answers yet</p><?php endif; ?>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-3"><i class="fas fa-store text-pink-500 mr-2"></i>Shop Visits</h3>
        <div class="space-y-2">
            <?php foreach ($shopVisits as $row): ?>
            <div class="flex justify-between text-sm border-b border-gray-50 pb-1">
                <span class="text-gray-600"><?= e($row['label']) ?></span>
                <span class="font-bold text-gray-800"><?= number_format((int)$row['total']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($shopVisits)): ?><p class="text-xs text-gray-400 text-center py-6">No answers yet</p><?php endif; ?>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-clipboard-list text-brand-600 mr-2"></i>Recent Claims With Customer Answers</h3>
    <?php if (empty($recentClaims)): ?>
    <p class="text-xs text-gray-400 text-center py-8">No claim answers yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-3 py-2 text-left">Code</th>
                    <th class="px-3 py-2 text-left">Branch / Staff</th>
                    <th class="px-3 py-2 text-left">Country</th>
                    <th class="px-3 py-2 text-left">Visits</th>
                    <th class="px-3 py-2 text-left">Source</th>
                    <th class="px-3 py-2 text-left">Contact</th>
                    <th class="px-3 py-2 text-right">Time</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($recentClaims as $row): ?>
                <tr>
                    <td class="px-3 py-2 font-mono font-bold text-brand-600"><?= e($row['claim_code']) ?></td>
                    <td class="px-3 py-2">
                        <div class="font-medium text-gray-700"><?= e($row['branch_name_en'] ?: $row['branch_name_th'] ?: '—') ?></div>
                        <div class="text-gray-400"><?= e($row['staff_name'] ?: '—') ?></div>
                    </td>
                    <td class="px-3 py-2"><?= e($row['customer_country'] ?: '—') ?></td>
                    <td class="px-3 py-2">
                        <div>TH: <?= e($row['thailand_visit_count'] ?: '—') ?></div>
                        <div>Shop: <?= e($row['shop_visit_count'] ?: '—') ?></div>
                    </td>
                    <td class="px-3 py-2"><?= e($row['discovery_source'] ?: '—') ?></td>
                    <td class="px-3 py-2"><?= e($row['customer_contact'] ?: $row['customer_email'] ?: '—') ?></td>
                    <td class="px-3 py-2 text-right text-gray-400"><?= $row['claim_generated_at'] ? date('d/m H:i', strtotime($row['claim_generated_at'])) : '—' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Rating distribution -->
<div class="grid lg:grid-cols-2 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-star text-yellow-400 mr-2"></i>Self-Reported Rating Distribution</h3>
        <div class="space-y-2">
            <?php
            $totalR = max(1, array_sum($ratings));
            for ($s = 5; $s >= 1; $s--):
                $cnt = $ratings[$s];
                $pct = round($cnt / $totalR * 100);
            ?>
            <div class="flex items-center gap-2">
                <span class="text-sm w-6 text-right font-semibold text-gray-600"><?= $s ?></span>
                <i class="fas fa-star text-yellow-400 text-sm"></i>
                <div class="flex-1 bg-gray-100 rounded-full h-4 overflow-hidden">
                    <div class="bg-yellow-400 h-4 rounded-full" style="width:<?= $pct ?>%"></div>
                </div>
                <span class="text-xs text-gray-500 w-10 text-right"><?= number_format($cnt) ?></span>
            </div>
            <?php endfor; ?>
        </div>
        <p class="text-xs text-gray-400 mt-3">Based on self-reported ratings (honor system — not Google API)</p>
    </div>

    <!-- Disclaimer box -->
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-5">
        <h3 class="font-semibold text-amber-800 text-sm mb-3"><i class="fas fa-circle-info mr-2"></i>Dashboard Notes for Management</h3>
        <ul class="text-xs text-amber-700 space-y-2 leading-relaxed list-disc list-inside">
            <li><strong>Estimated Posted Reviews</strong> ≠ รีวิวจริงบน Google — วัดจากปุ่ม "ฉันโพสต์แล้ว" (honor system)</li>
            <li><strong>Avg Rating</strong> = คะแนนที่ลูกค้าให้เอง ไม่ใช่ Google API</li>
            <li><strong>Google Review โตจริง</strong> → ดูที่ <a href="review-campaign-baseline.php" class="underline">Baseline Snapshots</a> เปรียบเทียบช่วงก่อน/ระหว่าง campaign</li>
            <li><strong>Conversion Rate</strong> = Gift Claimed ÷ Maps Opened</li>
        </ul>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
// Trend chart
const trendCtx = document.getElementById('trendChart').getContext('2d');
const trendData = <?= json_encode($daily, JSON_UNESCAPED_UNICODE) ?>;
new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: trendData.map(r => r.d),
        datasets: [
            { label: 'QR Scans', data: trendData.map(r => r.scans), borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.08)', tension: 0.4, fill: true, pointRadius: 2 },
            { label: 'Maps Opened', data: trendData.map(r => r.maps_opened), borderColor: '#f59e0b', tension: 0.4, pointRadius: 2 },
            { label: 'Gifts', data: trendData.map(r => r.gifts), borderColor: '#E30613', tension: 0.4, pointRadius: 2 },
        ]
    },
    options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }, scales: { y: { beginAtZero: true, ticks: { font: { size: 11 } } }, x: { ticks: { maxTicksLimit: 10, font: { size: 10 } } } } }
});

// Country chart
const countryCtx = document.getElementById('countryChart').getContext('2d');
const countryData = <?= json_encode($countries, JSON_UNESCAPED_UNICODE) ?>;
const countryColors = ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#f97316','#84cc16','#ec4899','#6366f1','#14b8a6','#a855f7','#d97706','#0ea5e9','#64748b'];
new Chart(countryCtx, {
    type: 'doughnut',
    data: {
        labels: countryData.map(r => r.country),
        datasets: [{ data: countryData.map(r => r.scans), backgroundColor: countryColors }]
    },
    options: {
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 }, padding: 6 } } },
        cutout: '60%',
    }
});

// Discovery chart
const discoveryCtx = document.getElementById('discoveryChart')?.getContext('2d');
if (discoveryCtx) {
    const discoveryData = <?= json_encode($discoverySources, JSON_UNESCAPED_UNICODE) ?>;
    new Chart(discoveryCtx, {
        type: 'doughnut',
        data: {
            labels: discoveryData.map(r => r.label),
            datasets: [{ data: discoveryData.map(r => r.total), backgroundColor: countryColors }]
        },
        options: {
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 }, padding: 6 } } },
            cutout: '60%',
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
