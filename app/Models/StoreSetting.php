<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StoreSetting extends Model
{
    protected $fillable = [
        'id', 'trade_name', 'legal_name', 'cnpj', 'phone', 'address', 'city', 'hours',
        'pickup_enabled', 'delivery_text', 'logo_path', 'favicon_path', 'instagram',
        'facebook', 'legal_notice', 'hero_fallback',
    ];

    protected $casts = [
        'pickup_enabled' => 'boolean',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toCompany(): array
    {
        return [
            'name' => $this->trade_name,
            'cnpj' => $this->cnpj,
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
            'hours' => $this->hours,
            'pickup_enabled' => $this->pickup_enabled,
            'delivery_text' => $this->delivery_text,
            'legal_name' => $this->legal_name,
            'instagram' => $this->instagram,
            'facebook' => $this->facebook,
            'legal_notice' => $this->legal_notice,
            'logo_path' => $this->logo_path,
            'favicon_path' => $this->favicon_path,
            'hero_fallback' => $this->hero_fallback,
        ];
    }

    public function logoUrl(): ?string
    {
        return filled($this->logo_path) ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function faviconUrl(): ?string
    {
        return filled($this->favicon_path) ? Storage::disk('public')->url($this->favicon_path) : null;
    }
}
