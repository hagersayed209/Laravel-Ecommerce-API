<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymobWebhookController extends Controller
{
  public function handle(Request $request)
{
    $data = $request->all();

    // Verify HMAC
    if (!$this->verifyHmac($data)) {
        return response()->json([
            'error' => 'Invalid HMAC'
        ], 403);
    }

    // Get order id
    $orderId = $data['merchant_order_id'] ?? null;

    if (!$orderId) {
        return response()->json([
            'error' => 'Missing order id'
        ], 400);
    }

    // Find payment
    $payment = Payment::where(
        'transaction_id',
        $data['order'] ?? null
    )->orWhere(
        'order_id',
        $orderId
    )->first();

    if (!$payment) {
        return response()->json([
            'error' => 'Payment not found'
        ], 404);
    }

    // Prevent duplicate processing
    if ($payment->isFinal()) {
        return response()->json([
            'message' => 'Payment already processed'
        ]);
    }

    // State Machine
    if ($data['success']) {

        $payment->markAsCompleted(
            $data['id'] ?? null,
            $data
        );

    } else {

        $payment->markAsFailed($data);
    }

    return response()->json([
        'received' => true
    ]);
}

    /**
     * HMAC Verification (Paymob Standard)
     */
    private function verifyHmac(array $data): bool
    {
        $hmac = $data['hmac'] ?? null;

        if (!$hmac) {
            return false;
        }

        unset($data['hmac']);

        $fields = [
            'amount_cents',
            'created_at',
            'currency',
            'order',
            'success',
        ];

        $string = '';

        foreach ($fields as $field) {
            $string .= $data[$field] ?? '';
        }

        $calculatedHmac = hash_hmac(
            'sha512',
            $string,
            config('services.paymob.hmac_secret')
        );

        return hash_equals($hmac, $calculatedHmac);
    }
}
