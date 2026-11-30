<?php

namespace App\Services\Cart;

use App\Models\Coupon;
use DomainException;
use Illuminate\Support\Facades\Schema;

class CouponService
{
    public function apply(string $sessionId, string $code, CartService $cart): array
    {
        $coupon = $this->findUsable(strtoupper(trim($code)));
        if (! $coupon) {
            throw new DomainException('Cupom inválido ou fora da validade.');
        }

        return $cart->synchronized($sessionId, function () use ($sessionId, $coupon, $cart): array {
            $state = $cart->get($sessionId);
            $amount = $coupon->discountAmount((float) $state['subtotal']);
            if ($amount <= 0) {
                throw new DomainException('Este cupom não se aplica ao valor atual da sacola.');
            }
            $state['coupon'] = ['code' => $coupon->code, 'name' => $coupon->name];

            return $cart->put($sessionId, $state);
        });
    }

    public function remove(string $sessionId, CartService $cart): array
    {
        return $cart->synchronized($sessionId, function () use ($sessionId, $cart): array {
            $state = $cart->get($sessionId);
            $state['coupon'] = null;

            return $cart->put($sessionId, $state);
        });
    }

    public function activeList()
    {
        if (! Schema::hasTable('coupons')) {
            return collect();
        }

        return Coupon::query()->active()->orderBy('code')->get();
    }

    public function findUsable(string $code): ?Coupon
    {
        if (! Schema::hasTable('coupons') || $code === '') {
            return null;
        }

        return Coupon::query()->active()->where('code', $code)->first();
    }
}
