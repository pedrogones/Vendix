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
        Schema::create('deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')
                ->constrained('sales')
                ->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('address');
            $table->string('neighborhood');
            $table->decimal('distance_km', 8, 2);
            $table->decimal('delivery_fee', 10, 2);
            $table->enum('status', [
                'pending',
                'preparing',
                'out_for_delivery',
                'delivered',
                'canceled',
            ])->default('pending');
            $table->timestamp('created_at')->useCurrent();

            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
