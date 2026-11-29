<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorefrontTheme extends Model
{
    public const RECORD_ID = 1;

    public $incrementing = false;

    protected $fillable = ['draft', 'revision', 'published_version_id'];

    protected function casts(): array
    {
        return ['draft' => 'array', 'revision' => 'integer'];
    }

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(StorefrontThemeVersion::class, 'published_version_id');
    }
}
