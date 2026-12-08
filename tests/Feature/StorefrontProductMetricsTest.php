<?php

namespace Tests\Feature;

use App\Filament\Pages\SalesDashboard;
use App\Filament\Resources\Clients\Pages\ManageClients;
use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StorefrontProductMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_ranks_storefront_activity_and_paid_units_after_returns_and_exchanges(): void
    {
        $original = $this->product('Original');
        $replacement = $this->product('Substituto');
        $inactive = $this->product('Inativo', active: false);

        $this->postJson(route('storefront.products.views', $original))->assertNoContent();
        $this->postJson(route('storefront.products.views', $original))->assertNoContent();
        $this->postJson(route('storefront.products.views', $inactive))->assertNotFound();
        $this->postJson(route('storefront.cart.add'), ['product_id' => $original->id, 'quantity' => 99])
            ->assertUnprocessable();
        $this->postJson(route('storefront.cart.add'), ['product_id' => $original->id, 'quantity' => 2])
            ->assertOk();

        $sale = $this->sale(['origin' => 'chatbot']);
        $itemId = DB::table('sale_items')->insertGetId([
            'sale_id' => $sale->id, 'product_id' => $original->id,
            'quantity' => 3, 'unit_price' => 20, 'total_price' => 60,
        ]);
        $return = $sale->returns()->create(['destination' => 'stock', 'reason' => 'Troca']);
        $return->items()->create(['sale_item_id' => $itemId, 'product_id' => $original->id, 'quantity' => 2]);
        $exchange = $sale->exchanges()->create([
            'sale_return_id' => $return->id, 'reason' => 'Troca',
            'credit_cents' => 4000, 'debit_cents' => 4000, 'settlement_cents' => 0,
        ]);
        $exchange->items()->create([
            'product_id' => $replacement->id, 'quantity' => 2, 'unit_price' => 20, 'total_price' => 40,
        ]);
        foreach ([
            ['origin' => 'chatbot', 'payment_status' => Sale::PAYMENT_UNPAID],
            ['origin' => 'chatbot', 'status' => 'canceled'],
            ['origin' => 'pdv'],
            ['origin' => 'chatbot', 'confirmed_at' => now()->subDays(30)],
        ] as $attributes) {
            DB::table('sale_items')->insert([
                'sale_id' => $this->sale($attributes)->id, 'product_id' => $original->id,
                'quantity' => 10, 'unit_price' => 20, 'total_price' => 200,
            ]);
        }
        DB::table('storefront_product_metrics')->insert([
            'product_id' => $replacement->id, 'day' => now()->subDays(30)->toDateString(), 'detail_views' => 50,
        ]);

        $this->signInWith(['view-reports']);
        $dashboard = Livewire::test(SalesDashboard::class)->assertSee('Mais comprados pelo chat')->get('dashboard');

        $this->assertSame([
            'views' => [['name' => 'Original', 'total' => 2]],
            'cart' => [['name' => 'Original', 'total' => 1]],
            'purchases' => [['name' => 'Substituto', 'total' => 2], ['name' => 'Original', 'total' => 1]],
        ], $dashboard['storefront']);
    }

    public function test_client_table_shows_paid_purchases_and_net_amount_by_client(): void
    {
        $client = Client::create(['cpf' => '12345678900']);
        $otherClient = Client::create(['cpf' => '12345678901']);
        $lastPurchase = now()->subDay()->startOfSecond();

        $sale = $this->sale(['client_id' => $client->id, 'confirmed_at' => $lastPurchase]);
        $sale->payments()->create(['type' => 'payment', 'method' => 'pix', 'amount' => 60]);
        $sale->payments()->create(['type' => 'refund', 'method' => 'pix', 'amount' => 10]);
        $this->sale(['client_id' => $client->id, 'payment_status' => Sale::PAYMENT_UNPAID]);
        $this->sale(['client_id' => $client->id, 'status' => 'canceled']);
        $this->sale(['client_id' => $otherClient->id])
            ->payments()->create(['type' => 'payment', 'method' => 'pix', 'amount' => 30]);

        $this->signInWith(['view-clients', 'view-any-clients']);
        $table = Livewire::test(ManageClients::class)->sortTable('purchase_net', 'desc')
            ->assertSee('Compras pagas')->assertSee('Total líquido')->assertSee('Última compra');
        $rows = $table->instance()->getTableRecords()->getCollection();

        $this->assertEquals([$client->id, $otherClient->id], $rows->modelKeys());
        $this->assertSame(1, (int) $rows[0]->purchases_count);
        $this->assertSame(50.0, (float) $rows[0]->purchase_net);
        $this->assertSame($lastPurchase->toDateTimeString(), $rows[0]->last_purchase_at);
        $this->assertSame(30.0, (float) $rows[1]->purchase_net);
    }

    private function product(string $name, bool $active = true): Product
    {
        $id = DB::table('products')->insertGetId([
            'name' => $name, 'slug' => strtolower($name), 'price' => 20, 'stock' => 10, 'is_active' => $active,
        ]);

        return Product::findOrFail($id);
    }

    private function sale(array $attributes): Sale
    {
        $id = DB::table('sales')->insertGetId($attributes + [
            'status' => 'confirmed', 'payment_status' => Sale::PAYMENT_PAID,
            'confirmed_at' => now(), 'total' => 60,
        ]);

        return Sale::findOrFail($id);
    }

    private function signInWith(array $permissions): void
    {
        $operator = User::factory()->create();
        foreach ($permissions as $permission) {
            $operator->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($operator);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }
}
