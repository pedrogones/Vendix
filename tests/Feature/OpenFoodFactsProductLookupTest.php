<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Models\Product;
use App\Models\User;
use App\Services\Products\OpenFoodFactsProductLookup;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class OpenFoodFactsProductLookupTest extends TestCase
{
    use RefreshDatabase;

    private const BARCODE = '7896290300011';

    private const API_URL = 'https://world.openfoodfacts.org/api/v3.6/product/'.self::BARCODE.'.json';

    public function test_scanner_opens_registration_with_the_open_food_facts_reference_when_cosmos_is_limited(): void
    {
        config([
            'services.bluesoft.url' => 'https://cosmos.example/api',
            'services.bluesoft.token' => 'cosmos-test',
            'services.gemini.api_key' => 'gemini-test',
        ]);
        $operator = User::factory()->create();
        foreach (['view-any-products', 'view-products', 'create-products'] as $permission) {
            $operator->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($operator);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Http::preventStrayRequests();
        Http::fake([
            'https://cosmos.example/api/gtins/'.self::BARCODE.'.json' => Http::response([], 429),
            self::API_URL.'?*' => Http::response([
                'status' => 'success',
                'product' => [
                    'code' => self::BARCODE,
                    'product_name_pt' => 'Arroz Prato Fino Branco 5 Kg',
                    'product_name' => 'Prato Fino White Rice 5 Kg',
                    'brands' => 'PRATO FINO',
                    'quantity' => '5kg',
                ],
            ]),
        ]);

        $scanner = Livewire::test(ManageProducts::class)
            ->mountAction('scan')
            ->dispatch('barcodeScanned', code: self::BARCODE)
            ->assertActionMounted('create')
            ->assertSet('openFoodFactsLookup.name', 'Arroz Prato Fino Branco 5 Kg')
            ->assertSet('mountedActions.0.data.barcode', self::BARCODE)
            ->assertSet('mountedActions.0.data.name', null)
            ->assertSet('mountedActions.0.data.external_data', null)
            ->assertSet('geminiLookup', null)
            ->assertDispatched('qr:result', found: true, message: 'Produto encontrado no Open Food Facts.');

        $modal = $scanner->getMountedActionModalHtml();
        $this->assertStringContainsString('Arroz Prato Fino Branco 5 Kg', $modal);
        $this->assertStringContainsString('Marca: PRATO FINO', $modal);
        $this->assertStringContainsString('Embalagem: 5kg', $modal);
        $this->assertStringContainsString('href="https://br.openfoodfacts.org/product/'.self::BARCODE.'"', $modal);
        $this->assertStringContainsString('ODbL', $modal);

        $scanner->call('unmountAction')->mountAction('create');
        $this->assertStringNotContainsString('Arroz Prato Fino Branco 5 Kg', $scanner->getMountedActionModalHtml());

        $this->assertFalse(Product::where('barcode', self::BARCODE)->exists());
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), self::API_URL.'?')
            && $request->hasHeader('User-Agent', 'Vendix/1.0 (https://github.com/pedrogones/Vendix)')
            && ! $request->hasHeader('X-Cosmos-Token')
            && ! $request->hasHeader('x-goog-api-key'));
    }

    public function test_lookup_skips_invalid_gtin_and_handles_a_connection_failure(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::API_URL.'?*' => Http::failedConnection()]);

        $lookup = app(OpenFoodFactsProductLookup::class);

        $this->assertNull($lookup->lookup('7896290300012'));
        Http::assertNothingSent();
        $this->assertNull($lookup->lookup(self::BARCODE));
    }
}
