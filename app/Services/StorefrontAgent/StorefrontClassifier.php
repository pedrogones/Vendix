<?php

namespace App\Services\StorefrontAgent;

use App\Models\DeliveryZone;
use App\Services\Ai\AgentContext;
use App\Services\Ai\GeminiAgent;
use App\Services\Cart\CartService;
use App\Services\Chatbot\ProductRuleService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class StorefrontClassifier
{
    public const INTENTS = [
        'product_lookup',
        'product_question',
        'promotions_lookup',
        'order_start',
        'order_remove_item',
        'order_summary',
        'order_confirm',
        'order_status',
        'human_help',
        'delivery_info',
        'quote_delivery',
        'payment_info',
        'store_info',
        'unsupported',
        'fallback',
    ];

    public function __construct(
        private GeminiAgent $gemini,
        private ProductRuleService $products,
        private CartService $cart,
        private StorePublicProfile $store,
    ) {}

    public function configured(): bool
    {
        return $this->gemini->configured(AgentContext::StorefrontShopper);
    }

    /**
     * @return array{intent: string, entities: array<string, mixed>, confidence: float, source: string}|null
     */
    public function classify(string $message, array $state, string $sessionId): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        try {
            return $this->classifyWithModel($message, $state, $sessionId);
        } catch (Throwable $exception) {
            Log::warning('storefront_agent.classify_failed', [
                'store_id' => tenant('id'),
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array{intent: string, entities: array<string, mixed>, confidence: float, source: string}|null
     */
    private function classifyWithModel(string $message, array $state, string $sessionId): ?array
    {
        $candidates = $this->products->searchCandidates($message, 5);
        $catalog = $candidates->map(fn ($product): array => [
            'id' => (int) $product->id,
            'name' => $product->name,
            'price' => $this->products->pricing($product)['unit_price'],
            'promotion' => $this->products->pricing($product)['is_promotion'],
            'description' => mb_substr(trim(strip_tags((string) $product->description)), 0, 160),
        ])->values()->all();

        $cart = $this->cart->get($sessionId);
        $input = [
            'message' => $message,
            'step' => $state['step'] ?? 'idle',
            'store' => $this->store->toArray(),
            'cart' => [
                'total_items' => $cart['total_items'],
                'subtotal' => $cart['subtotal'],
                'items' => collect($cart['items'])->map(fn (array $item): array => [
                    'product_id' => (int) $item['product_id'],
                    'name' => $item['name'],
                    'quantity' => (int) $item['quantity'],
                ])->values()->all(),
            ],
            'catalog_matches' => $catalog,
            'delivery_neighborhoods' => $this->neighborhoods(),
        ];

        try {
            $decoded = $this->gemini->generate(
                AgentContext::StorefrontShopper,
                $this->instruction(),
                $input,
                $this->schema(),
                480,
            );
            $answer = Validator::make($decoded, [
                'intent' => 'required|string|in:'.implode(',', self::INTENTS),
                'product_name' => 'nullable|string|max:120',
                'product_ids' => 'nullable|array|max:5',
                'product_ids.*' => 'integer',
                'quantity' => 'nullable|integer|min:1|max:999',
                'neighborhood' => 'nullable|string|max:80',
                'question' => 'nullable|string|max:240',
            ])->validate();
        } catch (Throwable $exception) {
            Log::warning('storefront_agent.classify_failed', [
                'store_id' => tenant('id'),
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        $allowedIds = collect($catalog)->pluck('id')->all();
        $productIds = array_values(array_intersect(
            array_map('intval', $answer['product_ids'] ?? []),
            $allowedIds,
        ));

        return [
            'intent' => $answer['intent'],
            'entities' => [
                'product_name' => filled($answer['product_name'] ?? null) ? trim((string) $answer['product_name']) : null,
                'product_ids' => $productIds,
                'quantity' => isset($answer['quantity']) ? (int) $answer['quantity'] : null,
                'neighborhood' => filled($answer['neighborhood'] ?? null) ? trim((string) $answer['neighborhood']) : null,
                'question' => filled($answer['question'] ?? null) ? trim((string) $answer['question']) : $message,
            ],
            'confidence' => 0.9,
            'source' => 'storefront_agent',
        ];
    }

    /**
     * @return list<string>
     */
    private function neighborhoods(): array
    {
        try {
            return DeliveryZone::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(20)
                ->pluck('name')
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    private function instruction(): string
    {
        return <<<'TEXT'
Você classifica a fala de um cliente na vitrine de uma loja brasileira do Vendix. Responda só no JSON do esquema.
Não invente produto, preço, bairro ou dado que não esteja em catalog_matches, store ou delivery_neighborhoods.
product_lookup: preço, estoque ou ficha objetiva. product_question: dúvida (rende, o que é, se tem X) sobre um produto do catálogo.
order_start adiciona ao carrinho. quote_delivery estima frete de um bairro da lista. store_info é telefone, endereço ou horário da loja.
unsupported: outra loja, alterar preço, pedir senha, CPF ou assunto fora da compra.
quantity e product_ids só a partir da mensagem e de catalog_matches. Sem match claro, deixe product_ids vazio e use product_name.
TEXT;
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'intent' => ['type' => 'string', 'enum' => self::INTENTS],
                'product_name' => ['type' => ['string', 'null']],
                'product_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                'quantity' => ['type' => ['integer', 'null']],
                'neighborhood' => ['type' => ['string', 'null']],
                'question' => ['type' => ['string', 'null']],
            ],
            'required' => ['intent'],
            'additionalProperties' => false,
        ];
    }
}
