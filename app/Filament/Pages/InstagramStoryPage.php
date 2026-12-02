<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\Instagram\InstagramStoryService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class InstagramStoryPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $title = 'Story de promoção';

    protected static ?string $slug = 'story-de-promocao';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'Loja';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.instagram-story';

    #[Locked]
    public string $storeId;

    public ?array $data = [];

    public string $headline = '';

    public string $caption = '';

    public string $png = '';

    public string $filename = 'story.png';

    public static function canAccess(): bool
    {
        return InstagramStoryService::canAccess();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->storeId = tenant('id');
        $this->form->fill(['product_id' => null]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Produto')
                    ->description('O story usa a foto, o nome e o preço cadastrados. Nada é publicado no Instagram nem na vitrine.')
                    ->components([
                        Select::make('product_id')
                            ->label('Produto')
                            ->options(fn (): array => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                    ]),
            ]);
    }

    public function generate(InstagramStoryService $stories): void
    {
        abort_unless(static::canAccess() && $this->storeId === tenant('id'), 403);
        $productId = $this->form->getState()['product_id'] ?? null;
        $product = Product::query()->with('image')->where('is_active', true)->find($productId);
        if ($product === null) {
            Notification::make()->danger()->title('Escolha um produto ativo.')->send();

            return;
        }

        $story = $stories->make($product);
        $this->headline = $story['headline'];
        $this->caption = $story['caption'];
        $this->png = $story['png'];
        $this->filename = $story['filename'];
        Notification::make()->success()->title('Story pronto para baixar.')->send();
    }

    public function download(): StreamedResponse
    {
        abort_unless(static::canAccess() && $this->storeId === tenant('id') && $this->png !== '', 403);
        $binary = base64_decode($this->png, true);
        abort_unless(is_string($binary), 404);

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, $this->filename, ['Content-Type' => 'image/png']);
    }
}
