<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/notify.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$type = $input['type'] ?? '';

if ($type === 'line') {
    $token = trim($input['token'] ?? '');
    $targetId = trim($input['target_id'] ?? $input['user_id'] ?? '');
    $sendMode = trim($input['send_mode'] ?? 'broadcast');
    if (empty($token)) {
        echo json_encode(['success' => false, 'message' => 'No token provided']);
        exit;
    }
    $modeLabel = $sendMode === 'group' ? 'Group Chat' : ($sendMode === 'user' ? 'Personal' : 'Broadcast');
    $msg = "🧪 Test Notification\n✅ LINE Messaging API connected!\n📢 Mode: {$modeLabel}\n🏪 100 Baht Shop Thailand\n🕐 " . date('Y-m-d H:i:s');
    $result = sendLineMessage($msg, $token, $targetId ?: null);
    echo json_encode($result);

} elseif ($type === 'email') {
    $email = trim($input['email'] ?? '');
    $host = trim($input['host'] ?? '');
    $port = intval($input['port'] ?? 587);
    $user = trim($input['user'] ?? '');
    $pass = trim($input['pass'] ?? '');

    if (empty($email) || empty($host) || empty($user) || empty($pass)) {
        echo json_encode(['success' => false, 'message' => 'Missing SMTP configuration']);
        exit;
    }

    $body = '<p>This is a test email from <strong>100 Baht Shop Thailand</strong> admin panel.</p>'
        . '<p>If you received this, your email notifications are working correctly!</p>'
        . '<p style="color:#999;font-size:12px;">Sent at ' . date('Y-m-d H:i:s') . '</p>';

    $result = sendSmtpEmail($host, $port, $user, $pass, $email, '🧪 Test - 100 Baht Shop Notification', $body);
    echo json_encode($result);

} elseif ($type === 'telegram') {
    $botToken = trim($input['bot_token'] ?? '');
    $chatId = trim($input['chat_id'] ?? '');
    if ($botToken === '' || $chatId === '') {
        echo json_encode(['success' => false, 'message' => 'Missing Telegram Bot Token or Chat ID']);
        exit;
    }
    $msg = "<b>Test Notification</b>\nTelegram connected!\n100 Baht Shop Thailand\n" . date('Y-m-d H:i:s');
    echo json_encode(sendTelegramMessage($msg, $botToken, $chatId));

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
}
