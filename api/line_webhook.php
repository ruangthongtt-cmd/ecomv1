<?php
/**
 * LINE Messaging API Webhook
 * Captures Group ID when bot is added to a group or receives a message in a group.
 * Set this URL as your Webhook URL in LINE Developers Console.
 */
header('Content-Type: application/json');
http_response_code(200);

require_once __DIR__ . '/../config/database.php';

$body = file_get_contents('php://input');
$events = json_decode($body, true);

if (!$events || empty($events['events'])) {
    echo json_encode(['status' => 'ok']);
    exit;
}

foreach ($events['events'] as $event) {
    $sourceType = $event['source']['type'] ?? '';

    // Capture Group ID
    if ($sourceType === 'group') {
        $groupId = $event['source']['groupId'] ?? '';
        if ($groupId) {
            // Auto-save group ID to settings
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('notify_line_group_id', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$groupId, $groupId]);

            // Log for debugging
            $logMsg = date('Y-m-d H:i:s') . " Group ID captured: {$groupId}";
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('notify_line_group_log', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$logMsg, $logMsg]);
        }
    }

    // Reply to verify webhook is working (optional - responds to any message with confirmation)
    if (($event['type'] ?? '') === 'join' && $sourceType === 'group') {
        $groupId = $event['source']['groupId'] ?? '';
        $channelToken = '';
        $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'notify_line_channel_token'");
        $channelToken = $stmt->fetchColumn();

        if ($channelToken && !empty($event['replyToken'])) {
            $replyData = [
                'replyToken' => $event['replyToken'],
                'messages' => [
                    ['type' => 'text', 'text' => "✅ Bot connected!\n📋 Group ID: {$groupId}\n\nGroup ID has been saved automatically. You will now receive notifications in this group."]
                ]
            ];
            $ch = curl_init('https://api.line.me/v2/bot/message/reply');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($replyData),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $channelToken],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            curl_exec($ch);
            curl_close($ch);
        }
    }
}

echo json_encode(['status' => 'ok']);
