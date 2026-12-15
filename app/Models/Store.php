<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant;

class Store extends Tenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $keyType = 'string';

    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const SUSPENDED = 'suspended';

    public const FAILED = 'failed';

    public function getIncrementing(): bool
    {
        return false;
    }

    public static function getCustomColumns(): array
    {
        return [
            'id', 'slug', 'name', 'status', 'tenancy_db_name', 'owner_name',
            'owner_email', 'store_owner_id', 'cnpj', 'phone', 'address', 'adopted',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(StoreOwner::class, 'store_owner_id');
    }

    public function company(): array
    {
        return $this->only(['name', 'cnpj', 'phone', 'address']);
    }

    public function host(): string
    {
        return $this->domains->sole()->domain;
    }

    public function publicUrl(string $path = ''): string
    {
        $url = parse_url(config('app.url'));
        $scheme = $url['scheme'] ?? 'https';
        $port = isset($url['port']) ? ':'.$url['port'] : '';

        return "$scheme://".$this->host().$port.$path;
    }
}
