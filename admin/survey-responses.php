<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'Survey Responses' : 'Survey Responses';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/survey_helpers.php';
require_once __DIR__ . '/../includes/survey_queries.php';

$q = new SurveyQueries($pdo);
if (!$q->tablesExist()) {
    echo '<div class="bg-amber-50 border border-amber-300 rounded-xl p-6 text-amber-800">Tables not found. Run <code>database_survey.sql</code> first.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$campaigns = $q->allCampaigns();
$f = $q->parseFilters();
$viewId = (int)($_GET['view'] ?? 0);

function sv_answer_label($value): string {
    if (is_array($value)) return implode(', ', array_map('strval', $value));
    return (string)$value;
}
?>

<?php if ($viewId > 0): ?>
<?php $detail = $q->responseDetail($viewId); ?>
<div class="mb-5">
    <a href="survey-responses.php<?= $f['campaignId'] ? '?campaign_id=' . (int)$f['campaignId'] : '' ?>" class="text-sm text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left mr-1"></i>Back to responses</a>
</div>

<?php if (!$detail): ?>
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-10 text-center text-gray-400">Response not found.</div>
<?php else: ?>
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-5">
    <div class="flex flex-wrap justify-between gap-3">
        <div>
            <h2 class="text-lg font-extrabold text-gray-800"><?= e($detail['campaign_name_en'] ?: $detail['campaign_name_th']) ?></h2>
            <p class="text-xs text-gray-400">Started <?= e(date('d/m/Y H:i', strtotime($detail['started_at']))) ?></p>
        </div>
        <div class="text-right text-xs">
            <p class="<?= $detail['is_complete'] ? 'text-green-600' : 'text-gray-400' ?> font-bold"><?= $detail['is_complete'] ? 'Completed' : 'Incomplete' ?></p>
            <p class="font-mono text-brand-600"><?= e($detail['reward_code'] ?: 'No reward code') ?></p>
            <p class="<?= !empty($detail['sheet_synced_at']) ? 'text-green-600' : (!empty($detail['sheet_sync_error']) ? 'text-red-500' : 'text-gray-400') ?>">
                Sheet: <?= !empty($detail['sheet_synced_at']) ? 'Synced ' . e(date('d/m/Y H:i', strtotime($detail['sheet_synced_at']))) : (!empty($detail['sheet_sync_error']) ? 'Error' : 'Not synced') ?>
            </p>
        </div>
    </div>
    <?php if (!empty($detail['sheet_sync_error'])): ?>
    <div class="mt-3 bg-red-50 border border-red-100 text-red-700 rounded-lg px-3 py-2 text-xs">
        <strong>Google Sheet sync error:</strong> <?= e($detail['sheet_sync_error']) ?>
    </div>
    <?php endif; ?>
</div>

<?php
$currentSection = 0;
foreach ($detail['answers'] as $answer):
    if ((int)$answer['section_number'] !== $currentSection):
        if ($currentSection !== 0) echo '</div></div>';
        $currentSection = (int)$answer['section_number'];
?>
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-5">
    <h3 class="font-bold text-gray-800 mb-4">Section <?= $currentSection ?> · <?= e($answer['section_title_en']) ?></h3>
    <div class="space-y-4">
<?php endif; ?>
        <div class="border border-gray-100 rounded-xl p-4">
            <p class="text-sm font-bold text-gray-800 mb-2">Q<?= (int)$answer['question_number'] ?>. <?= e($answer['question_text_en']) ?></p>
            <p class="text-sm text-gray-600 whitespace-pre-wrap"><?= e(sv_answer_label($answer['answer_value'])) ?></p>
            <?php if (!empty($answer['followup_text'])): ?>
            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mt-2"><?= e($answer['followup_text']) ?></p>
            <?php endif; ?>
        </div>
<?php endforeach; ?>
<?php if ($currentSection !== 0) echo '</div></div>'; ?>
<?php endif; ?>

<?php else: ?>
<?php
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 30;
$offset = ($page - 1) * $limit;
$rows = $q->recentResponses($f, $limit, $offset);
$baseParams = $_GET;
unset($baseParams['page'], $baseParams['view']);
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
    <a href="survey-responses.php" class="px-4 py-2 border border-gray-200 rounded-lg text-gray-500 text-sm hover:bg-gray-50">Clear</a>
    <a href="survey-dashboard.php<?= $f['campaignId'] ? '?campaign_id=' . (int)$f['campaignId'] : '' ?>" class="ml-auto text-xs text-gray-400 hover:text-gray-600 self-center"><i class="fas fa-chart-bar mr-1"></i>Dashboard</a>
</form>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
            <tr>
                <th class="px-4 py-3 text-left">Date</th>
                <th class="px-4 py-3 text-left">Country</th>
                <th class="px-4 py-3 text-left">Campaign</th>
                <th class="px-4 py-3 text-center">Progress</th>
                <th class="px-4 py-3 text-left">Reward</th>
                <th class="px-4 py-3 text-left">Sheet</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            <?php foreach ($rows as $row): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 text-gray-500 text-xs"><?= e(date('d/m/Y H:i', strtotime($row['started_at']))) ?></td>
                <td class="px-4 py-3"><?= e($row['country_answer_text']) ?></td>
                <td class="px-4 py-3"><?= e($row['campaign_name_en'] ?: $row['campaign_slug']) ?></td>
                <td class="px-4 py-3 text-center">
                    <span class="text-xs px-2 py-1 rounded-full <?= $row['is_complete'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
                        <?= $row['is_complete'] ? 'Completed' : 'Section ' . (int)$row['current_section'] ?>
                    </span>
                </td>
                <td class="px-4 py-3 font-mono text-brand-600 text-xs"><?= e($row['reward_code'] ?: '—') ?></td>
                <td class="px-4 py-3 text-xs">
                    <?php if (!empty($row['sheet_synced_at'])): ?>
                    <span class="text-green-600 font-semibold">Synced</span>
                    <?php elseif (!empty($row['sheet_sync_error'])): ?>
                    <span class="text-red-500 font-semibold" title="<?= e($row['sheet_sync_error']) ?>">Error</span>
                    <?php else: ?>
                    <span class="text-gray-400">—</span>
                    <?php endif; ?>
                </td>
                <td class="px-4 py-3 text-right">
                    <?php $viewParams = $baseParams + ['view' => (int)$row['id']]; ?>
                    <a href="survey-responses.php?<?= http_build_query($viewParams) ?>" class="text-xs text-blue-600 hover:underline"><i class="fas fa-eye mr-1"></i>View</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?><tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">No responses yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<div class="flex justify-between items-center mt-4 text-sm">
    <?php $prevParams = $baseParams + ['page' => max(1, $page - 1)]; ?>
    <?php $nextParams = $baseParams + ['page' => $page + 1]; ?>
    <a href="survey-responses.php?<?= http_build_query($prevParams) ?>" class="<?= $page <= 1 ? 'pointer-events-none opacity-40' : '' ?> px-4 py-2 border border-gray-200 rounded-lg text-gray-500 hover:bg-gray-50">Previous</a>
    <span class="text-gray-400">Page <?= $page ?></span>
    <a href="survey-responses.php?<?= http_build_query($nextParams) ?>" class="<?= count($rows) < $limit ? 'pointer-events-none opacity-40' : '' ?> px-4 py-2 border border-gray-200 rounded-lg text-gray-500 hover:bg-gray-50">Next</a>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
