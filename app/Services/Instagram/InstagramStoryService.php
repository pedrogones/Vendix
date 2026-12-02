<?php

namespace App\Services\Instagram;

use App\Models\Product;
use App\Services\Ai\AgentContext;
use App\Services\Ai\GeminiAgent;
use App\Services\Ai\GeminiStoryImage;
use App\Services\Ai\OpenAiStoryImage;
use App\Services\Storefront\StorefrontThemeService;
use App\Services\Storefront\StoreSettingsService;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InstagramStoryService
{
    public const PERMISSION = 'create-instagram-stories';

    public function __construct(
        private GeminiAgent $gemini,
        private GeminiStoryImage $images,
        private OpenAiStoryImage $openAiImages,
        private InstagramStoryRenderer $renderer,
        private StoreSettingsService $settings,
        private StorefrontThemeService $themes,
    ) {}

    public static function canAccess(): bool
    {
        return tenancy()->initialized && (auth()->user()?->can(self::PERMISSION) ?? false);
    }

    public function make(Product $product, ?string $template = null, ?string $templateMime = null, ?string $displayName = null, ?string $comment = null): array
    {
        $store = $this->settings->current()->trade_name;
        $name = trim((string) $displayName) !== '' ? trim((string) $displayName) : $product->name;
        $comment = trim((string) $comment);
        $price = (float) $product->final_price;
        $compare = $product->is_on_sale && (float) $product->price > $price
            ? 'De '.$this->money((float) $product->price)
            : null;
        $copy = $this->copy($store, $name, $price, $compare !== null, $comment);
        $photo = $this->photo($product);
        $png = null;
        $error = null;
        $card = [
            'store' => $store,
            'headline' => $comment !== '' ? $comment : $copy['headline'],
            'product' => $name,
            'price' => $this->money($price),
            'compare' => $compare,
        ];
        if (is_string($template) && $template !== '') {
            $images = $this->imageClient();
            if ($images->configured()) {
                try {
                    $png = $images->compose($this->imageInstruction($store, $name, $this->money($price), $compare, $comment, $photo !== null), $template, $templateMime ?: 'image/png', $photo, 'image/jpeg');
                } catch (Throwable $exception) {
                    $error = $exception->getMessage();
                }
            } else {
                $error = $this->usesOpenAi()
                    ? 'A chave da OpenAI não está configurada para gerar imagem.'
                    : 'A chave do Gemini não está configurada para gerar imagem.';
            }
        }
        if ($png === null && ! (is_string($template) && $template !== '')) {
            $theme = $this->themes->published();
            $png = $this->renderer->render([
                'store' => $store,
                'headline' => $comment !== '' ? $comment : $copy['headline'],
                'product' => $name,
                'price' => $this->money($price),
                'compare' => $compare,
                'primary' => (string) ($theme['primary'] ?? '#121212'),
                'accent' => (string) ($theme['accent'] ?? '#F4C430'),
            ], $photo);
        }

        return [
            'headline' => $copy['headline'],
            'caption' => $copy['caption'],
            'png' => is_string($png) ? base64_encode($png) : '',
            'filename' => 'story-'.$product->getKey().'.png',
            'error' => $error,
        ];
    }

    private function imageInstruction(string $store, string $name, string $price, ?string $compare, string $comment, bool $hasPhoto): string
    {
        $lines = [
            'Crie um story vertical 9:16 para Instagram.',
            'A primeira imagem é o modelo de layout. Preserve a composição, as cores e o estilo.',
            $hasPhoto
                ? 'A segunda imagem é a foto real do produto. Use esse produto, sem trocar por outro.'
                : 'Não há foto do produto. Não invente embalagem de marca.',
            "Escreva somente estes textos: loja {$store}; nome {$name}; preço {$price}.",
        ];
        if ($compare) {
            $lines[] = "Preço anterior: {$compare}. Não invente outro desconto.";
        }
        if ($comment !== '') {
            $lines[] = "Frase extra, exatamente: {$comment}.";
        }

        return implode(' ', $lines);
    }

    public function copy(string $store, string $product, float $price, bool $onSale, string $comment = ''): array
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
                'comment' => $comment,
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

    private function usesOpenAi(): bool
    {
        return config('services.story_image.provider') === 'openai';
    }

    private function imageClient(): GeminiStoryImage|OpenAiStoryImage
    {
        return $this->usesOpenAi() ? $this->openAiImages : $this->images;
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
