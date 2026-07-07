<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'Survey Dashboard' : 'Survey Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/survey_helpers.php';
require_once __DIR__ . '/../includes/survey_queries.php';

$q = new SurveyQueries($pdo);
if (!$q->tablesExist()) {
    echo '<div class="bg-amber-50 border border-amber-300 rounded-xl p-6 text-amber-800">Tables not found. Run <code>database_survey.sql</code> first.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$f = $q->parseFilters();
$campaigns = $q->allCampaigns();
$kpi = $q->kpiSummary($f);
$daily = $q->dailyTrend($f, 30);
$countries = $q->answerBreakdown($f, 1, 12);
$products = $q->answerBreakdown($f, 4, 12);
$reasons = $q->answerBreakdown($f, 5, 12);
$experience = $q->answerBreakdown($f, 7, 12);
$memorableExperience = $q->answerBreakdown($f, 8, 12);
$shippingInterest = $q->answerBreakdown($f, 10, 8);
$deliveryTypes = $q->answerBreakdown($f, 11, 12);
$hotelInterest = $q->answerBreakdown($f, 12, 8);
$shoppingProblems = $q->answerBreakdown($f, 13, 12);
$liveWatched = $q->answerBreakdown($f, 15, 8);
$livePlatforms = $q->answerBreakdown($f, 16, 10);
$liveStoreInterest = $q->answerBreakdown($f, 17, 8);
$liveContent = $q->answerBreakdown($f, 18, 12);
$liveShipInterest = $q->answerBreakdown($f, 19, 8);
$viralReasons = $q->answerBreakdown($f, 20, 12);
$socialPlatforms = $q->answerBreakdown($f, 21, 10);
$memberInterest = $q->answerBreakdown($f, 24, 8);
$memberBenefits = $q->answerBreakdown($f, 25, 12);
$memberChannels = $q->answerBreakdown($f, 26, 10);
$afterReturnOnlineInterest = $q->answerBreakdown($f, 27, 8);
$shippingByCountry = $q->countryInterest($f, 10, ['Yes', 'Maybe'], 10);
$liveByCountry = $q->countryInterest($f, 19, ['Very interested', 'Interested', 'Maybe'], 10);
$memberByCountry = $q->countryInterest($f, 24, ['Yes, definitely', 'Maybe'], 10);
$texts = $q->textAnswers($f, [22, 23], 20);
$recent = $q->recentResponses($f, 15);

function sv_fmt_num($n): string { return number_format((int)$n); }
function sv_top_label(array $rows): string { return $rows[0]['label'] ?? '—'; }
function sv_bar_list(array $rows, string $empty = 'No data yet'): void {
    if (empty($rows)) {
        echo '<p class="text-xs text-gray-400 text-center py-6">' . e($empty) . '</p>';
        return;
    }
    $max = max(1, (int)$rows[0]['total']);
    foreach ($rows as $row) {
        $pct = round(((int)$row['total']) / $max * 100);
        echo '<div class="mb-2">';
        echo '<div class="flex justify-between text-xs mb-1"><span class="text-gray-700 truncate pr-2">' . e($row['label']) . '</span><span class="font-bold text-gray-500">' . number_format((int)$row['total']) . '</span></div>';
        echo '<div class="h-2.5 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-brand-600 rounded-full" style="width:' . max(4, $pct) . '%"></div></div>';
        echo '</div>';
    }
}
?>

<form method="get" class="bg-white rounded-xl border border-gray-100 shadow-sm px-4 py-3 mb-6 flex flex-wrap gap-3 items-end text-sm">
    <div>
        <label class="block text-xs text-gray-400 mb-1">Campaign</label>
        <select name="campaign_id" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
            <option value="">All campaigns</option>
            <?php foreach ($campaigns as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $f['campaignId'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name_en'] ?: $c['slug']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div><label class="block text-xs text-gray-400 mb-1">From</label><input type="date" name="date_from" value="<?= e($f['dateFrom']) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
    <div><label class="block text-xs text-gray-400 mb-1">To</label><input type="date" name="date_to" value="<?= e($f['dateTo']) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm"></div>
    <button class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-medium" type="submit"><i class="fas fa-filter mr-1"></i>Filter</button>
    <a href="survey-dashboard.php" class="px-4 py-2 border border-gray-200 rounded-lg text-gray-500 text-sm hover:bg-gray-50">Clear</a>
    <a href="survey-campaigns.php" class="ml-auto text-xs text-gray-400 hover:text-gray-600 self-center"><i class="fas fa-cog mr-1"></i>Manage campaigns</a>
</form>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
<?php
$cards = [
    ['Total responses', sv_fmt_num($kpi['total_started']), 'fa-clipboard-list', 'bg-blue-50', 'text-blue-600'],
    ['Completed', sv_fmt_num($kpi['completed']), 'fa-check-circle', 'bg-green-50', 'text-green-600'],
    ['Completion rate', $kpi['completion_rate'] . '%', 'fa-percent', 'bg-amber-50', 'text-amber-600'],
    ['Avg time', $kpi['avg_minutes'] . ' min', 'fa-clock', 'bg-purple-50', 'text-purple-600'],
    ['Rewards generated', sv_fmt_num($kpi['rewards_generated']), 'fa-gift', 'bg-rose-50', 'text-rose-600'],
    ['Rewards claimed', sv_fmt_num($kpi['rewards_claimed']), 'fa-ticket', 'bg-pink-50', 'text-pink-600'],
    ['Top country', sv_top_label($countries), 'fa-globe', 'bg-sky-50', 'text-sky-600'],
    ['Top social', sv_top_label($socialPlatforms), 'fa-hashtag', 'bg-indigo-50', 'text-indigo-600'],
    ['Top member benefit', sv_top_label($memberBenefits), 'fa-id-card', 'bg-emerald-50', 'text-emerald-600'],
];
foreach ($cards as $card): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 flex items-center gap-3 stat-card transition-all">
        <div class="w-11 h-11 rounded-xl <?= $card[3] ?> flex items-center justify-center"><i class="fas <?= $card[2] ?> <?= $card[4] ?> text-lg"></i></div>
        <div class="min-w-0"><p class="text-xs text-gray-400 truncate"><?= e($card[0]) ?></p><p class="text-xl font-extrabold text-gray-800 truncate"><?= e($card[1]) ?></p></div>
    </div>
<?php endforeach; ?>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-globe text-sky-500 mr-2"></i>Countries</h3>
        <canvas id="countryChart" height="180"></canvas>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 lg:col-span-2">
        <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-chart-line text-blue-500 mr-2"></i>30-Day Survey Trend</h3>
        <canvas id="trendChart" height="110"></canvas>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Favorite Products</h3><?php sv_bar_list($products); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Why Customers Like Us</h3><?php sv_bar_list($reasons); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Time In Store</h3><?php sv_bar_list($q->answerBreakdown($f, 6, 8)); ?></div>
</div>

<div class="grid lg:grid-cols-2 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Experience Ideas</h3><?php sv_bar_list($experience); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Memorable Experience Ideas</h3><?php sv_bar_list($memorableExperience); ?></div>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Shipping Interest</h3><?php sv_bar_list($shippingInterest); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Preferred Delivery</h3><?php sv_bar_list($deliveryTypes); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Shopping Pain Points</h3><?php sv_bar_list($shoppingProblems); ?></div>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Hotel Delivery Interest</h3><?php sv_bar_list($hotelInterest); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Countries Interested In Shipping</h3><?php sv_bar_list($shippingByCountry); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Shipping Support Needed</h3><?php sv_bar_list($q->answerBreakdown($f, 14, 10)); ?></div>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Live Shopping Interest</h3><?php sv_bar_list($liveStoreInterest); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Live Platforms</h3><?php sv_bar_list($livePlatforms); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Countries For Live Commerce</h3><?php sv_bar_list($liveByCountry); ?></div>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Live Watching Behavior</h3><?php sv_bar_list($liveWatched); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Live Content Ideas</h3><?php sv_bar_list($liveContent); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Live + International Shipping</h3><?php sv_bar_list($liveShipInterest); ?></div>
</div>

<div class="grid lg:grid-cols-2 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Viral / UGC Triggers</h3><?php sv_bar_list($viralReasons); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Travel Social Platforms</h3><?php sv_bar_list($socialPlatforms); ?></div>
</div>

<div class="grid lg:grid-cols-2 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3"><i class="fas fa-id-card text-emerald-500 mr-2"></i>Tourist Member Interest</h3><?php sv_bar_list($memberInterest); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3"><i class="fas fa-globe-asia text-emerald-500 mr-2"></i>Countries Interested In Member</h3><?php sv_bar_list($memberByCountry); ?></div>
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Member Benefits Wanted</h3><?php sv_bar_list($memberBenefits); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Preferred Member Channels</h3><?php sv_bar_list($memberChannels); ?></div>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5"><h3 class="font-bold text-gray-700 text-sm mb-3">Buy Again After Returning Home</h3><?php sv_bar_list($afterReturnOnlineInterest); ?></div>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-lightbulb text-amber-500 mr-2"></i>Open Ideas From Customers</h3>
    <?php if (empty($texts)): ?>
    <p class="text-xs text-gray-400 text-center py-8">No ideas yet.</p>
    <?php else: ?>
    <div class="space-y-3">
        <?php foreach ($texts as $row): ?>
        <div class="border border-gray-100 rounded-xl p-3">
            <div class="flex flex-wrap gap-2 text-xs text-gray-400 mb-1">
                <span><?= e($row['country'] ?: 'Unknown') ?></span>
                <span>Q<?= (int)$row['question_number'] ?></span>
                <span><?= e(date('d/m/Y H:i', strtotime($row['started_at']))) ?></span>
            </div>
            <p class="text-sm text-gray-700"><?= e($row['answer_text']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="font-bold text-gray-700 text-sm"><i class="fas fa-clock text-gray-400 mr-2"></i>Recent Responses</h3>
        <a href="survey-responses.php<?= $f['campaignId'] ? '?campaign_id=' . (int)$f['campaignId'] : '' ?>" class="text-xs text-brand-600 hover:underline">View all</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr><th class="px-3 py-2 text-left">Date</th><th class="px-3 py-2 text-left">Country</th><th class="px-3 py-2 text-left">Campaign</th><th class="px-3 py-2 text-center">Complete</th><th class="px-3 py-2 text-left">Reward</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($recent as $row): ?>
                <tr>
                    <td class="px-3 py-2 text-gray-500"><?= e(date('d/m/Y H:i', strtotime($row['started_at']))) ?></td>
                    <td class="px-3 py-2"><?= e($row['country_answer_text']) ?></td>
                    <td class="px-3 py-2"><?= e($row['campaign_name_en'] ?: $row['campaign_slug']) ?></td>
                    <td class="px-3 py-2 text-center"><?= $row['is_complete'] ? '<span class="text-green-600 font-bold">Yes</span>' : '<span class="text-gray-400">No</span>' ?></td>
                    <td class="px-3 py-2 font-mono text-brand-600"><?= e($row['reward_code'] ?: '—') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recent)): ?><tr><td colspan="5" class="px-3 py-8 text-center text-gray-400">No responses yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const countryRows = <?= json_encode($countries) ?>;
const dailyRows = <?= json_encode($daily) ?>;
new Chart(document.getElementById('countryChart'), {
  type: 'doughnut',
  data: { labels: countryRows.map(r => r.label), datasets: [{ data: countryRows.map(r => r.total), backgroundColor: ['#E30613','#f59e0b','#3b82f6','#10b981','#8b5cf6','#ec4899','#14b8a6','#f97316'] }] },
  options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
});
new Chart(document.getElementById('trendChart'), {
  type: 'line',
  data: {
    labels: dailyRows.map(r => r.d),
    datasets: [
      { label: 'Started', data: dailyRows.map(r => r.started), borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,.08)', tension: .35, fill: true },
      { label: 'Completed', data: dailyRows.map(r => r.completed), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.08)', tension: .35, fill: true }
    ]
  },
  options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
