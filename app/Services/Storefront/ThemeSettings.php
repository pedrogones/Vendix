<?php

namespace App\Services\Storefront;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ThemeSettings
{
    public const DEFAULTS = [
        'primary' => '#2F5D50',
        'accent' => '#D4A017',
        'background' => '#F3F1EC',
        'banner_background' => null,
        'typeface' => 'modern',
        'density' => 'standard',
        'headline' => null,
        'description' => 'Pedidos pelo chat · retirada ou entrega. Confira as ofertas e peça sem cadastro.',
        'offers_first' => true,
    ];

    public const TYPEFACES = [
        'editorial' => 'Editorial · Fraunces',
        'modern' => 'Moderna · Geist',
        'classic' => 'Clássica · Georgia',
    ];

    public const DENSITIES = [
        'standard' => 'Padrão',
        'compact' => 'Compacta',
    ];

    public static function validated(array $settings, bool $adjustContrast = false): array
    {
        $hex = ['required', 'string', 'regex:/\A#[0-9a-fA-F]{6}\z/'];
        $theme = Validator::make(['theme' => array_replace(self::DEFAULTS, $settings)], [
            'theme' => 'required|array:'.implode(',', array_keys(self::DEFAULTS)),
            'theme.primary' => $hex,
            'theme.accent' => $hex,
            'theme.background' => $hex,
            'theme.banner_background' => ['nullable', 'string', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'theme.typeface' => ['required', Rule::in(array_keys(self::TYPEFACES))],
            'theme.density' => ['required', Rule::in(array_keys(self::DENSITIES))],
            'theme.headline' => 'nullable|string|max:80',
            'theme.description' => 'nullable|string|max:180',
            'theme.offers_first' => 'required|boolean',
        ])->validate()['theme'];

        foreach (['primary', 'accent', 'background'] as $key) {
            $theme[$key] = strtoupper($theme[$key]);
        }
        $theme['banner_background'] = filled($theme['banner_background']) ? strtoupper($theme['banner_background']) : null;

        if ($adjustContrast) {
            $theme['background'] = self::adjustColor($theme['background'], 255, '#3D4538');
            $theme['accent'] = self::adjustColor($theme['accent'], 255, '#1A1F16');
            $theme['primary'] = self::adjustColor($theme['primary'], 0, '#FFFFFF', $theme['background']);
        }

        if (self::contrast($theme['primary'], '#FFFFFF') < 4.5 || self::contrast($theme['primary'], $theme['background']) < 4.5) {
            throw ValidationException::withMessages(['theme.primary' => 'Escolha uma cor principal mais escura para manter o contraste com o fundo e com o texto branco.']);
        }

        if (self::contrast($theme['accent'], '#1A1F16') < 4.5) {
            throw ValidationException::withMessages(['theme.accent' => 'Escolha uma cor de destaque mais clara para que o texto escuro seja legível.']);
        }

        if (self::contrast($theme['background'], '#3D4538') < 4.5) {
            throw ValidationException::withMessages(['theme.background' => 'Escolha um fundo mais claro para manter o texto legível.']);
        }

        $theme['headline'] = filled($theme['headline']) ? trim($theme['headline']) : null;
        $theme['description'] = filled($theme['description']) ? trim($theme['description']) : null;
        $theme['offers_first'] = (bool) $theme['offers_first'];

        return $theme;
    }

    public static function bannerTextColor(string $background): string
    {
        return self::contrast($background, '#FFFFFF') >= 4.5 ? '#FFFFFF' : '#000000';
    }

    private static function adjustColor(string $color, int $target, string ...$referenceColors): string
    {
        $originalChannels = array_map(hexdec(...), str_split(substr($color, 1), 2));
        for ($step = 1; $step <= 20; $step++) {
            $minimum = min(array_map(fn (string $reference): float => self::contrast($color, $reference), $referenceColors));
            if ($minimum >= 4.5) {
                break;
            }

            $channels = array_map(fn (int $channel): int => (int) round($channel + ($target - $channel) * $step / 20), $originalChannels);
            $color = sprintf('#%02X%02X%02X', ...$channels);
        }

        return $color;
    }

    private static function contrast(string $first, string $second): float
    {
        $a = self::luminance($first);
        $b = self::luminance($second);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        [$red, $green, $blue] = array_map(static function (string $value): float {
            $channel = hexdec($value) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}
