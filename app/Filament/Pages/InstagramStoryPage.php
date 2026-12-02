<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\StoryPost;
use App\Models\StoryTemplate;
use App\Services\Instagram\InstagramStoryService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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

    public ?array $templateData = [];

    public string $headline = '';

    public string $caption = '';

    public string $png = '';

    public string $filename = 'story.png';

    public string $notice = '';

    public static function canAccess(): bool
    {
        return InstagramStoryService::canAccess();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->storeId = tenant('id');
        $this->form->fill(['product_id' => null]);
        $this->templateForm->fill();
    }

    protected function getForms(): array
    {
        return ['form', 'templateForm'];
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
                            ->placeholder('Selecione')
                            ->options(fn (): array => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('display_name')
                            ->label('Nome no story')
                            ->helperText('Opcional. Em branco, usa o nome do produto.')
                            ->maxLength(80),
                        Textarea::make('comment')
                            ->label('Frase')
                            ->helperText('Opcional. Ex.: Não perca nossa oferta.')
                            ->maxLength(80)
                            ->rows(2),
                    ]),
            ]);
    }

    public function templateForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('templateData')
            ->components([
                FileUpload::make('template')
                    ->label(StoryTemplate::current() ? 'Trocar modelo' : 'Enviar modelo')
                    ->helperText('Obrigatório enquanto não houver um modelo salvo.')
                    ->image()
                    ->required(fn (): bool => StoryTemplate::current() === null)
                    ->storeFiles(false)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
            ]);
    }

    public function saveTemplate(): void
    {
        abort_unless(static::canAccess() && $this->storeId === tenant('id'), 403);
        $upload = $this->templateForm->getState()['template'] ?? null;
        [$binary] = $this->storedTemplate($upload);
        if ($binary === null) {
            Notification::make()->danger()->title('Envie a imagem do modelo.')->send();

            return;
        }
        $this->templateForm->fill();
        Notification::make()->success()->title('Modelo guardado.')->send();
    }

    public function generate(InstagramStoryService $stories): void
    {
        abort_unless(static::canAccess() && $this->storeId === tenant('id'), 403);
        $state = $this->form->getState();
        $product = Product::query()->with('image')->where('is_active', true)->find($state['product_id'] ?? null);
        if ($product === null) {
            $this->notice = 'Escolha um produto ativo.';
            Notification::make()->danger()->title($this->notice)->send();

            return;
        }

        $saved = StoryTemplate::current();
        $template = $saved?->contents();
        $templateMime = $saved?->mime_type;
        if ($template === null) {
            $this->notice = 'Envie um modelo de story.';
            Notification::make()->danger()->title($this->notice)->send();

            return;
        }
        $this->notice = 'Gerando o story…';
        $story = $stories->make(
            $product,
            $template,
            $templateMime,
            $state['display_name'] ?? null,
            $state['comment'] ?? null,
        );
        $this->headline = $story['headline'];
        $this->caption = $story['caption'];
        $this->png = $story['png'];
        $this->filename = $story['filename'];
        if ($this->png !== '') {
            $this->remember($product, $story);
        }
        if ($this->png === '' || filled($story['error'] ?? null)) {
            $this->notice = $story['error'] ?: 'O Gemini não devolveu a imagem.';
            Notification::make()->warning()->title('O Gemini não gerou o story.')->body($this->notice)->send();

            return;
        }
        $this->notice = 'Story pronto.';
        Notification::make()->success()->title('Story pronto para baixar.')->send();
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function templateBinary(mixed $upload): array
    {
        $file = is_array($upload) ? reset($upload) : $upload;
        if ($file instanceof TemporaryUploadedFile) {
            $contents = $file->get();

            return [is_string($contents) ? $contents : null, $file->getMimeType()];
        }
        if (is_string($file)) {
            foreach ([$file, storage_path('app/'.$file), storage_path('app/livewire-tmp/'.basename($file))] as $path) {
                if (is_file($path)) {
                    $contents = file_get_contents($path);

                    return [is_string($contents) ? $contents : null, mime_content_type($path) ?: 'image/jpeg'];
                }
            }
        }

        return [null, null];
    }

    public function downloadSaved(int $storyId): StreamedResponse
    {
        abort_unless(static::canAccess() && $this->storeId === tenant('id'), 403);
        $story = StoryPost::query()->findOrFail($storyId);
        abort_unless(Storage::disk('public')->exists($story->image_path), 404);

        return Storage::disk('public')->download($story->image_path, 'story-'.$story->id.'.png');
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

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function storedTemplate(mixed $upload): array
    {
        [$binary, $mime] = $this->templateBinary($upload);
        if (is_string($binary) && $binary !== '') {
            $extension = str_contains((string) $mime, 'png') ? 'png' : (str_contains((string) $mime, 'webp') ? 'webp' : 'jpg');
            $path = 'stories/modelo.'.$extension;
            Storage::disk('public')->put($path, $binary);
            $current = StoryTemplate::query()->latest('id')->first() ?? new StoryTemplate;
            if ($current->exists && $current->image_path !== $path) {
                Storage::disk('public')->delete($current->image_path);
            }
            $current->fill(['image_path' => $path, 'mime_type' => $mime ?: 'image/jpeg'])->save();

            return [$binary, $current->mime_type];
        }

        $saved = StoryTemplate::current();

        return [$saved?->contents(), $saved?->mime_type];
    }

    private function remember(Product $product, array $story): void
    {
        $binary = base64_decode($story['png'], true);
        if (! is_string($binary) || $binary === '') {
            return;
        }
        $path = 'stories/'.now()->format('YmdHis').'-'.$product->getKey().'.png';
        Storage::disk('public')->put($path, $binary);
        StoryPost::query()->create([
            'user_id' => auth()->id(),
            'product_id' => $product->getKey(),
            'product_name' => $product->name,
            'headline' => $story['headline'],
            'caption' => $story['caption'],
            'image_path' => $path,
        ]);
    }

    protected function getViewData(): array
    {
        return [
            'history' => StoryPost::query()->latest()->limit(24)->get(),
        ];
    }
}
