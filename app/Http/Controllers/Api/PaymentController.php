<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Factories\PaymentFactory;
use App\Enum\PaymentProvider;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function createPayment(
        Request $request,
        Order $order,
        PaymentFactory $factory
    ) {
        // 1. Validate provider
        $request->validate([
            'provider' => 'required|in:' . implode(',', PaymentProvider::values()),
        ]);

        // 2. Check ownership
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // 3. Check order
        if (!$order->canAcceptPayment()) {
            return response()->json(['message' => 'Order not payable'], 400);
        }

        // 4. Create payment FIRST (fix bug)
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'provider' => $request->provider,
            'amount' => $order->total,
            'currency' => 'egp',
            'status' => 'pending',
            'metadata' => [
                'order_number' => $order->order_number,
            ],
        ]);

        // 5. Get gateway
        $provider = PaymentProvider::from($request->provider);
        $gateway = $factory->make($provider);

        // 6. Paymob / Stripe / Fawry
        $result = $gateway->pay([
            'order' => $order,
            'payment' => $payment
        ]);

        // 7. Update transaction id
        $payment->update([
            'transaction_id' => $result['transaction_id'] ?? null,
            'metadata' => array_merge($payment->metadata, [
                'checkout_url' => $result['checkout_url'] ?? null,
            ]),
        ]);

        return response()->json([
            'checkout_url' => $result['checkout_url'],
            'payment_id' => $payment->id,
        ]);
    }
}