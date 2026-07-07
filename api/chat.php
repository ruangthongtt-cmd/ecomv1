<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/livechat_ai.php';
require_once __DIR__ . '/../includes/notify.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_POST['action'] ?? $_GET['action'] ?? '';

if (empty($_SESSION['chat_session_id'])) {
    $_SESSION['chat_session_id'] = 'chat_' . session_id() . '_' . time();
}
$sessionId = $_SESSION['chat_session_id'];

$response = ['success' => false];

switch ($action) {
    case 'send':
        $message = trim($input['message'] ?? '');
        $name = trim($input['name'] ?? ($_SESSION['customer_name'] ?? 'Guest'));
        $email = trim($input['email'] ?? ($_SESSION['customer_email'] ?? ''));

        if (empty($message)) {
            $response['message'] = 'Empty message';
            break;
        }

        if (isLoggedIn()) {
            $customer = getCustomer();
            if ($customer) {
                $name = $customer['first_name'] . ' ' . $customer['last_name'];
                $email = $customer['email'];
            }
        }

        global $pdo;
        $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, customer_id, customer_name, customer_email, message, sender) VALUES (?, ?, ?, ?, ?, 'customer')");
        $stmt->execute([
            $sessionId,
            isLoggedIn() ? ($_SESSION['customer_id'] ?? null) : null,
            $name,
            $email,
            $message
        ]);

        $msgId = $pdo->lastInsertId();

        $replyMode = setting('livechat_reply_mode', 'human');

        if ($replyMode === 'human') {
            try {
                notifyNewChat($name, $message);
            } catch (Exception $e) {
            }
        }

        $response = [
            'success'    => true,
            'message_id' => $msgId,
            'session_id' => $sessionId,
            'reply_mode' => $replyMode,
        ];

        if ($replyMode === 'ai') {
            $botText = livechat_ai_complete($sessionId);
            if ($botText === null) {
                $botText = 'ขออภัยอย่างสูงค่ะ ตอนนี้ระบบช่วยตอบไม่ได้ชั่วคราว ทางเราจะแจ้งเจ้าหน้าที่ให้ติดต่อกลับโดยเร็วที่สุดค่ะ หรือติดต่อทีมงานได้ที่หน้าติดต่อค่ะ';
            }
            $botStmt = $pdo->prepare(
                "INSERT INTO chat_messages (session_id, customer_id, customer_name, customer_email, message, sender, is_read) VALUES (?, ?, ?, ?, ?, 'bot', 1)"
            );
            $botStmt->execute([$sessionId, null, null, null, $botText]);
            $botId = $pdo->lastInsertId();
            $response['bot_reply'] = [
                'id'      => (int) $botId,
                'message' => $botText,
            ];
        }
        break;

    case 'fetch':
        $lastId = intval($input['last_id'] ?? $_GET['last_id'] ?? 0);
        global $pdo;

        $stmt = $pdo->prepare("SELECT id, message, sender, created_at FROM chat_messages WHERE session_id = ? AND id > ? ORDER BY created_at ASC");
        $stmt->execute([$sessionId, $lastId]);
        $messages = $stmt->fetchAll();

        $response = [
            'success' => true,
            'messages' => $messages,
            'session_id' => $sessionId
        ];
        break;

    case 'history':
        global $pdo;
        $stmt = $pdo->prepare("SELECT id, message, sender, created_at FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC LIMIT 100");
        $stmt->execute([$sessionId]);
        $messages = $stmt->fetchAll();

        $response = [
            'success' => true,
            'messages' => $messages,
            'session_id' => $sessionId
        ];
        break;

    case 'reset':
        $_SESSION['chat_session_id'] = 'chat_' . session_id() . '_' . time();
        $response = [
            'success'    => true,
            'session_id' => $_SESSION['chat_session_id'],
        ];
        break;

    default:
        $response['message'] = 'Invalid action';
}

echo json_encode($response);
