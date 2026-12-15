<?php

namespace App\Services\Products;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class OpenFoodFactsProductLookup
{
    public function lookup(string $barcode): ?array
    {
        return $this->lookupWithStatus($barcode)->product;
    }

    public function lookupWithStatus(string $barcode): CatalogLookupResult
    {
        if (! Gtin::isValid($barcode)) {
            return new CatalogLookupResult('GTIN inválido.');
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
            return new CatalogLookupResult(CatalogLookupResult::UNAVAILABLE);
        }

        if (! $response->ok()) {
            return CatalogLookupResult::fromHttpError($response->status());
        }

        if ($response->json('status') !== 'success' || $response->json('product.code') !== $barcode) {
            return new CatalogLookupResult(CatalogLookupResult::NOT_FOUND);
        }

        $name = $this->text($response->json('product.product_name_pt'))
            ?? $this->text($response->json('product.product_name'));

        if ($name === null) {
            return new CatalogLookupResult(CatalogLookupResult::NOT_FOUND);
        }

        return new CatalogLookupResult('Produto encontrado.', [
            'name' => $name,
            'brand' => $this->text($response->json('product.brands')),
            'quantity' => $this->text($response->json('product.quantity')),
            'url' => 'https://br.openfoodfacts.org/product/'.$barcode,
        ]);
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
