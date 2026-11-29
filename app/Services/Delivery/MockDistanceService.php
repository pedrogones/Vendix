<?php

namespace App\Services\Delivery;

use Illuminate\Support\Str;

class MockDistanceService
{
    public function calculate(string $address, string $neighborhood): float
    {
        $seed = (string) Str::of($address . '|' . $neighborhood)
            ->lower()
            ->ascii()
            ->replaceMatches('/\s+/', ' ')
            ->trim();

        if ($seed === '') {
            return 0.0;
        }

        $hash = abs(crc32($seed));
        $distance = 0.8 + (($hash % 1800) / 100);

        return round($distance, 2);
    }
}
