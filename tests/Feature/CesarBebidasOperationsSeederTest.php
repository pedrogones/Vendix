<?php

namespace Tests\Feature;

use App\Models\CashMovement;
use App\Models\CashSession;
use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\StockMovement;
use App\Models\Store;
use App\Services\Products\Gtin;
use App\Services\Reports\SalesActivityService;
use App\Tenancy\StoreManager;
use Carbon\CarbonImmutable;
use Database\Seeders\CesarBebidasOperationsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Stancl\Tenancy\TenantDatabaseManagers\SQLiteDatabaseManager;
use Tests\TestCase;

class CesarBebidasOperationsSeederTest extends TestCase
{
    public function test_seeds_fifteen_days_of_balanced_activity_in_the_cesar_store_once(): void
    {
        config([
            'tenancy.enabled' => true,
            'tenancy.database.central_connection' => 'sqlite',
            'tenancy.database.template_tenant_connection' => 'sqlite',
            'tenancy.database.managers.sqlite' => SQLiteDatabaseManager::class,
            'app.business_timezone' => 'America/Sao_Paulo',
        ]);
        $this->artisan('migrate', ['--path' => 'database/central'])->assertSuccessful();
        $this->travelTo(CarbonImmutable::parse('2026-12-12 15:00:00', 'UTC'));

        $database = tempnam(database_path(), 'cesar-seed-');
        try {
            $store = Store::query()->create([
                'id' => (string) Str::uuid(),
                'slug' => 'cesarbebidas',
                'name' => 'César Bebidas e Conveniência',
                'status' => Store::ACTIVE,
                'tenancy_db_name' => basename($database),
            ]);
            Store::query()->create([
                'id' => (string) Str::uuid(),
                'slug' => 'outra-loja',
                'name' => 'Outra loja',
                'status' => Store::ACTIVE,
                'tenancy_db_name' => 'banco-fora-do-seed.sqlite',
            ]);
            $stores = app(StoreManager::class);
            $stores->inStore($store, function (): void {
                $this->artisan('migrate', ['--database' => 'tenant'])->assertSuccessful();
                Product::query()->create([
                    'name' => 'Heineken da loja',
                    'slug' => 'heineken-da-loja',
                    'barcode' => '78936683',
                    'price' => 7.99,
                ]);
            });

            DB::setDefaultConnection('sqlite');
            $this->artisan('db:seed', ['--class' => CesarBebidasOperationsSeeder::class])->assertSuccessful();
            $this->artisan('db:seed', ['--class' => CesarBebidasOperationsSeeder::class])->assertSuccessful();
            $this->assertFalse(tenancy()->initialized);
            $this->assertSame('sqlite', DB::getDefaultConnection());
            $this->assertSame(0, Schema::connection('sqlite')->hasTable('sales') ? DB::connection('sqlite')->table('sales')->count() : 0);
            $this->assertSame('2026-12-12 15:00:00', now()->toDateTimeString());

            $stores->inStore($store, function (): void {
                $this->assertSame(11, Product::query()->count());
                $this->assertSame(12, Client::query()->count());
                $this->assertSame('7.99', Product::query()->where('barcode', '78936683')->sole()->price);
                $this->assertSame(174, Sale::query()->count());
                $this->assertSame(172, Sale::query()->where('status', 'confirmed')->count());
                $this->assertSame(2, Sale::query()->where('payment_status', Sale::PAYMENT_REFUNDED)->count());
                $this->assertSame(1, SaleReturn::query()->count());
                $this->assertSame(3, SalePayment::query()->where('type', 'refund')->count());
                $this->assertSame(15, CashSession::query()->where('status', CashSession::STATUS_CLOSED)->where('difference', 0)->count());
                $this->assertTrue(CashMovement::query()->where('type', CashMovement::TYPE_IN)->exists());
                $this->assertTrue(CashMovement::query()->where('type', CashMovement::TYPE_OUT)->exists());
                $this->assertSame(['card', 'cash', 'pix'], SalePayment::query()->distinct()->orderBy('method')->pluck('method')->all());
                $this->assertSame(0, SalePayment::query()->whereNull('cash_session_id')->count());
                $this->assertSame(2, StockMovement::query()->where('reason', 'loss')->count());
                $this->assertGreaterThan(11, StockMovement::query()->where('reason', 'purchase')->count());

                $activity = app(SalesActivityService::class);
                $end = CarbonImmutable::parse('2026-12-11', 'America/Sao_Paulo');
                $trend = $activity->paymentTrend($end, 15);
                $this->assertSame('27/11', $trend['labels'][0]);
                $this->assertSame('11/12', $trend['labels'][14]);
                $this->assertCount(15, array_filter($trend['received']));

                foreach (Product::all() as $product) {
                    $movements = StockMovement::query()->where('product_id', $product->id);
                    $entries = (clone $movements)->where('type', 'in')->sum('quantity');
                    $exits = $movements->where('type', 'out')->sum('quantity');
                    $this->assertSame((int) $entries - (int) $exits, (int) $product->stock);
                    $this->assertGreaterThanOrEqual(0, (int) $product->stock);
                    $this->assertTrue($product->barcode === null || Gtin::isValid($product->barcode));
                }
            });
        } finally {
            DB::purge('tenant');
            gc_collect_cycles();
            unlink($database);
        }
    }
}
