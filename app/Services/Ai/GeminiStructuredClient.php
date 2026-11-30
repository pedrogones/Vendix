<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use JsonException;
use RuntimeException;
use UnexpectedValueException;

class GeminiStructuredClient
{
    public function generate(string $apiKey, string $model, string $instruction, array $input, array $schema, int $maxTokens): array
    {
        if ($apiKey === '' || ! preg_match('/\Agemini-[a-z0-9.-]+\z/', $model)) {
            throw new RuntimeException('Configuração Gemini inválida.');
        }

        $response = Http::acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->withOptions(['allow_redirects' => false])
            ->connectTimeout(4)
            ->timeout(18)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $instruction]]],
                'contents' => [['parts' => [['text' => json_encode($input, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]]]],
                'generationConfig' => [
                    'maxOutputTokens' => $maxTokens,
                    'responseFormat' => ['text' => ['mimeType' => 'APPLICATION_JSON', 'schema' => $schema]],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('O Gemini retornou uma falha HTTP.');
        }

        $parts = $response->json('candidates.0.content.parts');
        $text = collect(is_array($parts) ? $parts : [])
            ->reject(fn ($part) => ! is_array($part) || ($part['thought'] ?? false))
            ->pluck('text')
            ->filter(fn ($text) => is_string($text))
            ->implode('');

        try {
            $answer = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new UnexpectedValueException('O Gemini retornou JSON inválido.');
        }

        if (! is_array($answer) || array_is_list($answer)) {
            throw new UnexpectedValueException('O Gemini retornou uma estrutura inválida.');
        }

        return $answer;
    }
}
