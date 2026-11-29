<?php

use App\Models\Sale;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->timestamp('confirmed_at')->nullable()->index();
        });

        $stockDate = DB::table('stock_movements')
            ->selectRaw('MAX(created_at)')
            ->whereColumn('reference_id', 'sales.id')
            ->where('reference_type', Sale::class)
            ->where('reason', 'sale')
            ->where('type', 'out');

        DB::table('sales')->whereIn('status', ['confirmed', 'canceled'])->update([
            'confirmed_at' => DB::raw('COALESCE(('.$stockDate->toRawSql().'), sales.created_at)'),
        ]);

        Schema::table('sale_payments', function (Blueprint $table): void {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('sale_payments', function (Blueprint $table): void {
            $table->dropIndex(['created_at']);
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex(['confirmed_at']);
            $table->dropColumn('confirmed_at');
        });
    }
};
