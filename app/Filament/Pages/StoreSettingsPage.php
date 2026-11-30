<?php

namespace App\Filament\Pages;

use App\Models\StorefrontBanner;
use App\Services\Storefront\StoreSettingsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use UnitEnum;

class StoreSettingsPage extends Page
{
    use WithFileUploads;

    protected static ?string $title = 'Configurações da loja';

    protected static ?string $slug = 'configuracoes-da-loja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Loja';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.store-settings';

    #[Locked]
    public string $storeId;

    public string $trade_name = '';

    public ?string $legal_name = null;

    public ?string $cnpj = null;

    public ?string $phone = null;

    public ?string $address = null;

    public ?string $city = null;

    public ?string $hours = null;

    public bool $pickup_enabled = true;

    public ?string $delivery_text = null;

    public ?string $instagram = null;

    public ?string $facebook = null;

    public ?string $legal_notice = null;

    public ?string $hero_fallback = null;

    public $logo = null;

    public $favicon = null;

    public $banner_image = null;

    public ?string $banner_title = null;

    public ?string $banner_subtitle = null;

    public ?string $banner_link = null;

    public static function canAccess(): bool
    {
        return tenancy()->initialized && (auth()->user()?->can(StoreSettingsService::PERMISSION) ?? false);
    }

    public function mount(StoreSettingsService $settings): void
    {
        abort_unless(static::canAccess(), 403);
        $this->storeId = tenant('id');
        $row = $settings->current();
        $this->fill($row->only([
            'trade_name', 'legal_name', 'cnpj', 'phone', 'address', 'city', 'hours',
            'pickup_enabled', 'delivery_text', 'instagram', 'facebook', 'legal_notice', 'hero_fallback',
        ]));
    }

    public function save(StoreSettingsService $settings): void
    {
        $this->authorizeEditor();
        $settings->save($this->only([
            'trade_name', 'legal_name', 'cnpj', 'phone', 'address', 'city', 'hours',
            'pickup_enabled', 'delivery_text', 'instagram', 'facebook', 'legal_notice', 'hero_fallback',
        ]), $this->logo instanceof TemporaryUploadedFile ? $this->logo : null, $this->favicon instanceof TemporaryUploadedFile ? $this->favicon : null);
        $this->logo = null;
        $this->favicon = null;
        Notification::make()->success()->title('Configurações salvas')->send();
    }

    public function addBanner(StoreSettingsService $settings): void
    {
        $this->authorizeEditor();
        $this->validate(['banner_image' => 'required']);
        abort_unless($this->banner_image instanceof TemporaryUploadedFile, 422);
        $settings->addBanner($this->banner_image, [
            'title' => $this->banner_title,
            'subtitle' => $this->banner_subtitle,
            'link' => $this->banner_link,
        ]);
        $this->reset('banner_image', 'banner_title', 'banner_subtitle', 'banner_link');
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
        $row = app(StoreSettingsService::class)->current();

        return [
            'setting' => $row,
            'banners' => StorefrontBanner::query()->orderBy('sort')->orderBy('id')->get(),
        ];
    }

    private function authorizeEditor(): void
    {
        abort_unless(static::canAccess() && $this->storeId === tenant('id'), 403);
    }
}
