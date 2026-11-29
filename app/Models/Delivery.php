<?php

namespace App\Models;

use App\Services\Delivery\DeliveryPricingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Delivery extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELED = 'canceled';

    public const UPDATED_AT = null;

    protected $fillable = [
        'sale_id',
        'customer_name',
        'customer_phone',
        'address',
        'neighborhood',
        'distance_km',
        'delivery_fee',
        'status',
    ];

    protected $casts = [
        'distance_km' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $delivery): void {
            $quote = app(DeliveryPricingService::class)->quote((float) $delivery->distance_km);
            $delivery->delivery_fee = $quote['delivery_fee'];
        });
    }

    /**
     * @return array<string,string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_PREPARING => 'Preparing',
            self::STATUS_OUT_FOR_DELIVERY => 'Out for delivery',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_CANCELED => 'Canceled',
        ];
    }

    public function getEstimatedTimeMinutesAttribute(): int
    {
        try {
            return app(DeliveryPricingService::class)->quote((float) $this->distance_km)['estimated_time_minutes'];
        } catch (ValidationException) {
            return 0;
        }
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
