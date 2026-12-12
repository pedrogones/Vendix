<?php

namespace App\Filament\Central\Pages;

use App\Models\CentralAdmin;
use App\Services\Ai\GeminiCredentials;
use App\Services\Products\GeminiLookupUnavailable;
use App\Services\Products\GeminiProductLookup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;

class Integrations extends Page
{
    protected static ?string $slug = 'integracoes';

    protected static ?string $title = 'Integrações';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected string $view = 'filament.central.pages.integrations';

    public array $data = [];

    #[Locked]
    public ?array $testResult = null;

    public static function canAccess(): bool
    {
        return Filament::auth()->user() instanceof CentralAdmin && ! tenancy()->initialized;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('api_key')
                ->label('Nova chave de API do Gemini')
                ->password()
                ->autocomplete('off')
                ->helperText('Cole somente o valor da chave.')
                ->required()
                ->maxLength(255)
                ->rule('regex:/\A[A-Za-z0-9_-]+\z/')
                ->validationMessages(['regex' => 'Informe a chave da API do Gemini, sem espaços.']),
        ]);
    }

    public function save(GeminiCredentials $credentials): void
    {
        abort_unless(static::canAccess(), 403);

        try {
            abort_unless($credentials->storageReady(), 503);
            $credentials->save($this->form->getState()['api_key']);
        } finally {
            $this->data['api_key'] = null;
        }

        $this->testResult = null;
        Notification::make()->success()->title('Chave Gemini atualizada')->send();
    }

    public function testKey(GeminiProductLookup $lookup): void
    {
        abort_unless(static::canAccess(), 403);

        try {
            $lookup->verifySearch();
            $this->testResult = ['success' => true, 'message' => 'A busca de produtos pelo Google respondeu com a chave configurada.'];
        } catch (GeminiLookupUnavailable $exception) {
            $this->testResult = ['success' => false, 'message' => $exception->getMessage()];
        } finally {
            $this->data['api_key'] = null;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('useEnvironment')
                ->label('Usar configuração do servidor')
                ->color('gray')
                ->visible(fn (GeminiCredentials $credentials): bool => $credentials->hasCentralKey())
                ->requiresConfirmation()
                ->modalHeading('Voltar à configuração do servidor?')
                ->modalDescription('A chave salva na Central será removida. A integração passará a usar as chaves disponíveis no .env do servidor.')
                ->action(function (GeminiCredentials $credentials): void {
                    abort_unless(static::canAccess(), 403);
                    abort_unless($credentials->storageReady(), 503);

                    $credentials->useEnvironment();
                    $this->testResult = null;
                    $this->data['api_key'] = null;

                    Notification::make()->success()->title('Configuração do servidor restaurada')->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        $credentials = app(GeminiCredentials::class);
        [$keyStatus, $keyStatusColor] = match (true) {
            $credentials->hasCentralKey() => ['Chave compartilhada pela Central', 'success'],
            $credentials->key() !== '' => ['Chave compartilhada pelo servidor', 'info'],
            default => ['Chave compartilhada ainda não configurada', 'warning'],
        };

        return [
            'storageReady' => $credentials->storageReady(),
            'keyStatus' => $keyStatus,
            'keyStatusColor' => $keyStatusColor,
        ];
    }
}
