<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StoryTemplate extends Model
{
    protected $fillable = ['image_path', 'mime_type'];

    public static function current(): ?self
    {
        $template = static::query()->latest('id')->first();
        if ($template === null || ! Storage::disk('public')->exists($template->image_path)) {
            return null;
        }

        return $template;
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    public function contents(): ?string
    {
        $contents = Storage::disk('public')->get($this->image_path);

        return is_string($contents) ? $contents : null;
    }
}
