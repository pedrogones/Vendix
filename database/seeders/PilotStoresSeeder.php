<?php

namespace Database\Seeders;

use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use App\Services\Products\ProductWriteService;
use App\Services\Sales\RecordSalePaymentService;
use App\Services\Sales\SaleItemService;
use App\Services\Stocks\ConfirmSaleService;
use App\Tenancy\StoreManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class PilotStoresSeeder extends Seeder
{
    private const PILOTS = [
        'piloto-roxo' => ['Piloto Roxo', 'Produto Roxo', 7, 19.50],
        'piloto-azul' => ['Piloto Azul', 'Produto Azul', 12, 47.00],
    ];

    private const PAYMENT_NOTE = 'Recebimento fictício do piloto Vendix';

    public function run(StoreManager $manager): void
    {
        $central = DB::connection(config('tenancy.database.central_connection'));
        if (! config('tenancy.enabled') || tenancy()->initialized || $central->getDriverName() !== 'mysql'
            || ! $central->getSchemaBuilder()->hasTable('tenants')) {
            throw new RuntimeException('Ative o Tenancy e prepare o banco MySQL central com vendix:central-migrate antes de criar os pilotos.');
        }

        $emails = Validator::make(config('tenancy.pilot_owner_emails'), [
            'piloto-roxo' => ['required', 'email', 'max:255'],
            'piloto-azul' => ['required', 'email', 'max:255'],
        ], [], [
            'piloto-roxo' => 'VENDIX_PILOT_ROXO_EMAIL',
            'piloto-azul' => 'VENDIX_PILOT_AZUL_EMAIL',
        ])->validate();

        Cache::store('database')->lock('vendix:seed-pilot-stores', 3600)->block(5, function () use ($central, $emails, $manager): void {
            $existing = Store::query()->with('domains')->whereIn('slug', array_keys(self::PILOTS))->get()->keyBy('slug');
            foreach ($existing as $slug => $store) {
                if ($store->adopted || $store->getAttribute('demo_pilot') !== true
                    || $store->host() !== $slug.'.'.config('tenancy.store_domain') || $store->owner_email !== $emails[$slug]) {
                    throw new RuntimeException("O subdomínio $slug já está cadastrado com outra configuração. Confira a loja e o .env.");
                }
            }

            foreach (self::PILOTS as $slug => [$name, $product, $stock, $price]) {
                $store = $existing->get($slug) ?? $central->transaction(function () use ($manager, $slug, $name, $emails): Store {
                    $store = $manager->register([
                        'slug' => $slug,
                        'name' => $name,
                        'owner_name' => 'Admin '.$name,
                        'owner_email' => $emails[$slug],
                    ]);
                    $store->setAttribute('demo_pilot', true)->save();

                    return $store;
                });

                $manager->prepare($store);
                if ($store->status !== Store::ACTIVE) {
                    $this->command?->warn("O piloto $slug está {$store->status} na Central.");

                    continue;
                }
                $manager->inStore($store, fn () => $this->seedDemoSale($store, $product, $stock, $price));
                $this->command?->info($store->name.' — '.$store->publicUrl('/admin/login'));
            }
        });
    }

    private function seedDemoSale(Store $store, string $name, int $stock, float $price): void
    {
        DB::transaction(function () use ($store, $name, $stock, $price): void {
            if (SalePayment::query()->where('notes', self::PAYMENT_NOTE)->exists()) {
                return;
            }

            $owner = User::query()->where('email', $store->owner_email)->firstOrFail();
            Auth::setUser($owner);

            $product = app(ProductWriteService::class)->save([
                'name' => $name,
                'slug' => 'produto-piloto',
                'description' => 'Produto fictício para testar o catálogo e o Assistente do lojista.',
                'price' => $price,
                'stock' => $stock + 1,
                'min_stock' => $stock,
                'is_active' => true,
            ]);
            $sale = Sale::query()->create(['user_id' => $owner->id]);
            app(SaleItemService::class)->add($sale, $product->id, 1);
            app(ConfirmSaleService::class)->confirm($sale);
            app(RecordSalePaymentService::class)->record($sale, [
                ['method' => 'pix', 'amount' => $price, 'notes' => self::PAYMENT_NOTE],
            ]);
        });
    }
}
