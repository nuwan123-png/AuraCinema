<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayRefundInterface;
use Illuminate\Support\Facades\Log;

/**
 * Default safe adapter for manual Bank Transfer setups.
 * When you connect PayHere, WebXPay, Genie, or Stripe, implement
 * PaymentGatewayRefundInterface and bind it in AppServiceProvider.
 */
class NullRefundGateway implements PaymentGatewayRefundInterface
{
    public function checkTransactionStatus(string $gatewayReference): array
    {
        return [
            'status' => 'unknown',
            'paid' => false,
        ];
    }

    public function refundTransaction(string $gatewayReference, int $amountCents, string $reason): array
    {
        Log::warning('Auto-refund requested but no online payment gateway adapter is configured yet.', [
            'gateway_reference' => $gatewayReference,
            'amount_cents' => $amountCents,
            'reason' => $reason,
        ]);

        return [
            'success' => false,
            'refund_id' => null,
            'message' => 'Manual review required: online gateway refund adapter not bound yet.',
        ];
    }
}
