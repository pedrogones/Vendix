<?php

namespace Tests\Unit;

use App\Services\Instagram\InstagramStoryRenderer;
use PHPUnit\Framework\TestCase;

class InstagramStoryRendererTest extends TestCase
{
    public function test_story_is_a_vertical_png(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD ausente.');
        }

        $png = (new InstagramStoryRenderer)->render([
            'store' => 'Cesar Bebidas',
            'headline' => 'Oferta de hoje',
            'product' => 'Refrigerante 2L',
            'price' => 'R$ 8,90',
            'compare' => 'De R$ 11,00',
            'primary' => '#111111',
            'accent' => '#F4C430',
        ], null);

        $info = getimagesizefromstring($png);
        $this->assertSame(1080, $info[0]);
        $this->assertSame(1920, $info[1]);
        $this->assertSame('image/png', $info['mime']);
    }
}
