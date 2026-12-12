<?php

namespace App\Services\Products;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class OpenFoodFactsProductLookup
{
    public function lookup(string $barcode): ?array
    {
        if (! Gtin::isValid($barcode)) {
            return null;
        }

        try {
            $response = Http::acceptJson()
                ->withUserAgent('Vendix/1.0 (https://github.com/pedrogones/Vendix)')
                ->connectTimeout(2)
                ->timeout(4)
                ->get('https://world.openfoodfacts.org/api/v3.6/product/'.$barcode.'.json', [
                    'fields' => 'code,product_name_pt,product_name,brands,quantity',
                ]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->ok() || $response->json('status') !== 'success' || $response->json('product.code') !== $barcode) {
            return null;
        }

        $name = $this->text($response->json('product.product_name_pt'))
            ?? $this->text($response->json('product.product_name'));

        if ($name === null) {
            return null;
        }

        return [
            'name' => $name,
            'brand' => $this->text($response->json('product.brands')),
            'quantity' => $this->text($response->json('product.quantity')),
            'url' => 'https://br.openfoodfacts.org/product/'.$barcode,
        ];
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
