<?php

namespace App\Console\Commands;

use App\Services\PaymentTimeoutService;
use Illuminate\Console\Command;

class ReconcileExpiredPayments extends Command
{
    protected $signature = 'payments:reconcile-expired';

    protected $description = 'Expire timed-out pending checkouts and auto-refund late gateway deductions.';

    public function handle(PaymentTimeoutService $service): int
    {
        $summary = $service->reconcileExpiredPendingPayments();

        $this->info(sprintf(
            'Checked: %d | Expired: %d | Auto-refunded: %d | Manual needed: %d',
            $summary['checked'],
            $summary['expired'],
            $summary['auto_refunded'],
            $summary['manual_needed']
        ));

        return self::SUCCESS;
    }
}
