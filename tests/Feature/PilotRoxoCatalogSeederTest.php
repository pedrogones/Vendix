<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\PilotRoxoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PilotRoxoCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_populates_wholesale_imported_catalog_without_duplicates(): void
    {
        foreach (['create-products', 'edit-products', 'create-stock-movements'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        User::factory()->create();

        $this->seed(PilotRoxoCatalogSeeder::class);
        $this->seed(PilotRoxoCatalogSeeder::class);

        $this->assertSame(10, Category::query()->count());
        $this->assertSame(38, Product::query()->count());
        $this->assertGreaterThanOrEqual(8, Product::query()->onPromotion()->count());
        $this->assertTrue(Product::query()->where('barcode', '7898400100037')->where('stock', 0)->exists());
        $this->assertTrue(Product::query()->where('barcode', '7898400100038')->where('stock', 8)->exists());
        $this->assertTrue(Category::query()->where('slug', 'miudezas')->exists());
    }
}
