<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorefrontThemeVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['settings', 'published_by', 'restored_from_id'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }
}
