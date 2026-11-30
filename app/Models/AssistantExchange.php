<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssistantExchange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'assistant', 'question', 'reply'];

    protected function casts(): array
    {
        return ['question' => 'encrypted', 'reply' => 'encrypted:array'];
    }
}
