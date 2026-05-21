<?php

namespace App\Services\Payments;

use App\Services\BasePaymentService;
use App\Interfaces\PaymentGatewayInterface;

class PaymobPaymentService extends BasePaymentService implements PaymentGatewayInterface
{
    protected string $baseUrl = 'https://accept.paymob.com/api';

    // 1. MAIN PAY FUNCTION
    public function pay(array $data): array
    {
        $order = $data['order'];

        $amount = $order->total * 100;

        $token = $this->auth();

        $paymobOrder = $this->createOrder($token, $amount, $order->id);

        $paymentKey = $this->paymentKey(
            $token,
            $paymobOrder['id'],
            $amount
        );

        return [
            'checkout_url' => $this->checkoutUrl($paymentKey['token']),
            'transaction_id' => $paymobOrder['id'],
        ];
    }

    // 2. AUTH
    public function auth()
    {
        return $this->request('POST', '/auth/tokens', [
            'api_key' => config('services.paymob.api_key')
        ])['token'];
    }

    // 3. CREATE ORDER
    public function createOrder($token, $amount, $orderId)
    {
        return $this->request('POST', '/ecommerce/orders', [
            'auth_token' => $token,
            'amount_cents' => $amount,
            'currency' => 'EGP',
            'delivery_needed' => false,
            'merchant_order_id' => $orderId,
            'items' => []
        ]);
    }

    // 4. PAYMENT KEY
    public function paymentKey($token, $orderId, $amount)
    {
        return $this->request('POST', '/acceptance/payment_keys', [
            'auth_token' => $token,
            'amount_cents' => $amount,
            'expiration' => 3600,
            'order_id' => $orderId,
            'currency' => 'EGP',

            'billing_data' => [
                "first_name" => "Customer",
                "last_name" => "User",
                "email" => "test@test.com",
                "phone_number" => "+201000000000",
                "apartment" => "NA",
                "floor" => "NA",
                "street" => "NA",
                "building" => "NA",
                "city" => "Cairo",
                "country" => "EG",
                "state" => "Cairo"
            ],

            'integration_id' => config('services.paymob.integration_id')
        ]);
    }

    // 5. CHECKOUT URL
    public function checkoutUrl($token)
    {
        return "https://accept.paymob.com/api/acceptance/iframes/"
            . config('services.paymob.iframe_id')
            . "?payment_token=" . $token;
    }

    // 6. VERIFY (later webhook use)
  public function verify(array $data): bool
{
    return isset($data['success']) && $data['success'];
}

public function refund(string $transactionId): array
{
    
    return $this->request('POST', '/acceptance/capture', [
        'auth_token' => $this->auth(),
        'transaction_id' => $transactionId,
    ]);
}
}