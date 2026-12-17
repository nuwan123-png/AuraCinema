<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movie_requests', function (Blueprint $table) {
            $table->boolean('is_priority')->default(false)->index();
            $table->unsignedBigInteger('user_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('movie_requests', function (Blueprint $table) {
            $table->dropColumn(['is_priority', 'user_id']);
        });
    }
};
