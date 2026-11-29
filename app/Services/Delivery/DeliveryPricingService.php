<?php

namespace App\Services\Delivery;

use App\Models\DeliveryParameter;
use Illuminate\Validation\ValidationException;

class DeliveryPricingService
{
    public function activeParameters(bool $lockForUpdate = false): ?DeliveryParameter
    {
        return DeliveryParameter::current($lockForUpdate);
    }

    /**
     * @return array{delivery_fee:float,max_radius_km:float,estimated_time_minutes:int,base_fee:float,price_per_km:float,minutes_per_km:int}
     */
    public function quote(float $distanceKm, bool $lockForUpdate = false): array
    {
        $parameters = $this->activeParameters($lockForUpdate);

        if (! $parameters instanceof DeliveryParameter) {
            throw ValidationException::withMessages([
                'distance_km' => 'A entrega está indisponível no momento.',
            ]);
        }

        if (! is_finite($distanceKm) || $distanceKm < 0) {
            throw ValidationException::withMessages([
                'distance_km' => 'Distância inválida para calcular a entrega.',
            ]);
        }

        $maxRadius = (float) $parameters->max_radius_km;

        if ($distanceKm > $maxRadius) {
            throw ValidationException::withMessages([
                'distance_km' => sprintf(
                    'A loja atende até %s km.',
                    number_format($maxRadius, 2, ',', '.')
                ),
            ]);
        }

        $baseFee = (float) $parameters->base_fee;
        $pricePerKm = (float) $parameters->price_per_km;
        $minutesPerKm = max(1, (int) $parameters->estimated_time_minutes);

        $deliveryFee = round($baseFee + ($distanceKm * $pricePerKm), 2);
        if ($baseFee < 0 || $pricePerKm < 0 || $deliveryFee > 99999999.99) {
            throw ValidationException::withMessages([
                'distance_km' => 'A tarifa deste bairro precisa ser revisada pela loja.',
            ]);
        }
        $estimatedTimeMinutes = max(1, (int) ceil($distanceKm * $minutesPerKm));

        return [
            'delivery_fee' => $deliveryFee,
            'max_radius_km' => $maxRadius,
            'estimated_time_minutes' => $estimatedTimeMinutes,
            'base_fee' => $baseFee,
            'price_per_km' => $pricePerKm,
            'minutes_per_km' => $minutesPerKm,
        ];
    }
}
