<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function targetTables(): array
    {
        $configured = config('auracinema_checkout.payments_table');
        $candidates = array_values(array_unique(array_filter([
            $configured,
            'subscription_payments',
            'payments',
        ])));

        return array_values(array_filter($candidates, fn (string $t) => Schema::hasTable($t)));
    }

    public function up(): void
    {
        foreach ($this->targetTables() as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'expires_at')) {
                    $table->timestamp('expires_at')->nullable()->index();
                }

                if (! Schema::hasColumn($tableName, 'gateway_reference')) {
                    $table->string('gateway_reference', 120)->nullable()->index();
                }

                if (! Schema::hasColumn($tableName, 'refunded_at')) {
                    $table->timestamp('refunded_at')->nullable();
                }

                if (! Schema::hasColumn($tableName, 'refund_reason')) {
                    $table->string('refund_reason', 255)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->targetTables() as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                foreach (['refund_reason', 'refunded_at', 'gateway_reference', 'expires_at'] as $col) {
                    if (Schema::hasColumn($tableName, $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
