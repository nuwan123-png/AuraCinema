<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('movies', 'is_ad_free')) {
            Schema::table('movies', function (Blueprint $table) {
                $table->boolean('is_ad_free')->default(false)->after('watch_with_sub');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('movies', 'is_ad_free')) {
            Schema::table('movies', function (Blueprint $table) {
                $table->dropColumn('is_ad_free');
            });
        }
    }
};