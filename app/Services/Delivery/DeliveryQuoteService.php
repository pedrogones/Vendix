<?php

namespace App\Services\Delivery;

use App\Exceptions\DeliveryQuoteUnavailableException;
use App\Models\DeliveryZone;
use App\Services\Products\ProductPricingService;
use Illuminate\Validation\ValidationException;

class DeliveryQuoteService
{
    public function __construct(
        private readonly DeliveryPricingService $deliveryPricing,
        private readonly ProductPricingService $pricing,
    ) {}

    public function hasCoverage(): bool
    {
        $parameters = $this->deliveryPricing->activeParameters();

        return $parameters !== null && DeliveryZone::query()
            ->where('is_active', true)
            ->where('distance_km', '<=', $parameters->max_radius_km)
            ->exists();
    }

    /** @return array{neighborhood: string, distance_km: string, fee_cents: int} */
    public function quote(string $neighborhood, bool $lockForUpdate = false): array
    {
        $zone = DeliveryZone::query()
            ->where('normalized_name', DeliveryZone::normalizeName($neighborhood))
            ->where('is_active', true)
            ->when($lockForUpdate, fn ($query) => $query->lockForUpdate())
            ->first();

        if (! $zone) {
            throw new DeliveryQuoteUnavailableException('Esse bairro ainda não está na área de entrega cadastrada.');
        }

        try {
            $pricing = $this->deliveryPricing->quote((float) $zone->distance_km, $lockForUpdate);
        } catch (ValidationException $exception) {
            throw new DeliveryQuoteUnavailableException($exception->validator->errors()->first('distance_km'), previous: $exception);
        }

        return [
            'neighborhood' => $zone->name,
            'distance_km' => $zone->distance_km,
            'fee_cents' => $this->pricing->cents($pricing['delivery_fee']),
        ];
    }
}
