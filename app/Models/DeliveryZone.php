<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DeliveryZone extends Model
{
    protected $fillable = ['name', 'distance_km', 'is_active'];

    protected $casts = ['distance_km' => 'decimal:2', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (self $zone): void {
            $zone->name = Str::squish($zone->name);
            $zone->normalized_name = self::normalizeName($zone->name);
        });
    }

    public static function normalizeName(string $name): string
    {
        return Str::lower(Str::ascii(Str::squish($name)));
    }
}
