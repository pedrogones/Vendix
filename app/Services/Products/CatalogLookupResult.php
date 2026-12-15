<?php

namespace App\Services\Products;

final readonly class CatalogLookupResult
{
    public const NOT_FOUND = 'Sem correspondência para este GTIN.';

    public const UNAVAILABLE = 'Consulta indisponível no momento.';

    public function __construct(public string $status, public ?array $product = null) {}

    public static function fromHttpError(int $status): self
    {
        return new self(match ($status) {
            401, 403 => 'Acesso à API recusado.',
            404 => self::NOT_FOUND,
            429 => 'Limite de consultas atingido.',
            default => self::UNAVAILABLE,
        });
    }
}
