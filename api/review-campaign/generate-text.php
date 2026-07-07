<?php
/**
 * Generate review text with SEO + GEO keywords (server-side).
 * POST JSON: { campaign_id, branch_id, staff_code?, tag_keys[], lang? }
 */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/review_campaign_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

$body       = json_decode(file_get_contents('php://input'), true) ?? [];
$campaignId = (int) ($body['campaign_id'] ?? 0);
$branchId   = (int) ($body['branch_id'] ?? 0);
$staffCode  = trim((string) ($body['staff_code'] ?? ''));
$tagKeys    = $body['tag_keys'] ?? [];
$lang       = in_array($body['lang'] ?? '', ['th', 'en', 'cn'], true) ? $body['lang'] : 'en';

if ($campaignId <= 0 || $branchId <= 0 || !is_array($tagKeys) || empty($tagKeys)) {
    echo json_encode(['ok' => false, 'error' => 'invalid_input']);
    exit;
}

$campaign = rc_get_campaign_by_id($campaignId);
if (!$campaign) {
    echo json_encode(['ok' => false, 'error' => 'campaign_not_found']);
    exit;
}

$branchRow = null;
if (function_exists('getActiveStoreLocations')) {
    foreach (getActiveStoreLocations(null) as $b) {
        if ((int) $b['id'] === $branchId) {
            $branchRow = $b;
            break;
        }
    }
}
if (!$branchRow) {
    echo json_encode(['ok' => false, 'error' => 'branch_not_found']);
    exit;
}

$staffRow = $staffCode !== '' ? rc_get_staff_by_code($campaignId, $staffCode) : null;

$allTags = rc_get_feedback_tags($campaignId);
$selectedTags = [];
$keySet = array_flip(array_map('strval', $tagKeys));
foreach ($allTags as $tag) {
    if (isset($keySet[(string) $tag['tag_key']])) {
        $selectedTags[] = $tag;
    }
}
if (empty($selectedTags)) {
    echo json_encode(['ok' => false, 'error' => 'no_tags']);
    exit;
}

$text = rc_generate_review_text($selectedTags, $campaign, $branchRow, $staffRow, $lang);

echo json_encode([
    'ok'   => true,
    'text' => $text,
    'geo'  => rc_branch_geo_phrase($branchRow, $lang),
    'seo'  => rc_seo_keyword_phrase($branchRow, $lang),
]);
