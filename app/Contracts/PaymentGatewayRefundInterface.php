<?php

namespace App\Contracts;

interface PaymentGatewayRefundInterface
{
    /**
     * Check live transaction status at the payment gateway.
     *
     * @return array{status: string, paid: bool, raw?: array}
     *         status: 'paid' | 'pending' | 'failed' | 'unknown'
     */
    public function checkTransactionStatus(string $gatewayReference): array;

    /**
     * Issue an automatic refund or void for a late-deducted transaction.
     *
     * @return array{success: bool, refund_id?: string|null, message?: string}
     */
    public function refundTransaction(string $gatewayReference, int $amountCents, string $reason): array;
}
