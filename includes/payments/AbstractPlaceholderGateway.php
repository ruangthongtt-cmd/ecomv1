<?php

require_once __DIR__ . '/PaymentGatewayInterface.php';

abstract class AbstractPlaceholderGateway implements PaymentGatewayInterface {
    protected string $provider;

    public function __construct(string $provider) {
        $this->provider = $provider;
    }

    public function createPaymentSession(array $order, array $transaction): array {
        $orderNumber = (string) ($order['order_number'] ?? $transaction['order_number'] ?? '');

        return [
            'ok' => true,
            'status' => 'pending',
            'redirect_url' => null,
            'message' => strtoupper($this->provider) . ' gateway foundation is ready. Add bank API credentials and mapping before enabling live payments.',
            'response_payload' => [
                'provider' => $this->provider,
                'foundation_only' => true,
                'order_number' => $orderNumber,
                'next_step' => 'Implement create-payment-session API after receiving official bank documentation.',
            ],
        ];
    }

    public function handleCallback(array $payload, array $headers): array {
        return [
            'ok' => true,
            'status' => 'pending',
            'message' => strtoupper($this->provider) . ' callback logged. Signature verification and status mapping are pending official API docs.',
            'transaction_reference' => $payload['gateway_reference'] ?? $payload['reference'] ?? null,
            'gateway_transaction_id' => $payload['gateway_transaction_id'] ?? $payload['transaction_id'] ?? null,
        ];
    }
}
