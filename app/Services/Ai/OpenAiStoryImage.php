<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiStoryImage
{
    public function configured(): bool
    {
        return $this->apiKey() !== '' && $this->model() !== '';
    }

    public function compose(string $instruction, string $template, string $templateMime, ?string $productPhoto, ?string $productMime): string
    {
        $images = [[
            'image_url' => 'data:'.$templateMime.';base64,'.base64_encode($template),
        ]];
        if (is_string($productPhoto) && $productPhoto !== '') {
            $images[] = [
                'image_url' => 'data:'.($productMime ?: 'image/jpeg').';base64,'.base64_encode($productPhoto),
            ];
        }

        $response = Http::acceptJson()
            ->withToken($this->apiKey())
            ->withOptions(['allow_redirects' => false])
            ->connectTimeout(8)
            ->timeout(120)
            ->post('https://api.openai.com/v1/images/edits', [
                'model' => $this->model(),
                'prompt' => $instruction,
                'images' => $images,
                'size' => '1024x1536',
                'quality' => 'medium',
                'output_format' => 'png',
                'n' => 1,
            ]);

        if (! $response->successful()) {
            $detail = $response->json('error.message');
            throw new RuntimeException(is_string($detail) && $detail !== ''
                ? $detail
                : 'A OpenAI recusou a imagem (HTTP '.$response->status().').');
        }

        $data = $response->json('data.0.b64_json');
        $binary = is_string($data) ? base64_decode($data, true) : false;
        if (is_string($binary) && $binary !== '') {
            return $binary;
        }

        throw new RuntimeException('A OpenAI respondeu sem imagem.');
    }

    private function apiKey(): string
    {
        return trim((string) config('services.story_image.openai_key'));
    }

    private function model(): string
    {
        return trim((string) config('services.story_image.openai_model', 'gpt-image-2.5-sunburst'));
    }
}
