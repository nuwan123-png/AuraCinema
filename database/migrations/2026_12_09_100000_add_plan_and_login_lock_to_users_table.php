<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Premium plan: active while premium_until is in the future. NULL = free plan.
            $table->timestamp('premium_until')->nullable()->after('bio');
            // Login lockout: 3 wrong passwords in a row disable sign-in for a while.
            $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('premium_until');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['premium_until', 'failed_login_attempts', 'locked_until']);
        });
    }
};
