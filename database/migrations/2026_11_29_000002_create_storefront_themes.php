<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storefront_theme_versions', function (Blueprint $table): void {
            $table->id();
            $table->json('settings');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('restored_from_id')->nullable()->constrained('storefront_theme_versions');
            $table->timestamp('created_at');
        });

        Schema::create('storefront_themes', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('draft')->nullable();
            $table->unsignedBigInteger('revision')->default(0);
            $table->foreignId('published_version_id')->nullable()->constrained('storefront_theme_versions');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_themes');
        Schema::dropIfExists('storefront_theme_versions');
    }
};
