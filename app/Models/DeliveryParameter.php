<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryParameter extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'max_radius_km',
        'price_per_km',
        'base_fee',
        'estimated_time_minutes',
        'is_active',
    ];

    protected $casts = [
        'max_radius_km' => 'decimal:2',
        'price_per_km' => 'decimal:2',
        'base_fee' => 'decimal:2',
        'estimated_time_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $parameter): void {
            if (! $parameter->is_active) {
                return;
            }

            self::query()
                ->whereKeyNot($parameter->getKey())
                ->where('is_active', true)
                ->update(['is_active' => false]);
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function current(bool $lockForUpdate = false): ?self
    {
        return self::query()
            ->active()
            ->orderByDesc('id')
            ->when($lockForUpdate, fn ($query) => $query->lockForUpdate())
            ->first();
    }
}
