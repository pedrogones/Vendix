<?php

namespace App\Services\StorefrontAgent;

class StorePublicProfile
{
    /**
     * @return array{
     *     name: string,
     *     phone: ?string,
     *     address: ?string,
     *     cnpj: ?string,
     *     city: ?string,
     *     hours: ?string,
     *     delivery_text: ?string,
     *     pickup_enabled: bool,
     *     instagram: ?string,
     *     facebook: ?string,
     *     legal_notice: ?string,
     *     legal_name: ?string
     * }
     */
    public function toArray(): array
    {
        $company = is_array(config('app.company')) ? config('app.company') : [];

        return [
            'name' => $this->filled($company['name'] ?? null) ?? (string) config('app.name', 'Vendix'),
            'phone' => $this->filled($company['phone'] ?? null),
            'address' => $this->filled($company['address'] ?? null),
            'cnpj' => $this->filled($company['cnpj'] ?? null),
            'city' => $this->filled($company['city'] ?? null),
            'hours' => $this->filled($company['hours'] ?? null),
            'delivery_text' => $this->filled($company['delivery_text'] ?? null),
            'pickup_enabled' => (bool) ($company['pickup_enabled'] ?? true),
            'instagram' => $this->filled($company['instagram'] ?? null),
            'facebook' => $this->filled($company['facebook'] ?? null),
            'legal_notice' => $this->filled($company['legal_notice'] ?? null),
            'legal_name' => $this->filled($company['legal_name'] ?? null),
        ];
    }

    public function name(): string
    {
        return $this->toArray()['name'];
    }

    public function phoneLabel(): string
    {
        return $this->toArray()['phone'] ?? 'telefone da loja (ainda não informado)';
    }

    public function addressLabel(): string
    {
        return $this->toArray()['address'] ?? 'endereço ainda não informado';
    }

    public function summary(): string
    {
        $store = $this->toArray();
        $parts = [$store['name']];
        if ($store['phone'] !== null) {
            $parts[] = 'telefone '.$store['phone'];
        }
        if ($store['address'] !== null) {
            $parts[] = ($store['pickup_enabled'] ? 'retirada em ' : '').$store['address'];
        }
        if ($store['hours'] !== null) {
            $parts[] = 'horário '.$store['hours'];
        }
        if ($store['delivery_text'] !== null) {
            $parts[] = $store['delivery_text'];
        }

        return implode('. ', $parts).'.';
    }

    private function filled(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
