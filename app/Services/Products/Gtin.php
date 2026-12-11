<?php

namespace App\Services\Products;

final class Gtin
{
    public static function isValid(string $code): bool
    {
        if (! preg_match('/\A(?:[0-9]{8}|[0-9]{12,14})\z/', $code)) {
            return false;
        }

        $sum = 0;
        $weight = 3;

        for ($index = strlen($code) - 2; $index >= 0; $index--) {
            $sum += (int) $code[$index] * $weight;
            $weight = $weight === 3 ? 1 : 3;
        }

        return (int) $code[strlen($code) - 1] === (10 - ($sum % 10)) % 10;
    }
}
