<?php
/**
 * Philippines Ambassador Program — Apply API
 * Accepts POST: handle, name, city, phone, email, source, message
 * Returns JSON { ok, message }
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/philippines_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!ph_tables_exist()) {
    // Tables not yet migrated — return success to not break Phase 1 experience
    echo json_encode(['ok' => true, 'message' => 'Application received! (Phase 1 mode)']);
    exit;
}

// Check campaign is active
$campaign = ph_get_active_campaign();
if (!$campaign) {
    echo json_encode(['ok' => false, 'message' => 'The campaign is not currently active.']);
    exit;
}

// Validate
$handle  = trim($_POST['handle'] ?? '');
$name    = trim($_POST['name']   ?? '');
$city    = trim($_POST['city']   ?? '');
$phone   = trim($_POST['phone']  ?? '') ?: null;
$email   = trim($_POST['email']  ?? '') ?: null;
$source  = trim($_POST['source'] ?? '') ?: null;
$message = trim($_POST['message']?? '') ?: null;

if ($handle === '') { echo json_encode(['ok' => false, 'message' => 'TikTok handle is required.']); exit; }
if ($name   === '') { echo json_encode(['ok' => false, 'message' => 'Full name is required.']);      exit; }
if ($city   === '') { echo json_encode(['ok' => false, 'message' => 'City is required.']);           exit; }
if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid email address.']); exit;
}

// Rate-limit: block same handle submitting twice in 24 hours
global $pdo;
$existing = $pdo->prepare(
    "SELECT id FROM philippines_applications
      WHERE handle = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) LIMIT 1"
);
$existing->execute([$handle]);
if ($existing->fetch()) {
    echo json_encode(['ok' => false, 'message' => 'You have already submitted an application recently. Please wait 24 hours.']);
    exit;
}

$ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . date('Y-m-d'));

ph_save_application([
    'handle'  => ltrim($handle, '@'),
    'name'    => $name,
    'city'    => $city,
    'phone'   => $phone,
    'email'   => $email,
    'source'  => $source,
    'message' => $message,
    'ip_hash' => $ipHash,
]);

echo json_encode(['ok' => true, 'message' => 'Application submitted! We will review it within 3–5 business days.']);
