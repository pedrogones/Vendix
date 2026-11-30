<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Storefront\StoreSettingsService;
use Database\Seeders\PilotAzulCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PilotAzulCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_populates_beverage_depot_and_store_profile(): void
    {
        foreach (['create-products', 'edit-products', 'create-stock-movements'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        User::factory()->create();

        $this->seed(PilotAzulCatalogSeeder::class);
        $this->seed(PilotAzulCatalogSeeder::class);

        $this->assertSame(8, Category::query()->count());
        $this->assertSame(32, Product::query()->count());
        $this->assertGreaterThanOrEqual(8, Product::query()->onPromotion()->count());
        $this->assertTrue(Category::query()->where('slug', 'cervejas')->exists());
        $this->assertTrue(Product::query()->where('barcode', '7898500100032')->where('stock', 0)->exists());
        $this->assertSame('Adega Azul', app(StoreSettingsService::class)->current()->trade_name);
        $this->assertSame('11987654321', app(StoreSettingsService::class)->current()->phone);
        $this->assertNotEmpty(app(StoreSettingsService::class)->current()->logo_path);
    }
}
