<?php
/**
 * Survey session API.
 * POST JSON:
 * - { action: "start", campaign_id, staff_code?, current_section? }
 * - { action: "save_answers", campaign_id, staff_code?, current_section, answers: [{question_id, value, followup?}] }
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
$action = trim((string)($body['action'] ?? ''));
$campaignId = (int)($body['campaign_id'] ?? 0);
$staffCode = trim((string)($body['staff_code'] ?? ''));
$currentSection = max(1, min(7, (int)($body['current_section'] ?? 1)));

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

if ($action === 'start') {
    echo json_encode(['ok' => true, 'session_token' => $token]);
    exit;
}

if ($action === 'save_answers') {
    $answers = $body['answers'] ?? [];
    if (!is_array($answers)) $answers = [];
    $result = sv_save_answers($token, $campaignId, $answers, $currentSection);
    echo json_encode($result + ['session_token' => $token]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'unknown_action']);
