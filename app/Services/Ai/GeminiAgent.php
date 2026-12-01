<?php

namespace App\Services\Ai;

class GeminiAgent
{
    public function __construct(private GeminiStructuredClient $client) {}

    public function configured(AgentContext $context): bool
    {
        return $this->apiKey($context) !== '' && preg_match('/\Agemini-[a-z0-9.-]+\z/', $this->model($context)) === 1;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public function generate(AgentContext $context, string $instruction, array $input, array $schema, int $maxTokens): array
    {
        return $this->client->generate($this->apiKey($context), $this->model($context), $instruction, $input, $schema, $maxTokens);
    }

    public function apiKey(AgentContext $context): string
    {
        $specific = match ($context) {
            AgentContext::StorefrontShopper => config('services.storefront_agent.api_key'),
            AgentContext::StoreOperator => config('services.store_assistant.api_key'),
            AgentContext::StorefrontTheme => config('services.storefront_theme.api_key'),
            AgentContext::StoryPost => config('services.store_assistant.api_key'),
        };

        return trim((string) ($specific ?: config('services.gemini.api_key')));
    }

    public function model(AgentContext $context): string
    {
        return match ($context) {
            AgentContext::StorefrontShopper => (string) config('services.storefront_agent.model', 'gemini-3.5-flash-lite'),
            AgentContext::StoreOperator => (string) config('services.store_assistant.model', 'gemini-3.5-flash-lite'),
            AgentContext::StorefrontTheme => (string) config('services.storefront_theme.model', 'gemini-3.5-flash-lite'),
            AgentContext::StoryPost => (string) config('services.store_assistant.model', 'gemini-3.5-flash-lite'),
        };
    }
}
