<?php

namespace App\Services\Instagram;

use App\Models\Product;
use App\Services\Ai\AgentContext;
use App\Services\Ai\GeminiAgent;
use App\Services\Storefront\StorefrontThemeService;
use App\Services\Storefront\StoreSettingsService;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InstagramStoryService
{
    public const PERMISSION = 'create-instagram-stories';

    public function __construct(
        private GeminiAgent $gemini,
        private InstagramStoryRenderer $renderer,
        private StoreSettingsService $settings,
        private StorefrontThemeService $themes,
    ) {}

    public static function canAccess(): bool
    {
        return tenancy()->initialized && (auth()->user()?->can(self::PERMISSION) ?? false);
    }

    public function make(Product $product): array
    {
        $store = $this->settings->current()->trade_name;
        $price = (float) $product->final_price;
        $compare = $product->is_on_sale && (float) $product->price > $price
            ? 'De '.$this->money((float) $product->price)
            : null;
        $copy = $this->copy($store, $product->name, $price, $compare !== null);
        $theme = $this->themes->published();
        $png = $this->renderer->render([
            'store' => $store,
            'headline' => $copy['headline'],
            'product' => $product->name,
            'price' => $this->money($price),
            'compare' => $compare,
            'primary' => (string) ($theme['primary'] ?? '#121212'),
            'accent' => (string) ($theme['accent'] ?? '#F4C430'),
        ], $this->photo($product));

        return [
            'headline' => $copy['headline'],
            'caption' => $copy['caption'],
            'png' => base64_encode($png),
            'filename' => 'story-'.$product->getKey().'.png',
        ];
    }

    public function copy(string $store, string $product, float $price, bool $onSale): array
    {
        $money = $this->money($price);
        $fallback = [
            'headline' => $onSale ? 'Oferta de hoje' : 'Disponível agora',
            'caption' => "{$product} por {$money} na {$store}. Chama no chat e garante o seu.",
        ];

        if (! $this->gemini->configured(AgentContext::StoryPost)) {
            return $fallback;
        }

        try {
            $generated = $this->gemini->generate(AgentContext::StoryPost, <<<'TXT'
Escreva um story de Instagram para uma loja. Use somente o nome da loja, o produto e o preço recebidos. Não invente desconto, estoque, endereço ou prazo. headline tem no máximo 32 caracteres, em português, sem emoji. caption tem no máximo 280 caracteres, com uma frase de chamada e sem hashtags inventadas de marca.
TXT, [
                'store' => $store,
                'product' => $product,
                'price' => $money,
                'on_sale' => $onSale,
            ], [
                'type' => 'object',
                'properties' => [
                    'headline' => ['type' => 'string'],
                    'caption' => ['type' => 'string'],
                ],
                'required' => ['headline', 'caption'],
            ], 300);
        } catch (Throwable) {
            return $fallback;
        }

        $headline = trim((string) ($generated['headline'] ?? ''));
        $caption = trim((string) ($generated['caption'] ?? ''));

        return [
            'headline' => $headline !== '' ? mb_substr($headline, 0, 32) : $fallback['headline'],
            'caption' => $caption !== '' ? mb_substr($caption, 0, 280) : $fallback['caption'],
        ];
    }

    private function money(float $value): string
    {
        return 'R$ '.number_format($value, 2, ',', '.');
    }

    private function photo(Product $product): ?string
    {
        $archive = $product->image;
        if ($archive === null) {
            return null;
        }

        $disk = Storage::disk($archive->disk);
        if (! $disk->exists($archive->path)) {
            return null;
        }

        $contents = $disk->get($archive->path);

        return is_string($contents) ? $contents : null;
    }
}
