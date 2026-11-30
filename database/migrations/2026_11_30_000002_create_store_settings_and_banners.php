<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('trade_name');
            $table->string('legal_name')->nullable();
            $table->string('cnpj', 20)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('hours')->nullable();
            $table->boolean('pickup_enabled')->default(true);
            $table->string('delivery_text', 240)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('instagram')->nullable();
            $table->string('facebook')->nullable();
            $table->text('legal_notice')->nullable();
            $table->string('hero_fallback', 7)->nullable();
            $table->timestamps();
        });

        Schema::create('storefront_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('title')->nullable();
            $table->string('subtitle', 180)->nullable();
            $table->string('link', 240)->nullable();
            $table->string('image_path');
            $table->unsignedTinyInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_banners');
        Schema::dropIfExists('store_settings');
    }
};
