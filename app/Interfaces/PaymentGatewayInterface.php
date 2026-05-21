<?php

namespace App\Interfaces;

interface PaymentGatewayInterface
{
    public function pay(array $data);
    public function verify(array $data);
    public function refund(string $transactionId);
}