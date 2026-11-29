<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('normalized_name', 120)->unique();
            $table->decimal('distance_km', 8, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->string('delivery_neighborhood', 120)->nullable();
            $table->decimal('delivery_distance_km', 8, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn(['delivery_fee', 'delivery_neighborhood', 'delivery_distance_km']);
        });

        Schema::dropIfExists('delivery_zones');
    }
};
