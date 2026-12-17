<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Money moves from decimal rupees to integer cents.
 * plans.price -> plans.price_cents, payments.amount -> payments.amount_cents.
 * Existing rows are converted (250.00 becomes 25000).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plans') && ! Schema::hasColumn('plans', 'price_cents')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->unsignedBigInteger('price_cents')->default(0)->after('slug');
            });

            DB::table('plans')->orderBy('id')->each(function ($row) {
                DB::table('plans')->where('id', $row->id)
                    ->update(['price_cents' => (int) round(((float) $row->price) * 100)]);
            });

            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('price');
            });
        }

        if (Schema::hasTable('payments') && ! Schema::hasColumn('payments', 'amount_cents')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unsignedBigInteger('amount_cents')->default(0)->after('gateway');
            });

            DB::table('payments')->orderBy('id')->each(function ($row) {
                DB::table('payments')->where('id', $row->id)
                    ->update(['amount_cents' => (int) round(((float) $row->amount) * 100)]);
            });

            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('plans') && Schema::hasColumn('plans', 'price_cents')) {
            Schema::table('plans', fn (Blueprint $t) => $t->decimal('price', 10, 2)->default(0)->after('slug'));
            DB::table('plans')->update(['price' => DB::raw('price_cents / 100.0')]);
            Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('price_cents'));
        }

        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'amount_cents')) {
            Schema::table('payments', fn (Blueprint $t) => $t->decimal('amount', 10, 2)->default(0)->after('gateway'));
            DB::table('payments')->update(['amount' => DB::raw('amount_cents / 100.0')]);
            Schema::table('payments', fn (Blueprint $t) => $t->dropColumn('amount_cents'));
        }
    }
};
