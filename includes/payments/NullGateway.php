<?php

require_once __DIR__ . '/AbstractPlaceholderGateway.php';

class NullGateway extends AbstractPlaceholderGateway {
    public function __construct() {
        parent::__construct('null');
    }

    public function createPaymentSession(array $order, array $transaction): array {
        return [
            'ok' => false,
            'status' => 'failed',
            'redirect_url' => null,
            'message' => 'Payment gateway provider is not configured.',
            'response_payload' => [
                'provider' => 'null',
                'foundation_only' => true,
            ],
        ];
    }
}
