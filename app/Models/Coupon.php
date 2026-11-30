<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    public const PERCENT = 'percent';

    public const FIXED = 'fixed';

    protected $fillable = [
        'name', 'code', 'type', 'value', 'min_subtotal', 'is_active', 'starts_at', 'ends_at',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_subtotal' => 'decimal:2',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Coupon $coupon): void {
            $coupon->code = strtoupper(trim((string) $coupon->code));
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(fn (Builder $inner) => $inner->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $inner) => $inner->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function discountAmount(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0;
        }
        if ($this->min_subtotal !== null && $subtotal + 0.0001 < (float) $this->min_subtotal) {
            return 0;
        }
        $amount = $this->type === self::PERCENT
            ? $subtotal * ((float) $this->value) / 100
            : (float) $this->value;

        return round(min($amount, $subtotal), 2);
    }
}
