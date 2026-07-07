<?php

require_once __DIR__ . '/AbstractPlaceholderGateway.php';

class KBankGateway extends AbstractPlaceholderGateway {
    public function __construct() {
        parent::__construct('kbank');
    }
}
