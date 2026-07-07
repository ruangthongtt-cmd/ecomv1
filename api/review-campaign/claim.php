<?php
/**
 * Generate claim code for a review session.
 * POST JSON: { campaign_id, lang, rating, review_text?, branch_id?, tags? }
 * Returns: { ok, code } or { ok:false, error }
 */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/review_campaign_helpers.php';
require_once __DIR__ . '/../../includes/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

$body       = json_decode(file_get_contents('php://input'), true) ?? [];
$campaignId = (int)($body['campaign_id'] ?? 0);
$rating     = max(1, min(5, (int)($body['rating'] ?? 5)));
$lang       = in_array($body['lang'] ?? '', ['th','en','cn'], true) ? $body['lang'] : 'en';
$reviewText = trim($body['review_text'] ?? '');
$branchId   = (int)($body['branch_id'] ?? 0);
$tags       = $body['tags'] ?? [];
$customerAnswers = is_array($body['customer_answers'] ?? null) ? $body['customer_answers'] : [];

if ($campaignId <= 0 || !review_sessions_table_exists()) {
    echo json_encode(['ok' => false, 'error' => 'invalid_campaign']);
    exit;
}

$token = rc_session_token();
rc_set_session_cookie($token);

// Ensure session exists
$sess = rc_get_session_by_token($token);
if (!$sess) {
    // Auto-create session (edge case: cookie was lost)
    $sess = rc_get_or_create_session($token, $campaignId, null, $lang);
}

// Update branch / text / tags if provided
if ($branchId > 0 && empty($sess['store_location_id'])) {
    rc_update_session_field($token, 'store_location_id', $branchId);
    if (empty($sess['branch_selected_at'])) {
        rc_update_session_field($token, 'branch_selected_at', date('Y-m-d H:i:s'));
    }
}
if ($reviewText && empty($sess['generated_text'])) {
    rc_update_session_field($token, 'generated_text', $reviewText);
}
if (!empty($tags) && empty($sess['feedback_tags_json'])) {
    rc_update_session_field($token, 'feedback_tags_json', json_encode($tags));
}
if (!empty($customerAnswers)) {
    rc_save_customer_answers($token, $customerAnswers);
}

$result = rc_generate_and_save_claim_code($token, $campaignId, $rating);

if ($result['ok']) {
    $fullSession = rc_get_session_full_by_token($token);
    if ($fullSession && empty($fullSession['notification_sent_at'])) {
        try {
            notifyReviewCampaignClaim($fullSession);
        } catch (Throwable $e) {
            // Notification failures must never block customer gift claims.
        }
    }
    echo json_encode(['ok' => true, 'code' => $result['code']]);
} else {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $result['error'] ?? 'unknown']);
}
