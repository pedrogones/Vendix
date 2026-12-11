<?php

namespace App\Services\Products;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class ProductLookupService
{
    public function lookup(string $barcode): ?array
    {
        return $this->lookupBluesoft($barcode);
    }

    protected function lookupBluesoft(string $barcode): ?array
    {
        $baseUrl = rtrim((string) config('services.bluesoft.url'), '/');

        $token = trim((string) config('services.bluesoft.token'));

        if ($baseUrl === '' || $token === '') {
            return null;
        }

        try {
            $response = Http::connectTimeout(4)->timeout(10)
                ->withHeaders([
                    'X-Cosmos-Token' => $token,
                    'User-Agent' => (string) config('services.bluesoft.user_agent'),
                    'Accept' => 'application/json',
                ])
                ->get($baseUrl.'/gtins/'.rawurlencode($barcode).'.json');
        } catch (ConnectionException) {
            logger()->warning('Falha de conexão na consulta de produtos pelo Cosmos.');

            return null;
        }

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->ok()) {
            logger()->error('Bluesoft lookup failed', [
                'barcode' => $barcode,
                'status' => $response->status(),
            ]);

            return null;
        }

        $data = $response->json();
        $name = data_get($data, 'description');

        if (! is_string($name) || trim($name) === '') {
            return null;
        }

        return [
            'name' => $name,
            'description' => Arr::get($data, 'ncm.full_description'),
            'brand' => Arr::get($data, 'brand.name'),
            'category' => Arr::get($data, 'category.description'),
            'weight' => Arr::get($data, 'package.quantity'),
            'thumbnail' => Arr::get($data, 'thumbnail'),
        ];

    }
}
