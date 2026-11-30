<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart\CartService;
use App\Services\Chatbot\ProductRuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontCartController extends Controller
{
    public function show(Request $request, CartService $cart): JsonResponse
    {
        return response()->json($this->payload($cart, $request->session()->getId()));
    }

    public function add(Request $request, CartService $cart, ProductRuleService $rules): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);
        $sessionId = $request->session()->getId();
        $product = Product::query()->where('is_active', true)->findOrFail($data['product_id']);
        $quantity = (int) ($data['quantity'] ?? 1);
        $check = $rules->validateForSale($product, $cart->itemQuantity($sessionId, (int) $product->id) + $quantity);
        if (! $check['ok']) {
            return response()->json(['ok' => false, 'reply' => $check['message'], ...$this->payload($cart, $sessionId)], 422);
        }

        $data = $cart->addItem($sessionId, $product, $quantity, []);

        return response()->json(['ok' => true, ...$this->format($data)]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function format(array $data): array
    {
        return [
            'items' => array_values($data['items'] ?? []),
            'total_items' => $data['total_items'] ?? 0,
            'subtotal' => $data['subtotal'] ?? 0,
        ];
    }

    private function payload(CartService $cart, string $sessionId): array
    {
        return $this->format($cart->get($sessionId));
    }
}
