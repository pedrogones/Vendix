<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart\CartService;
use App\Services\Cart\CouponService;
use App\Services\Chatbot\ProductRuleService;
use App\Services\Storefront\ProductMetrics;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontCartController extends Controller
{
    public function show(Request $request, CartService $cart): JsonResponse
    {
        return response()->json($this->payload($cart, $request->session()->getId()));
    }

    public function add(Request $request, CartService $cart, ProductRuleService $rules, ProductMetrics $metrics): JsonResponse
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

        try {
            $data = $cart->addItem($sessionId, $product, $quantity, []);
        } catch (DomainException $exception) {
            return response()->json(['ok' => false, 'reply' => $exception->getMessage(), ...$this->payload($cart, $sessionId)], 422);
        }

        rescue(fn () => $metrics->recordCartAddition($product));

        return response()->json(['ok' => true, ...$this->format($data)]);
    }

    public function remove(Request $request, CartService $cart, string $productId): JsonResponse
    {
        $id = filter_var($productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return response()->json(['ok' => true, ...$this->format($cart->removeItem($request->session()->getId(), $id))]);
    }

    public function applyCoupon(Request $request, CartService $cart, CouponService $coupons): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $sessionId = $request->session()->getId();
        try {
            return response()->json(['ok' => true, ...$this->format($coupons->apply($sessionId, $data['code'], $cart))]);
        } catch (DomainException $e) {
            return response()->json(['ok' => false, 'reply' => $e->getMessage(), ...$this->payload($cart, $sessionId)], 422);
        }
    }

    public function removeCoupon(Request $request, CartService $cart, CouponService $coupons): JsonResponse
    {
        return response()->json(['ok' => true, ...$this->format($coupons->remove($request->session()->getId(), $cart))]);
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
            'discount' => $data['discount'] ?? 0,
            'total' => $data['total'] ?? ($data['subtotal'] ?? 0),
            'coupon' => $data['coupon'] ?? null,
        ];
    }

    private function payload(CartService $cart, string $sessionId): array
    {
        return $this->format($cart->get($sessionId));
    }
}
