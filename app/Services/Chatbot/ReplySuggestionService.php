<?php

namespace App\Services\Chatbot;

use App\Services\Ai\GeminiCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReplySuggestionService
{
    public function __construct(private GeminiCredentials $credentials) {}

    public function enhance(string $intent, string $message, array $context = [], ?string $sessionId = null): string
    {
        if (! $this->enabled()) {
            return $message;
        }

        $apiKey = $this->credentials->key();

        if ($apiKey === '' || $this->isInCooldown()) {
            return $message;
        }

        $prompt = $this->buildPrompt($intent, $message, $context);

        foreach ($this->modelCandidates() as $model) {
            $endpoint = sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
                rawurlencode($model),
            );

            $this->logInfo('chatbot.ai_suggestion.request', [
                'session_id' => $sessionId,
                'intent' => $intent,
                'model' => $model,
                'message_preview' => $this->truncate($message, 400),
            ]);

            try {
                $response = Http::timeout(12)
                    ->acceptJson()
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->withOptions(['allow_redirects' => false])
                    ->post($endpoint, [
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [[
                                    'text' => $prompt,
                                ]],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.35,
                            'maxOutputTokens' => 220,
                        ],
                    ]);

                $body = $response->json();
                $text = data_get($body, 'candidates.0.content.parts.0.text');

                $this->logInfo('chatbot.ai_suggestion.response', [
                    'session_id' => $sessionId,
                    'intent' => $intent,
                    'model' => $model,
                    'status' => $response->status(),
                ]);

                if ($response->status() === 429) {
                    $this->setCooldown();

                    return $message;
                }

                if ($response->status() === 404) {
                    continue;
                }

                if (! $response->ok() || ! is_string($text) || trim($text) === '') {
                    return $message;
                }

                $improved = trim($text);

                // Keep output short and safe for chat UI.
                if (mb_strlen($improved) > 1200) {
                    $improved = mb_substr($improved, 0, 1200);
                }

                return $improved;
            } catch (\Throwable $exception) {
                $this->logInfo('chatbot.ai_suggestion.exception', [
                    'session_id' => $sessionId,
                    'intent' => $intent,
                    'model' => $model,
                    'exception' => $exception::class,
                ]);

                return $message;
            }
        }

        return $message;
    }

    /**
     * @param array<string,mixed> $context
     */
    private function buildPrompt(string $intent, string $message, array $context): string
    {
        return sprintf(
            "Reescreva a resposta do atendente virtual em portugues brasileiro, com tom humano e objetivo.\n" .
            "Mantenha TODAS as informacoes de negocio intactas (precos, totais, prazo, estoque, regras).\n" .
            "Nao invente dados. Nao mude o significado.\n" .
            "Intent: %s\n" .
            "Contexto resumido: %s\n" .
            "Resposta original: %s\n" .
            "Retorne apenas o texto final, sem JSON.",
            $intent,
            json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $message,
        );
    }

    /**
     * @return array<int,string>
     */
    private function modelCandidates(): array
    {
        $primary = (string) config('services.gemini.model', 'gemini-2.0-flash');
        $fallback = config('services.gemini.fallback_models', []);

        if (is_string($fallback)) {
            $fallback = explode(',', $fallback);
        }

        return collect([$primary])
            ->merge(is_array($fallback) ? $fallback : [])
            ->map(fn (mixed $model): string => trim((string) $model))
            ->filter(fn (string $model): bool => $model !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function enabled(): bool
    {
        return (bool) config('chatbot.ai_suggestions.enabled', false);
    }

    private function cooldownKey(): string
    {
        return 'chatbot:ai_suggestions:cooldown';
    }

    private function isInCooldown(): bool
    {
        return Cache::has($this->cooldownKey());
    }

    private function setCooldown(): void
    {
        $seconds = max(30, (int) config('chatbot.ai_suggestions.cooldown_seconds', 1200));
        Cache::put($this->cooldownKey(), true, now()->addSeconds($seconds));
    }

    private function logInfo(string $event, array $context): void
    {
        Log::channel((string) config('chatbot.log_channel', 'stack'))->info($event, $context);
    }

    private function truncate(string $text, int $max): string
    {
        return mb_strlen($text) > $max
            ? mb_substr($text, 0, $max) . '...[truncated]'
            : $text;
    }
}
