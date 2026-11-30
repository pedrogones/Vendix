<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformPlan extends Model
{
    protected $fillable = ['name', 'tagline', 'includes', 'price_label', 'sort', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    public function getConnectionName(): ?string
    {
        if (config('tenancy.enabled') && ! tenancy()->initialized) {
            return config('tenancy.database.central_connection');
        }

        return parent::getConnectionName();
    }

    /**
     * @return list<string>
     */
    public function includeLines(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\n/', (string) $this->includes) ?: [])));
    }
}
