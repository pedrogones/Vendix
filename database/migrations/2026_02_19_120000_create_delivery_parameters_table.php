<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('delivery_parameters', function (Blueprint $table): void {
            $table->id();
            $table->decimal('max_radius_km', 8, 2);
            $table->decimal('price_per_km', 10, 2);
            $table->decimal('base_fee', 10, 2)->default(0);
            $table->unsignedInteger('estimated_time_minutes')->default(0);
            $table->boolean('is_active')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_parameters');
    }
};
