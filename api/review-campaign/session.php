<?php
/**
 * Review campaign session/funnel tracking API.
 * POST JSON body: { action, campaign_id, staff_code?, lang?, branch_id?, tags? }
 * Returns JSON.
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

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$action     = trim($body['action'] ?? '');
$campaignId = (int)($body['campaign_id'] ?? 0);
$staffCode  = trim($body['staff_code'] ?? '');
$lang       = in_array($body['lang'] ?? '', ['th','en','cn'], true) ? $body['lang'] : 'en';

if ($campaignId <= 0 || !review_campaigns_table_exists()) {
    echo json_encode(['ok' => false, 'error' => 'invalid_campaign']);
    exit;
}

// Resolve staff
$staff   = $staffCode !== '' ? rc_get_staff_by_code($campaignId, $staffCode) : null;
$staffId = $staff ? (int)$staff['id'] : null;

// Manage session token cookie
$token = rc_session_token();
rc_set_session_cookie($token);

if ($action === 'scan') {
    // Create or retrieve session row
    $sess = rc_get_or_create_session($token, $campaignId, $staffId, $lang);
    echo json_encode(['ok' => true, 'session_token' => $token]);
    exit;
}

if ($action === 'branch_selected') {
    $branchId = (int)($body['branch_id'] ?? 0);
    if ($branchId > 0) {
        rc_update_session_field($token, 'store_location_id', $branchId);
        rc_update_session_field($token, 'branch_selected_at', date('Y-m-d H:i:s'));
    }
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'feedback_selected') {
    $tags = $body['tags'] ?? [];
    if (is_array($tags)) {
        rc_update_session_field($token, 'feedback_tags_json', json_encode($tags));
        rc_update_session_field($token, 'feedback_selected_at', date('Y-m-d H:i:s'));
    }
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'customer_answers') {
    $sess = rc_get_session_by_token($token);
    if (!$sess) {
        $sess = rc_get_or_create_session($token, $campaignId, $staffId, $lang);
    }
    rc_save_customer_answers($token, $body);
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'text_copied') {
    $text = trim($body['text'] ?? '');
    if ($text) rc_update_session_field($token, 'generated_text', $text);
    rc_update_session_field($token, 'text_copied_at', date('Y-m-d H:i:s'));
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'maps_opened') {
    rc_update_session_field($token, 'maps_opened_at', date('Y-m-d H:i:s'));
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'posted_confirmed') {
    rc_update_session_field($token, 'posted_confirmed_at', date('Y-m-d H:i:s'));
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'unknown_action']);
