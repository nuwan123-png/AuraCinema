<?php

namespace App\Services;

use App\Contracts\PaymentGatewayRefundInterface;
use App\Services\Gateways\NullRefundGateway;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PaymentTimeoutService
{
    private PaymentGatewayRefundInterface $gateway;
    private static bool $hooksRegistered = false;

    public function __construct(?PaymentGatewayRefundInterface $gateway = null)
    {
        $this->gateway = $gateway ?? new NullRefundGateway();
    }

    /**
     * Auto-detect whether the project uses `subscription_payments` or `payments`.
     */
    public static function resolvePaymentsTable(): ?string
    {
        $configured = config('auracinema_checkout.payments_table');
        if (is_string($configured) && $configured !== '' && Schema::hasTable($configured)) {
            return $configured;
        }

        foreach (['subscription_payments', 'payments'] as $candidate) {
            if (Schema::hasTable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Automatically save `expires_at` whenever a new pending payment row is created
     * through Eloquent (no controller edits required).
     */
    public static function registerModelHooks(): void
    {
        if (self::$hooksRegistered) {
            return;
        }
        self::$hooksRegistered = true;

        $candidates = [
            \App\Models\SubscriptionPayment::class,
            \App\Models\Payment::class,
        ];

        foreach ($candidates as $modelClass) {
            if (! class_exists($modelClass)) {
                continue;
            }

            $modelClass::creating(function ($payment): void {
                try {
                    $status = $payment->status ?? 'pending';
                    if ($status !== 'pending' || ! empty($payment->expires_at)) {
                        return;
                    }

                    $table = $payment->getTable();
                    if (Schema::hasColumn($table, 'expires_at')) {
                        $seconds = max(30, (int) config('auracinema_checkout.timeout_seconds', 300));
                        $payment->expires_at = now()->addSeconds($seconds);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Could not auto-set expires_at on payment creation', [
                        'error' => $e->getMessage(),
                    ]);
                }
            });
        }
    }

    /**
     * Calculate the expiry timestamp when a new checkout begins.
     */
    public function newExpiresAt(): Carbon
    {
        $seconds = max(30, (int) config('auracinema_checkout.timeout_seconds', 300));

        return now()->addSeconds($seconds);
    }

    /**
     * Call this from your online payment gateway webhook handler whenever the gateway
     * reports that money was deducted for a payment.
     *
     * Returns:
     *  - 'approved'             => Paid on time; safe to activate Premium.
     *  - 'auto_refunded'        => Paid AFTER timeout; gateway refund succeeded.
     *  - 'refund_manual_needed' => Paid AFTER timeout; gateway refund failed/unconfigured (Admin alerted).
     *  - 'already_processed'    => Duplicate webhook ignored safely.
     *  - 'not_found'            => Unknown payment ID.
     */
    public function handleGatewayPaidWebhook(int $paymentId, string $gatewayReference, ?int $amountCents = null): string
    {
        $table = self::resolvePaymentsTable();
        if (! $table) {
            return 'not_found';
        }

        return DB::transaction(function () use ($table, $paymentId, $gatewayReference, $amountCents) {
            $payment = DB::table($table)
                ->where('id', $paymentId)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return 'not_found';
            }

            if (in_array($payment->status, ['approved', 'paid', 'auto_refunded', 'refund_manual_needed'], true)) {
                return 'already_processed';
            }

            $isExpired = ! empty($payment->expires_at) && Carbon::parse($payment->expires_at)->isPast();

            if (! $isExpired && $payment->status === 'pending') {
                DB::table($table)
                    ->where('id', $paymentId)
                    ->update([
                        'gateway_reference' => $gatewayReference,
                        'updated_at' => now(),
                    ]);

                return 'approved';
            }

            // Deducted AFTER checkout timeout -> Trigger Auto-Refund
            $cents = $amountCents
                ?? (int) ($payment->amount_cents ?? $payment->amount ?? 0);

            return $this->executeAutoRefund($table, $payment, $gatewayReference, $cents, 'Late deduction after checkout timeout');
        });
    }

    /**
     * Called every minute by `php artisan payments:reconcile-expired`.
     * Marks timed-out pending payments as expired, and checks gateway status
     * if a gateway_reference exists so missed webhooks still get auto-refunded.
     */
    public function reconcileExpiredPendingPayments(): array
    {
        $summary = [
            'checked' => 0,
            'expired' => 0,
            'auto_refunded' => 0,
            'manual_needed' => 0,
        ];

        $table = self::resolvePaymentsTable();
        if (! $table || ! Schema::hasColumn($table, 'expires_at')) {
            return $summary;
        }

        $stuckPayments = DB::table($table)
            ->where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->limit(50)
            ->get();

        foreach ($stuckPayments as $payment) {
            $summary['checked']++;

            DB::transaction(function () use ($table, $payment, &$summary) {
                $locked = DB::table($table)
                    ->where('id', $payment->id)
                    ->lockForUpdate()
                    ->first();

                if (! $locked || $locked->status !== 'pending') {
                    return;
                }

                // If an online gateway reference exists, check if money was actually deducted
                if (! empty($locked->gateway_reference)) {
                    $statusCheck = $this->gateway->checkTransactionStatus($locked->gateway_reference);

                    if (! empty($statusCheck['paid'])) {
                        $cents = (int) ($locked->amount_cents ?? $locked->amount ?? 0);
                        $result = $this->executeAutoRefund(
                            $table,
                            $locked,
                            $locked->gateway_reference,
                            $cents,
                            'Missed webhook detected during timeout reconciliation'
                        );

                        if ($result === 'auto_refunded') {
                            $summary['auto_refunded']++;
                        } else {
                            $summary['manual_needed']++;
                        }

                        return;
                    }
                }

                // Not deducted -> mark as expired so the checkout concurrency slot is freed
                DB::table($table)
                    ->where('id', $locked->id)
                    ->update([
                        'status' => 'expired',
                        'updated_at' => now(),
                    ]);

                $summary['expired']++;
            });
        }

        return $summary;
    }

    private function executeAutoRefund(
        string $table,
        object $payment,
        string $gatewayReference,
        int $amountCents,
        string $reason
    ): string {
        $refund = $this->gateway->refundTransaction($gatewayReference, $amountCents, $reason);

        $newStatus = ! empty($refund['success']) ? 'auto_refunded' : 'refund_manual_needed';

        DB::table($table)
            ->where('id', $payment->id)
            ->update([
                'status' => $newStatus,
                'gateway_reference' => $gatewayReference,
                'refunded_at' => ! empty($refund['success']) ? now() : null,
                'refund_reason' => mb_substr($reason . ' | ' . ($refund['message'] ?? ''), 0, 250),
                'updated_at' => now(),
            ]);

        $this->notifyAdminTelegram($payment, $newStatus, $amountCents, $gatewayReference, $reason, $refund['message'] ?? '');

        return $newStatus;
    }

    private function notifyAdminTelegram(
        object $payment,
        string $status,
        int $amountCents,
        string $gatewayReference,
        string $reason,
        string $gatewayMsg
    ): void {
        $token = config('auracinema_checkout.telegram_bot_token');
        $chatId = config('auracinema_checkout.telegram_chat_id');

        if (empty($token) || empty($chatId)) {
            return;
        }

        $lkr = number_format($amountCents / 100, 2);
        $title = $status === 'auto_refunded' ? 'Auto-Refunded' : 'ACTION REQUIRED: Manual Refund';

        $lines = array_filter([
            "[AuraCinema Payment Alert] {$title}",
            "Payment ID: #{$payment->id}",
            "Amount: Rs. {$lkr}",
            "Gateway Ref: " . e($gatewayReference),
            "Reason: " . e($reason),
            $gatewayMsg !== '' ? "Gateway Note: " . e($gatewayMsg) : null,
        ]);

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => implode("\n", $lines),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send Telegram auto-refund alert', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
