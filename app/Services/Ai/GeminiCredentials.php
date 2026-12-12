<?php

namespace App\Services\Ai;

use App\Models\CentralIntegration;
use Illuminate\Contracts\Encryption\DecryptException;
use SensitiveParameter;

class GeminiCredentials
{
    private ?bool $storageReady = null;

    private ?string $storedKey = null;

    public function key(?string $specificEnvironmentConfig = null): string
    {
        $centralKey = $this->centralKey();

        if ($centralKey !== '') {
            return $centralKey;
        }

        $specific = $specificEnvironmentConfig === null ? '' : trim((string) config($specificEnvironmentConfig));

        return $specific !== '' ? $specific : trim((string) config('services.gemini.api_key'));
    }

    public function hasCentralKey(): bool
    {
        return $this->centralKey() !== '';
    }

    public function storageReady(): bool
    {
        if (! config('tenancy.enabled')) {
            return false;
        }

        $integration = new CentralIntegration;

        return $this->storageReady ??= $integration->getConnection()->getSchemaBuilder()->hasTable($integration->getTable());
    }

    public function save(#[SensitiveParameter] string $key): void
    {
        CentralIntegration::query()->updateOrCreate(['provider' => 'gemini'], ['api_key' => $key]);
        $this->storedKey = $key;
    }

    public function useEnvironment(): void
    {
        CentralIntegration::query()->whereKey('gemini')->delete();
        $this->storedKey = '';
    }

    private function centralKey(): string
    {
        if (! $this->storageReady()) {
            return '';
        }

        try {
            return $this->storedKey ??= (string) CentralIntegration::query()->find('gemini')?->api_key;
        } catch (DecryptException) {
            logger()->warning('Não foi possível ler a chave Gemini salva na Central.');

            return $this->storedKey = '';
        }
    }
}
