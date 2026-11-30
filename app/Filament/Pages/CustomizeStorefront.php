<?php

namespace App\Filament\Pages;

use App\Models\StorefrontTheme;
use App\Models\StorefrontThemeVersion;
use App\Services\AssistantHistory;
use App\Services\Storefront\GeminiThemeAssistant;
use App\Services\Storefront\StorefrontThemeService;
use App\Services\Storefront\StoreSettingsService;
use App\Services\Storefront\ThemeSettings;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;
use UnitEnum;

class CustomizeStorefront extends Page
{
    use WithPagination;

    protected static ?string $title = 'Personalizar vitrine';

    protected static ?string $slug = 'personalizar-vitrine';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'Loja';

    protected string $view = 'filament.pages.customize-storefront';

    protected Width|string|null $maxContentWidth = Width::Full;

    #[Locked]
    public string $storeId;

    #[Locked]
    public int $viewerId;

    #[Locked]
    public int $revision = 0;

    #[Locked]
    public ?int $publishedVersion = null;

    #[Locked]
    public string $previewUrl;

    #[Locked]
    public ?int $previewedVersion = null;

    public array $theme = [];

    public string $prompt = '';

    public static function canAccess(): bool
    {
        return tenancy()->initialized && (auth()->user()?->can(StorefrontThemeService::PERMISSION) ?? false);
    }

    public function getHeading(): ?string
    {
        return null;
    }

    public function mount(StorefrontThemeService $themes): void
    {
        abort_unless(static::canAccess(), 403);
        $this->storeId = tenant('id');
        $this->viewerId = (int) auth()->id();
        $this->loadState($themes->state(), $themes);
    }

    public function sendPrompt(GeminiThemeAssistant $assistant, StorefrontThemeService $themes, AssistantHistory $history): void
    {
        $this->authorizeEditor();
        $this->prompt = trim($this->prompt);
        $this->validate(['prompt' => 'required|string|max:600']);
        $current = ThemeSettings::validated($this->theme);

        $key = "storefront-assistant:{$this->storeId}";
        if (RateLimiter::tooManyAttempts($key, 8)) {
            $this->addError('prompt', 'O assistente atingiu o limite desta loja. Tente novamente em instantes.');

            return;
        }

        RateLimiter::hit($key, 60);
        $answer = $assistant->suggest($this->prompt, $current, $history->storefrontContext());
        if (filled($answer['store_name'] ?? null)) {
            app(StoreSettingsService::class)->renameTradeName((string) $answer['store_name']);
        }
        $history->append(AssistantHistory::STOREFRONT, $this->prompt, ['text' => $answer['message']]);
        $this->resetPage(AssistantHistory::PAGE);
        $this->theme = $answer['theme'];
        $this->prompt = '';
        $this->updatePreview($themes);
    }

    public function previewChanges(StorefrontThemeService $themes): void
    {
        $this->authorizeEditor();
        $this->updatePreview($themes);
    }

    public function previewVersion(int $versionId, StorefrontThemeService $themes): void
    {
        $this->authorizeEditor();
        $version = StorefrontThemeVersion::query()->findOrFail($versionId);
        $this->previewUrl = $themes->createPreview($version->settings, (int) auth()->id());
        $this->previewedVersion = $version->id;
    }

    public function saveDraft(StorefrontThemeService $themes): void
    {
        $this->authorizeEditor();
        $this->loadState($themes->saveDraft($this->theme, $this->revision), $themes);
        Notification::make()->success()->title('Rascunho salvo')->send();
    }

    public function publish(StorefrontThemeService $themes): void
    {
        $this->authorizeEditor();
        $this->loadState($themes->publish($this->theme, $this->revision, (int) auth()->id()), $themes);
        $this->resetPage('themeVersions');
        Notification::make()->success()->title('Vitrine publicada')->send();
    }

    public function restoreVersion(int $versionId, StorefrontThemeService $themes): void
    {
        $this->authorizeEditor();
        $this->loadState($themes->restore($versionId, $this->revision, (int) auth()->id()), $themes);
        $this->resetPage('themeVersions');
        Notification::make()->success()->title('Versão restaurada e publicada')->send();
    }

    public function reloadDraft(StorefrontThemeService $themes): void
    {
        $this->authorizeEditor();
        $this->loadState($themes->state(), $themes);
    }

    protected function getViewData(): array
    {
        $this->authorizeEditor();
        $history = app(AssistantHistory::class);
        $page = $history->page(AssistantHistory::STOREFRONT, 6);

        return [
            'hasAssistant' => app(GeminiThemeAssistant::class)->configured(),
            'typefaces' => ThemeSettings::TYPEFACES,
            'densities' => ThemeSettings::DENSITIES,
            'versions' => StorefrontThemeVersion::query()->latest('id')->simplePaginate(6, pageName: 'themeVersions'),
            'history' => $page,
            'messages' => $history->messages($page->getCollection()),
        ];
    }

    private function loadState(StorefrontTheme $state, StorefrontThemeService $themes): void
    {
        $this->revision = $state->revision;
        $this->publishedVersion = $state->published_version_id;
        $this->theme = $state->draft ?? $state->publishedVersion?->settings ?? ThemeSettings::DEFAULTS;
        $this->updatePreview($themes);
    }

    private function updatePreview(StorefrontThemeService $themes): void
    {
        $this->resetValidation();
        $this->theme = ThemeSettings::validated($this->theme);
        $this->previewUrl = $themes->createPreview($this->theme, (int) auth()->id());
        $this->previewedVersion = null;
    }

    private function authorizeEditor(): void
    {
        abort_unless(static::canAccess() && $this->storeId === tenant('id') && $this->viewerId === (int) auth()->id(), 403);
    }
}
