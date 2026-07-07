<?php
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/payments/PaymentGatewayManager.php';

$provider = strtolower(trim((string) ($_GET['provider'] ?? $_POST['provider'] ?? '')));
if (!in_array($provider, ['kbank', 'ttb'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Unsupported provider']);
    exit;
}

$raw = file_get_contents('php://input') ?: '';
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    $payload = $_POST ?: [];
}

$headers = [];
if (function_exists('getallheaders')) {
    foreach ((array) getallheaders() as $k => $v) {
        $headers[(string) $k] = (string) $v;
    }
}

$tx = null;
if (!empty($payload['transaction_id']) && is_numeric($payload['transaction_id'])) {
    $tx = get_payment_transaction_by_id((int) $payload['transaction_id']);
}
if (!$tx && !empty($payload['order_number'])) {
    $tx = get_payment_transaction_by_order((string) $payload['order_number']);
}

$gateway = PaymentGatewayManager::provider($provider);
$result = $gateway->handleCallback($payload, $headers);
$message = $result['message'] ?? 'Callback received';
$logId = log_payment_callback($tx ? (int) $tx['id'] : null, $provider, $payload, $headers, 'received', $message);

if ($tx) {
    update_payment_transaction_status((int) $tx['id'], $result['status'] ?? 'pending', [
        'callback_payload' => [
            'payload' => $payload,
            'headers' => $headers,
            'log_id' => $logId,
            'foundation_only' => true,
        ],
        'gateway_transaction_id' => $result['gateway_transaction_id'] ?? null,
    ]);
}

echo json_encode([
    'ok' => true,
    'provider' => $provider,
    'foundation_only' => true,
    'message' => $message,
    'log_id' => $logId,
]);
