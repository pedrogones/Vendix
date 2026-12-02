<?php

namespace App\Services\Instagram;

use RuntimeException;

class InstagramStoryRenderer
{
    public function renderOnTemplate(string $template, array $card): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('O servidor não tem a extensão GD, necessária para montar o story.');
        }

        $source = @imagecreatefromstring($template);
        if ($source === false) {
            throw new RuntimeException('O modelo enviado não é uma imagem válida.');
        }

        $width = 1080;
        $height = 1920;
        $image = imagecreatetruecolor($width, $height);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        imagedestroy($source);

        $shade = imagecolorallocatealpha($image, 0, 0, 0, 50);
        $ink = imagecolorallocate($image, 255, 255, 255);
        $accent = imagecolorallocate($image, 244, 196, 48);
        imagefilledrectangle($image, 0, 1420, $width, $height, $shade);
        $font = $this->font();
        $this->text($image, $font, 42, 64, 1540, $ink, $this->wrap($card['product'], 24));
        $this->text($image, $font, 64, 64, 1680, $accent, $card['price']);
        if ($card['compare'] !== null) {
            $this->text($image, $font, 28, 64, 1760, $ink, $card['compare']);
        }
        if (filled($card['headline'] ?? null)) {
            $this->text($image, $font, 28, 64, 1840, $ink, $this->wrap((string) $card['headline'], 36));
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        if (! is_string($png) || $png === '') {
            throw new RuntimeException('Não foi possível gerar a imagem do story.');
        }

        return $png;
    }

    public function render(array $card, ?string $photo): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('O servidor não tem a extensão GD, necessária para montar o story.');
        }

        $width = 1080;
        $height = 1920;
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, true);
        [$background, $accent, $ink] = $this->palette($image, $card['primary'], $card['accent']);
        imagefilledrectangle($image, 0, 0, $width, $height, $background);
        imagefilledrectangle($image, 72, 96, $width - 72, 112, $accent);

        $font = $this->font();
        $this->text($image, $font, 28, 72, 200, $accent, $this->short($card['store'], 32));
        $this->text($image, $font, 64, 72, 320, $ink, $this->wrap($card['headline'], 16));

        $this->photo($image, $photo, 140, 520, 800, 800);

        $this->text($image, $font, 36, 72, 1420, $ink, $this->wrap($card['product'], 28));
        $this->text($image, $font, 72, 72, 1580, $accent, $card['price']);
        if ($card['compare'] !== null) {
            $this->text($image, $font, 28, 72, 1660, $ink, $card['compare']);
        }
        $this->text($image, $font, 24, 72, 1800, $ink, 'Peça pelo chat da loja');

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        if (! is_string($png) || $png === '') {
            throw new RuntimeException('Não foi possível gerar a imagem do story.');
        }

        return $png;
    }

    private function palette($image, string $primary, string $accent): array
    {
        return [
            $this->color($image, $primary, [18, 18, 18]),
            $this->color($image, $accent, [244, 196, 48]),
            $this->color($image, '#F7F4EA', [247, 244, 234]),
        ];
    }

    private function color($image, string $hex, array $fallback): int
    {
        if (! preg_match('/\A#([0-9a-fA-F]{6})\z/', $hex, $match)) {
            return imagecolorallocate($image, ...$fallback);
        }

        return imagecolorallocate(
            $image,
            hexdec(substr($match[1], 0, 2)),
            hexdec(substr($match[1], 2, 2)),
            hexdec(substr($match[1], 4, 2)),
        );
    }

    private function photo($canvas, ?string $photo, int $x, int $y, int $width, int $height): void
    {
        $source = is_string($photo) ? @imagecreatefromstring($photo) : false;
        if ($source === false) {
            return;
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = max($width / $sourceWidth, $height / $sourceHeight);
        $cropWidth = (int) round($width / $scale);
        $cropHeight = (int) round($height / $scale);
        imagecopyresampled(
            $canvas,
            $source,
            $x,
            $y,
            (int) (($sourceWidth - $cropWidth) / 2),
            (int) (($sourceHeight - $cropHeight) / 2),
            $width,
            $height,
            $cropWidth,
            $cropHeight,
        );
        imagedestroy($source);
    }

    private function text($image, ?string $font, int $size, int $x, int $y, int $color, string $text): void
    {
        if ($font === null) {
            imagestring($image, 5, $x, $y - 16, $text, $color);

            return;
        }

        foreach (preg_split("/\n/", $text) ?: [] as $index => $line) {
            imagettftext($image, $size, 0, $x, $y + ($index * (int) ($size * 1.25)), $color, $font, $line);
        }
    }

    private function font(): ?string
    {
        foreach ([
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
        ] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function short(string $text, int $limit): string
    {
        $text = trim($text);

        return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit - 1).'…' : $text;
    }

    private function wrap(string $text, int $limit): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        $lines = explode("\n", wordwrap($text, $limit, "\n", true));

        return implode("\n", array_slice($lines, 0, 3));
    }
}
