<?php

namespace App\Filament\Pages;

use App\Models\StorefrontBanner;
use App\Services\Storefront\StoreSettingsService;
use App\Support\BrMasks;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class StoreSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $title = 'Configurações da loja';

    protected static ?string $slug = 'configuracoes-da-loja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Loja';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.store-settings';

    #[Locked]
    public string $storeId;

    public ?array $data = [];

    public ?array $bannerData = [];

    protected function getForms(): array
    {
        return [
            'form',
            'bannerForm',
        ];
    }

    public static function canAccess(): bool
    {
        return tenancy()->initialized && (auth()->user()?->can(StoreSettingsService::PERMISSION) ?? false);
    }

    public function mount(StoreSettingsService $settings): void
    {
        abort_unless(static::canAccess(), 403);
        $this->storeId = tenant('id');
        $row = $settings->current();
        $this->form->fill($row->only([
            'trade_name', 'legal_name', 'cnpj', 'phone', 'address', 'city', 'hours',
            'pickup_enabled', 'delivery_text', 'instagram', 'facebook', 'legal_notice', 'hero_fallback',
        ]));
        $this->bannerForm->fill([]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identidade da vitrine')
                    ->columns(2)
                    ->components([
                        TextInput::make('trade_name')->label('Nome fantasia')->required()->maxLength(80),
                        TextInput::make('legal_name')->label('Razão social')->maxLength(120),
                        BrMasks::cnpj(TextInput::make('cnpj')->label('CNPJ')),
                        BrMasks::phone(TextInput::make('phone')->label('Telefone / WhatsApp')),
                        TextInput::make('address')->label('Endereço')->maxLength(180)->columnSpanFull(),
                        TextInput::make('city')->label('Cidade')->maxLength(80),
                        TextInput::make('hours')->label('Horário')->maxLength(120)->placeholder('Seg a sáb · 8h–20h'),
                        TextInput::make('delivery_text')->label('Texto de entrega')->maxLength(240)->columnSpanFull(),
                        Toggle::make('pickup_enabled')->label('Retirada no local')->inline(false),
                        TextInput::make('hero_fallback')->label('Cor de fallback do hero')->placeholder('#6D28D9')->maxLength(7),
                        TextInput::make('instagram')->label('Instagram (URL)')->url()->maxLength(180),
                        TextInput::make('facebook')->label('Facebook (URL)')->url()->maxLength(180),
                        Textarea::make('legal_notice')->label('Aviso jurídico / política')->maxLength(500)->rows(3)->columnSpanFull(),
                        Placeholder::make('logo_atual')
                            ->label('Logo atual')
                            ->content(function (): HtmlString|string {
                                $url = app(StoreSettingsService::class)->current()->logoUrl();

                                return $url
                                    ? new HtmlString('<img src="'.e($url).'" alt="" class="store-logo-preview">')
                                    : 'Nenhum arquivo';
                            }),
                        FileUpload::make('logo')
                            ->label('Trocar logo')
                            ->image()
                            ->disk('public')
                            ->visibility('public')
                            ->storeFiles(false)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                        FileUpload::make('favicon')
                            ->label('Favicon')
                            ->image()
                            ->disk('public')
                            ->visibility('public')
                            ->storeFiles(false)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                    ]),
            ]);
    }

    public function bannerForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('bannerData')
            ->components([
                Section::make('Novo banner')
                    ->description('Até 5 artes. Use imagens horizontais e mantenha os elementos importantes perto do centro. Título e subtítulo são opcionais.')
                    ->columns(2)
                    ->components([
                        FileUpload::make('banner_image')
                            ->label('Imagem')
                            ->image()
                            ->required()
                            ->disk('public')
                            ->visibility('public')
                            ->storeFiles(false)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->columnSpanFull(),
                        ...$this->bannerFields(),
                    ]),
            ]);
    }

    private function bannerFields(): array
    {
        return [
            TextInput::make('title')->label('Título')->maxLength(80),
            Toggle::make('show_title')->label('Exibir título sobre a imagem')->inline(false)->default(false),
            TextInput::make('subtitle')->label('Subtítulo')->maxLength(180)->columnSpanFull(),
            TextInput::make('link')->label('Link')->maxLength(240)->placeholder('#catalogo'),
        ];
    }

    public function editBannerAction(): Action
    {
        return Action::make('editBanner')
            ->modalHeading('Editar banner')
            ->modalSubmitActionLabel('Salvar alterações')
            ->schema($this->bannerFields())
            ->fillForm(function (array $arguments): array {
                $this->authorizeEditor();
                $banner = StorefrontBanner::query()->findOrFail((int) ($arguments['bannerId'] ?? 0));

                return $banner->only(['title', 'subtitle', 'link']) + ['show_title' => $banner->show_title ?? true];
            })
            ->action(function (array $arguments, array $data): void {
                $this->authorizeEditor();
                app(StoreSettingsService::class)->updateBanner((int) ($arguments['bannerId'] ?? 0), $data);
                Notification::make()->success()->title('Banner atualizado')->send();
            });
    }

    public function save(StoreSettingsService $settings): void
    {
        $this->authorizeEditor();
        $state = $this->form->getState();
        $settings->save($state, $this->uploaded($state['logo'] ?? null), $this->uploaded($state['favicon'] ?? null));
        $this->data['logo'] = null;
        $this->data['favicon'] = null;
        Notification::make()->success()->title('Configurações salvas')->send();
    }

    public function addBanner(StoreSettingsService $settings): void
    {
        $this->authorizeEditor();
        $state = $this->bannerForm->getState();
        $image = $this->uploaded($state['banner_image'] ?? null);
        abort_unless($image instanceof TemporaryUploadedFile, 422);
        $settings->addBanner($image, $state);
        $this->bannerForm->fill([]);
        Notification::make()->success()->title('Banner publicado')->send();
    }

    public function removeBanner(int $id, StoreSettingsService $settings): void
    {
        $this->authorizeEditor();
        $settings->deleteBanner($id);
        Notification::make()->success()->title('Banner removido')->send();
    }

    protected function getViewData(): array
    {
        $this->authorizeEditor();

        return [
            'banners' => StorefrontBanner::query()->orderBy('sort')->orderBy('id')->get(),
        ];
    }

    private function uploaded(mixed $value): ?TemporaryUploadedFile
    {
        if ($value instanceof TemporaryUploadedFile) {
            return $value;
        }

        if (is_array($value)) {
            $first = reset($value);

            return $first instanceof TemporaryUploadedFile ? $first : null;
        }

        return null;
    }

    private function authorizeEditor(): void
    {
        abort_unless(static::canAccess() && $this->storeId === tenant('id'), 403);
    }
}
