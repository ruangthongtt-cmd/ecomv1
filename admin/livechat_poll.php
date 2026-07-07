<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';

// Global unread count for header badge polling
if (isset($_GET['count_unread'])) {
    $count = $pdo->query("SELECT COUNT(*) FROM chat_messages WHERE sender = 'customer' AND is_read = 0")->fetchColumn();
    echo json_encode(['unread' => intval($count)]);
    exit;
}

$sessionId = $_GET['session'] ?? '';
$lastId = intval($_GET['last_id'] ?? 0);

if (empty($sessionId)) {
    echo json_encode(['messages' => []]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, message, sender, created_at FROM chat_messages WHERE session_id = ? AND id > ? ORDER BY created_at ASC");
$stmt->execute([$sessionId, $lastId]);
$messages = $stmt->fetchAll();

$result = [];
foreach ($messages as $m) {
    $result[] = [
        'id' => $m['id'],
        'message' => $m['message'],
        'sender' => $m['sender'],
        'time' => date('M j, H:i', strtotime($m['created_at']))
    ];
}

echo json_encode(['messages' => $result]);
