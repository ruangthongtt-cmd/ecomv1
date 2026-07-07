<?php

require_once __DIR__ . '/AbstractPlaceholderGateway.php';

class TtbGateway extends AbstractPlaceholderGateway {
    public function __construct() {
        parent::__construct('ttb');
    }
}
