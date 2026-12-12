<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiStoryImage
{
    public function __construct(private GeminiCredentials $credentials) {}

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

        try {
            return $this->request($parts, [
                'responseModalities' => ['TEXT', 'IMAGE'],
                'imageConfig' => ['aspectRatio' => '9:16'],
            ]);
        } catch (RuntimeException) {
            return $this->request($parts, [
                'responseModalities' => ['IMAGE'],
            ]);
        }
    }

    private function request(array $parts, array $generationConfig): string
    {
        $response = Http::acceptJson()
            ->withHeaders(['x-goog-api-key' => $this->apiKey()])
            ->withOptions(['allow_redirects' => false])
            ->connectTimeout(8)
            ->timeout(90)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.$this->model().':generateContent', [
                'contents' => [['parts' => $parts]],
                'generationConfig' => $generationConfig,
            ]);

        if (! $response->successful()) {
            $detail = $response->json('error.message');
            throw new RuntimeException(is_string($detail) && $detail !== ''
                ? $detail
                : 'O Gemini recusou a imagem (HTTP '.$response->status().').');
        }

        $returned = $response->json('candidates.0.content.parts');
        $note = '';
        foreach (is_array($returned) ? $returned : [] as $part) {
            if (! is_array($part)) {
                continue;
            }
            $data = $part['inlineData']['data'] ?? $part['inline_data']['data'] ?? null;
            if (is_string($data) && $data !== '') {
                $binary = base64_decode($data, true);
                if (is_string($binary) && $binary !== '') {
                    return $binary;
                }
            }
            if (is_string($part['text'] ?? null)) {
                $note .= $part['text'];
            }
        }

        throw new RuntimeException(trim($note) !== '' ? trim($note) : 'O Gemini respondeu sem imagem.');
    }

    private function apiKey(): string
    {
        return $this->credentials->key('services.store_assistant.api_key');
    }

    private function model(): string
    {
        return (string) config('services.story_image.model', 'gemini-2.5-flash-image');
    }
}
