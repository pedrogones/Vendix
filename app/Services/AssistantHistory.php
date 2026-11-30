<?php

namespace App\Services;

use App\Models\AssistantExchange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class AssistantHistory
{
    public const STORE = 'store';

    public const STOREFRONT = 'storefront';

    public const PAGE = 'assistantHistory';

    public function append(string $assistant, string $question, array $reply): void
    {
        if (($reply['status'] ?? null) === 'private_input') {
            $question = 'Pergunta com dados privados omitida.';
        }

        $this->exchanges($assistant)->create(['question' => $question, 'reply' => $reply]);
    }

    public function page(string $assistant, int $perPage): Paginator
    {
        return $this->exchanges($assistant)->simplePaginate($perPage, pageName: self::PAGE);
    }

    public function latestReply(string $assistant): ?array
    {
        return $this->exchanges($assistant)->first()?->reply;
    }

    public function storefrontContext(): array
    {
        $messages = $this->messages($this->exchanges(self::STOREFRONT)->limit(3)->get());

        return array_map(fn (array $message): array => Arr::only($message, ['role', 'text']), $messages);
    }

    public function messages(Collection $exchanges, ?callable $visibleReply = null): array
    {
        return $exchanges->reverse()->flatMap(function (AssistantExchange $exchange) use ($visibleReply): array {
            $reply = $visibleReply ? $visibleReply($exchange->reply) : $exchange->reply;

            return [
                ['key' => "$exchange->id-question", 'role' => 'user', 'text' => $exchange->question],
                ['key' => "$exchange->id-reply", 'role' => 'assistant'] + Arr::only($reply, ['text', 'url', 'label']),
            ];
        })->all();
    }

    /** @return Builder<AssistantExchange> */
    private function exchanges(string $assistant): Builder
    {
        abort_unless(tenancy()->initialized && auth()->check(), 403);

        return AssistantExchange::query()->withAttributes([
            'user_id' => auth()->id(),
            'assistant' => $assistant,
        ])->latest('id');
    }
}
