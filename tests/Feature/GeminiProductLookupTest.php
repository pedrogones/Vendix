<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Models\Product;
use App\Models\User;
use App\Services\Products\GeminiProductLookup;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class GeminiProductLookupTest extends TestCase
{
    use RefreshDatabase;

    private const BARCODE = '7894900011517';

    private const GEMINI_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.bluesoft.url' => 'https://cosmos.example/api',
            'services.bluesoft.token' => 'cosmos-test',
            'services.gemini.api_key' => 'gemini-test',
            'services.product_lookup_gemini.api_key' => null,
            'services.product_lookup_gemini.model' => 'gemini-3.5-flash-lite',
        ]);
        Http::preventStrayRequests();
    }

    public function test_scanner_shows_a_sourced_gemini_reference_when_cosmos_fails(): void
    {
        $operator = User::factory()->create();
        foreach (['view-any-products', 'view-products', 'create-products'] as $permission) {
            $operator->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($operator);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Http::fake([
            'https://cosmos.example/api/gtins/'.self::BARCODE.'.json' => Http::failedConnection(),
            self::GEMINI_URL => Http::sequence()
                ->push($this->reply('GTIN '.self::BARCODE.' — Refrigerante Coca-Cola Original 2 L'))
                ->push([], 429),
        ]);

        $scanner = Livewire::test(ManageProducts::class)
            ->mountAction('scan')
            ->dispatch('barcodeScanned', code: self::BARCODE)
            ->assertSet('geminiLookup.barcode', self::BARCODE);

        $modal = $scanner->getMountedActionModalHtml();
        $this->assertStringContainsString('Refrigerante Coca-Cola Original 2 L', $modal);
        $this->assertStringContainsString('href="https://catalogo.example/produto"', $modal);
        $this->assertStringContainsString('Sugestões de pesquisa do Google', $modal);

        $scanner
            ->call('registerScannedProduct')
            ->assertSet('geminiLookup', null)
            ->assertActionMounted('create')
            ->assertSet('mountedActions.0.data.barcode', self::BARCODE)
            ->assertSet('mountedActions.0.data.name', null)
            ->assertSet('mountedActions.0.data.external_data', null)
            ->call('unmountAction')
            ->mountAction('scan')
            ->dispatch('barcodeScanned', code: self::BARCODE)
            ->assertSet('geminiLookup', null)
            ->assertDispatched('qr:result', found: false, message: 'Consulta pelo Gemini indisponível. Tente novamente ou cadastre manualmente.');

        $this->assertFalse(Product::where('barcode', self::BARCODE)->exists());
        Http::assertSentCount(4);
        Http::assertSent(fn (Request $request) => $request->url() === self::GEMINI_URL
            && $request->hasHeader('x-goog-api-key', 'gemini-test')
            && $request['contents'][0]['parts'][0]['text'] === 'GTIN pesquisado: '.self::BARCODE
            && str_contains($request->body(), '"googleSearch":{}'));
    }

    public function test_gemini_rejects_an_uncited_gtin_and_a_different_product_code(): void
    {
        $requestedProduct = 'GTIN '.self::BARCODE.' — Refrigerante Coca-Cola Original 2 L';
        $otherProduct = 'GTIN 7894900011708 — Refrigerante Coca-Cola Original 3 L';

        Http::fake([self::GEMINI_URL => Http::sequence()
            ->push($this->reply($requestedProduct, $otherProduct))
            ->push($this->reply($otherProduct))]);

        $lookup = app(GeminiProductLookup::class);
        $this->assertNull($lookup->lookup(self::BARCODE));
        $this->assertNull($lookup->lookup(self::BARCODE));
        Http::assertSentCount(2);
    }

    public function test_invalid_gtin_and_missing_key_skip_gemini(): void
    {
        Http::fake();

        $lookup = app(GeminiProductLookup::class);
        $this->assertNull($lookup->lookup('7894900011518'));
        config(['services.gemini.api_key' => null]);
        $this->assertNull($lookup->lookup(self::BARCODE));
        Http::assertNothingSent();
    }

    private function reply(string $text, ?string $supportedText = null): array
    {
        return ['candidates' => [[
            'finishReason' => 'STOP',
            'content' => ['parts' => [['text' => $text]]],
            'groundingMetadata' => [
                'groundingChunks' => [['web' => ['uri' => 'https://catalogo.example/produto', 'title' => 'Catálogo']]],
                'groundingSupports' => [['segment' => ['text' => $supportedText ?? $text], 'groundingChunkIndices' => [0]]],
                'searchEntryPoint' => ['renderedContent' => '<a href="https://www.google.com/">Pesquisar no Google</a>'],
            ],
        ]]];
    }
}
