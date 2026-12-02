<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiStoryImage
{
    public function configured(): bool
    {
        return $this->apiKey() !== '' && preg_match('/\Agemini-[a-z0-9.-]+\z/', $this->model()) === 1;
    }

    public function compose(string $instruction, string $template, string $templateMime, ?string $productPhoto, ?string $productMime): string
    {
        $parts = [['text' => $instruction]];
        $parts[] = ['inline_data' => ['mime_type' => $templateMime, 'data' => base64_encode($template)]];
        if (is_string($productPhoto) && $productPhoto !== '') {
            $parts[] = ['inline_data' => ['mime_type' => $productMime ?: 'image/jpeg', 'data' => base64_encode($productPhoto)]];
        }

        $response = Http::acceptJson()
            ->withHeaders(['x-goog-api-key' => $this->apiKey()])
            ->withOptions(['allow_redirects' => false])
            ->connectTimeout(4)
            ->timeout(45)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.$this->model().':generateContent', [
                'contents' => [['parts' => $parts]],
                'generationConfig' => ['responseModalities' => ['IMAGE']],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('O Gemini recusou a imagem (HTTP '.$response->status().').');
        }

        $parts = $response->json('candidates.0.content.parts');
        foreach (is_array($parts) ? $parts : [] as $part) {
            $data = $part['inlineData']['data'] ?? $part['inline_data']['data'] ?? null;
            if (is_string($data) && $data !== '') {
                $binary = base64_decode($data, true);
                if (is_string($binary) && $binary !== '') {
                    return $binary;
                }
            }
        }

        throw new RuntimeException('O Gemini respondeu sem imagem.');
    }

    private function apiKey(): string
    {
        $specific = config('services.store_assistant.api_key');

        return trim((string) ($specific ?: config('services.gemini.api_key')));
    }

    private function model(): string
    {
        return (string) config('services.story_image.model', 'gemini-2.5-flash-image');
    }
}
