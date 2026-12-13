<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->cascadeOnDelete();

            $table->string('gateway'); // e.g. payhere, stripe, local gateway name
            $table->decimal('amount', 10, 2); // 250.00 / 500.00
            $table->string('currency', 10)->default('LKR');

            $table->string('status')->default('pending'); // pending, paid, failed, expired
            $table->string('transaction_id')->nullable()->unique();
            $table->string('gateway_reference')->nullable()->index();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable(); // optional: payment/session expiry

            $table->json('meta')->nullable(); // webhook raw response, extra info
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};