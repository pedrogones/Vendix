<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StoryPost extends Model
{
    protected $fillable = [
        'user_id', 'product_id', 'product_name', 'headline', 'caption', 'image_path',
    ];

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }
}
