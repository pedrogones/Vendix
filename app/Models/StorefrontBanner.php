<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StorefrontBanner extends Model
{
    protected $fillable = ['title', 'subtitle', 'link', 'image_path', 'sort', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    public function href(): string
    {
        $link = trim((string) $this->link);

        return $link === '' ? '#catalogo' : $link;
    }
}
