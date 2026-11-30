<?php

namespace App\Services\Chatbot;

use App\Services\StorefrontAgent\StorefrontClassifier;
use Illuminate\Support\Str;

class IntentClassifierService
{
    public function __construct(private StorefrontClassifier $storefront) {}

    /**
     * @param  array<string, mixed>  $state
     * @return array{intent: string, entities: array<string, mixed>, confidence: float, source: string}
     */
    public function classify(string $message, array $state = [], ?string $sessionId = null): array
    {
        $fromAgent = $sessionId !== null ? $this->storefront->classify($message, $state, $sessionId) : null;

        return $fromAgent ?? $this->classifyWithRules($message);
    }

    /**
     * @return array{intent: string, entities: array<string, mixed>, confidence: float, source: string}
     */
    private function classifyWithRules(string $message): array
    {
        $normalized = $this->normalize($message);
        $quantity = $this->extractQuantity($normalized);
        $productName = $this->extractProductName($normalized);

        if (Str::contains($normalized, ['promocao', 'promocoes', 'oferta', 'ofertas', 'desconto'])) {
            return $this->result('promotions_lookup', $productName, $quantity, 0.76);
        }

        if (Str::contains($normalized, ['atendente', 'humano', 'ajuda da loja', 'falar com a loja', 'atendimento humano'])) {
            return $this->result('human_help', $productName, $quantity, 0.88);
        }

        if (Str::contains($normalized, ['status do pedido', 'andamento do pedido', 'onde esta meu pedido', 'consultar pedido', 'rastrear pedido'])) {
            return $this->result('order_status', $productName, $quantity, 0.86);
        }

        if (Str::contains($normalized, ['horario', 'onde fica', 'endereco da loja', 'telefone da loja', 'contato da loja'])) {
            return $this->result('store_info', $productName, $quantity, 0.84);
        }

        if (preg_match('/\b(entrega|frete|delivery)\b.+\b[a-z]{3,}/', $normalized) === 1
            || preg_match('/\b(no|em|para o|pro)\s+[a-z][a-z\s]{2,}$/', $normalized) === 1 && Str::contains($normalized, ['entrega', 'frete', 'delivery'])) {
            return $this->result('quote_delivery', $productName, $quantity, 0.8, neighborhood: $this->extractNeighborhood($normalized));
        }

        if (Str::contains($normalized, ['entrega', 'delivery', 'frete'])) {
            return $this->result('delivery_info', $productName, $quantity, 0.82);
        }

        if (Str::contains($normalized, ['pagamento', 'pix', 'cartao', 'credito', 'debito', 'parcelamento'])) {
            return $this->result('payment_info', $productName, $quantity, 0.85);
        }

        if (Str::contains($normalized, ['resumo', 'carrinho', 'subtotal', 'pedido atual'])) {
            return $this->result('order_summary', $productName, $quantity, 0.79);
        }

        if (Str::contains($normalized, ['remover', 'tirar', 'excluir', 'cancelar item'])) {
            return $this->result('order_remove_item', $productName, $quantity, 0.8);
        }

        if (Str::contains($normalized, ['confirmar', 'finalizar', 'fechar pedido', 'concluir'])) {
            return $this->result('order_confirm', $productName, $quantity, 0.81);
        }

        if (Str::contains($normalized, ['rende', 'o que e', 'como e', 'serve para', 'tem gluten', 'ingrediente'])) {
            return $this->result('product_question', $productName, $quantity, 0.74);
        }

        if (Str::contains($normalized, ['comprar', 'quero', 'adicionar', 'levar', 'montar pedido'])) {
            return $this->result('order_start', $productName, $quantity, 0.72);
        }

        if (Str::contains($normalized, ['produto', 'preco', 'valor', 'quanto custa', 'estoque'])) {
            return $this->result('product_lookup', $productName, $quantity, 0.7);
        }

        return $this->result('fallback', $productName, $quantity, 0.45);
    }

    /**
     * @return array{intent: string, entities: array<string, mixed>, confidence: float, source: string}
     */
    private function result(string $intent, ?string $productName, ?int $quantity, float $confidence, ?string $neighborhood = null): array
    {
        return [
            'intent' => $intent,
            'entities' => [
                'product_name' => $productName,
                'quantity' => $quantity,
                'product_ids' => [],
                'neighborhood' => $neighborhood,
                'question' => null,
            ],
            'confidence' => $confidence,
            'source' => 'rules',
        ];
    }

    private function normalize(string $message): string
    {
        return (string) Str::of($message)
            ->lower()
            ->ascii()
            ->replaceMatches('/\s+/', ' ')
            ->trim();
    }

    private function extractQuantity(string $normalizedMessage): ?int
    {
        if (preg_match('/\b([1-9][0-9]{0,2})\b/', $normalizedMessage, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function extractNeighborhood(string $normalizedMessage): ?string
    {
        if (preg_match('/\b(?:no|em|para o|pro|para)\s+([a-z][a-z\s]{2,})$/', $normalizedMessage, $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }

    private function extractProductName(string $normalizedMessage): ?string
    {
        $patterns = [
            '/(?:produto|item)\s+([a-z0-9\s\-]+)/',
            '/(?:quero|adicionar|comprar|levar|remover|tirar)\s+([a-z0-9\s\-]+)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalizedMessage, $matches) === 1) {
                $candidate = trim($matches[1]);
                $candidate = preg_replace('/\b(uma|um|duas|dois|tres|quatro|cinco|unidades?)\b/', '', $candidate) ?: $candidate;
                $candidate = trim($candidate);

                if ($candidate !== '') {
                    return $candidate;
                }
            }
        }

        return null;
    }
}
