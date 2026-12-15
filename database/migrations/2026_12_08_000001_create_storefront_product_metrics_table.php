<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storefront_product_metrics', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedBigInteger('detail_views')->default(0);
            $table->unsignedBigInteger('cart_additions')->default(0);
            $table->primary(['product_id', 'day']);
            $table->index('day');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_product_metrics');
    }
};
