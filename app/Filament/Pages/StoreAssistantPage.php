<?php

namespace App\Filament\Pages;

use App\Services\AssistantHistory;
use App\Services\StoreAssistant\StoreAssistant;
use App\Services\StoreAssistant\StoreQuestionClassifier;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;
use UnitEnum;

class StoreAssistantPage extends Page
{
    use WithPagination;

    protected static ?string $title = 'Assistente do lojista';

    protected static ?string $slug = 'assistente-lojista';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Loja';

    protected string $view = 'filament.pages.store-assistant';

    #[Locked]
    public string $storeId;

    #[Locked]
    public int $viewerId;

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

    public function sendQuestion(StoreAssistant $assistant, AssistantHistory $history): void
    {
        $this->authorizeSession();
        $this->question = trim($this->question);
        $this->validate(['question' => 'required|string|max:500'], [], ['question' => 'pergunta']);

        $latest = $history->latestReply(AssistantHistory::STORE);
        $awaitingPeriod = $latest && StoreAssistant::visibleHistoryReply($latest)['awaitingPeriod'];
        $reply = $assistant->ask($this->question, $awaitingPeriod);
        $history->append(AssistantHistory::STORE, $this->question, $reply);
        $this->resetPage(AssistantHistory::PAGE);
        $this->question = '';
    }

    public function useShortcut(string $shortcut, StoreAssistant $assistant, AssistantHistory $history): void
    {
        $this->authorizeSession();
        $reply = $assistant->shortcut($shortcut);
        $history->append(AssistantHistory::STORE, StoreAssistant::SHORTCUTS[$shortcut], $reply);
        $this->resetPage(AssistantHistory::PAGE);
        $this->resetValidation('question');
    }

    protected function getViewData(): array
    {
        $this->authorizeSession();
        $history = app(AssistantHistory::class);
        $page = $history->page(AssistantHistory::STORE, 8);

        return [
            'hasClassifier' => app(StoreQuestionClassifier::class)->configured(),
            'shortcuts' => StoreAssistant::SHORTCUTS,
            'history' => $page,
            'messages' => $history->messages($page->getCollection(), StoreAssistant::visibleHistoryReply(...)),
        ];
    }

    private function authorizeSession(): void
    {
        abort_unless(
            static::canAccess() && $this->storeId === tenant('id') && $this->viewerId === (int) auth()->id(),
            403,
        );
    }
}
