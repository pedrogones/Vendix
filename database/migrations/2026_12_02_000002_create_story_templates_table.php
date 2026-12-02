<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('story_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('image_path');
            $table->string('mime_type')->default('image/jpeg');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_templates');
    }
};
