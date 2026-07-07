<?php

require_once __DIR__ . '/KBankGateway.php';
require_once __DIR__ . '/TtbGateway.php';
require_once __DIR__ . '/NullGateway.php';

class PaymentGatewayManager {
    public static function provider(string $provider): PaymentGatewayInterface {
        $provider = strtolower(trim($provider));

        return match ($provider) {
            'kbank' => new KBankGateway(),
            'ttb' => new TtbGateway(),
            default => new NullGateway(),
        };
    }
}
