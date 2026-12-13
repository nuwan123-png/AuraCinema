<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Monthly / Annual
            $table->string('slug')->unique(); // monthly / annual
            $table->decimal('price', 10, 2); // 250.00 / 500.00
            $table->unsignedInteger('duration_days'); // 30 / 365
            $table->boolean('is_active')->default(true);
            $table->json('features')->nullable(); // optional: ads off, 1080p, fast download
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};