<?php

interface PaymentGatewayInterface {
    /**
     * @param array<string,mixed> $order
     * @param array<string,mixed> $transaction
     * @return array{ok:bool,status:string,redirect_url:?string,message:string,response_payload?:array<string,mixed>}
     */
    public function createPaymentSession(array $order, array $transaction): array;

    /**
     * @param array<string,mixed> $payload
     * @param array<string,string> $headers
     * @return array{ok:bool,status:string,message:string,transaction_reference?:?string,gateway_transaction_id?:?string}
     */
    public function handleCallback(array $payload, array $headers): array;
}
