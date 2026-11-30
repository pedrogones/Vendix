<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->text('includes');
            $table->string('price_label')->default('Sob consulta');
            $table->unsignedTinyInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('platform_plans')->insert([
            [
                'name' => 'Loja piloto',
                'tagline' => 'Uma loja no ar, para validar o dia a dia',
                'includes' => "PDV, estoque e caixa\nVitrine e pedido no chat\nUma loja, um subdomínio",
                'price_label' => 'Sob consulta',
                'sort' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Loja + vitrine',
                'tagline' => 'Operação no balcão e catálogo público',
                'includes' => "Tudo do piloto\nPersonalização da vitrine\nAssistente do lojista",
                'price_label' => 'Sob consulta',
                'sort' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Central multi-loja',
                'tagline' => 'Motor Central com várias lojas isoladas',
                'includes' => "Provisionamento e convites\nBanco próprio por loja\nSuspensão e adoção",
                'price_label' => 'Sob consulta',
                'sort' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_plans');
    }
};
