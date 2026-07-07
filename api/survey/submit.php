<?php
/**
 * Finalize a survey session and return reward code/coupon.
 * POST JSON: { campaign_id, staff_code? }
 */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/survey_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$campaignId = (int)($body['campaign_id'] ?? 0);
$staffCode = trim((string)($body['staff_code'] ?? ''));

if ($campaignId <= 0 || !survey_tables_exist() || !sv_get_campaign_by_id($campaignId)) {
    echo json_encode(['ok' => false, 'error' => 'invalid_campaign']);
    exit;
}

$token = sv_session_token();
sv_set_session_cookie($token);
$session = sv_get_or_create_session($token, $campaignId, $staffCode);
if (!$session) {
    echo json_encode(['ok' => false, 'error' => 'session_failed']);
    exit;
}

$result = sv_finalize_session($token, $campaignId);
if (!($result['ok'] ?? false)) {
    http_response_code(422);
}

$sheetSync = ['success' => false, 'skipped' => true];
if ($result['ok'] ?? false) {
    try {
        $sheetSync = sv_send_to_google_sheet($token);
    } catch (Throwable $e) {
        // Google Sheet failures must never block customer survey completion.
        $sheetSync = ['success' => false, 'message' => $e->getMessage()];
    }
}

echo json_encode([
    'ok' => (bool)($result['ok'] ?? false),
    'reward_type' => $result['reward_type'] ?? 'claim_code',
    'code' => $result['code'] ?? '',
    'sheet_synced' => (bool)($sheetSync['success'] ?? false),
    'error' => $result['error'] ?? null,
]);
