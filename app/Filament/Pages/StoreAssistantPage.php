<?php

namespace App\Filament\Pages;

use App\Services\StoreAssistant\StoreAssistant;
use App\Services\StoreAssistant\StoreQuestionClassifier;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;
use UnitEnum;

class StoreAssistantPage extends Page
{
    protected static ?string $title = 'Assistente do lojista';

    protected static ?string $slug = 'assistente-lojista';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Loja';

    protected string $view = 'filament.pages.store-assistant';

    #[Locked]
    public string $storeId;

    #[Locked]
    public int $viewerId;

    #[Locked]
    public bool $awaitingPeriod = false;

    #[Locked]
    public array $messages = [];

    public string $question = '';

    public static function canAccess(): bool
    {
        return StoreAssistant::canAccess();
    }

    public function getHeading(): ?string
    {
        return null;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->storeId = tenant('id');
        $this->viewerId = (int) auth()->id();
    }

    public function sendQuestion(StoreAssistant $assistant): void
    {
        $this->authorizeSession();
        $this->question = trim($this->question);
        $this->validate(['question' => 'required|string|max:500'], [], ['question' => 'pergunta']);

        $reply = $assistant->ask($this->question, $this->awaitingPeriod);
        $this->appendExchange($this->question, $reply);
        $this->question = '';
    }

    public function useShortcut(string $shortcut, StoreAssistant $assistant): void
    {
        $this->authorizeSession();
        $reply = $assistant->shortcut($shortcut);
        $this->appendExchange(StoreAssistant::SHORTCUTS[$shortcut], $reply);
        $this->resetValidation('question');
    }

    protected function getViewData(): array
    {
        $this->authorizeSession();

        return [
            'hasClassifier' => app(StoreQuestionClassifier::class)->configured(),
            'shortcuts' => StoreAssistant::SHORTCUTS,
        ];
    }

    private function appendExchange(string $question, array $reply): void
    {
        $this->messages = array_slice([
            ...$this->messages,
            ['role' => 'user', 'text' => $question, 'url' => null, 'label' => null],
            ['role' => 'assistant', 'text' => $reply['text'], 'url' => $reply['url'], 'label' => $reply['label']],
        ], -16);
        $this->awaitingPeriod = $reply['awaitingPeriod'];
    }

    private function authorizeSession(): void
    {
        abort_unless(
            static::canAccess() && $this->storeId === tenant('id') && $this->viewerId === (int) auth()->id(),
            403,
        );
    }
}
