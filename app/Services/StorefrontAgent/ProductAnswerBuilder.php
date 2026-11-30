<?php

namespace App\Services\StorefrontAgent;

use App\Models\Product;
use App\Services\Chatbot\ProductRuleService;
use Illuminate\Support\Str;

class ProductAnswerBuilder
{
    private const UNLISTED = [
        'peso', 'grama', 'kg', 'litro', 'ml', 'validade', 'venc', 'marca', 'fabricante',
        'ingrediente', 'alergen', 'gluten', 'lactose', 'caloria', 'kcal', 'rende', 'porco',
        'origem', 'lote', 'conserv', 'saborizante',
    ];

    public function __construct(private ProductRuleService $products) {}

    public function answer(Product $product, string $question): string
    {
        $facts = $this->facts($product);
        $lines = [$facts['summary']];
        if ($facts['description'] !== '') {
            $lines[] = $facts['description'];
        }

        $normalizedQuestion = $this->normalize($question);
        $normalizedFacts = $this->normalize($facts['description'].' '.$product->name);
        $missing = [];
        foreach (self::UNLISTED as $stem) {
            if (str_contains($normalizedQuestion, $stem) && ! str_contains($normalizedFacts, $stem)) {
                $missing[] = $stem;
            }
        }

        if ($missing !== []) {
            $lines[] = 'Isso nao consta no cadastro deste produto. Posso chamar a loja ou adicionar ao pedido.';
        } elseif ($facts['description'] === '' && $this->asksBeyondPrice($normalizedQuestion)) {
            $lines[] = 'Alem do nome, preco e estoque, a loja nao cadastrou mais detalhes. Posso chamar a loja ou adicionar ao pedido.';
        }

        return implode(' ', $lines);
    }

    /**
     * @return array{summary: string, description: string}
     */
    public function facts(Product $product): array
    {
        return [
            'summary' => $this->products->buildProductSummary($product),
            'description' => trim(preg_replace('/\s+/', ' ', strip_tags((string) $product->description)) ?? ''),
        ];
    }

    private function asksBeyondPrice(string $normalizedQuestion): bool
    {
        return ! str_contains($normalizedQuestion, 'preco')
            && ! str_contains($normalizedQuestion, 'valor')
            && ! str_contains($normalizedQuestion, 'custa')
            && ! str_contains($normalizedQuestion, 'estoque')
            && ! str_contains($normalizedQuestion, 'quanto');
    }

    private function normalize(string $value): string
    {
        return (string) Str::of($value)->lower()->ascii()->replaceMatches('/\s+/', ' ')->trim();
    }
}
