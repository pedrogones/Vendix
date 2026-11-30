<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StorefrontBanner;
use App\Models\User;
use App\Services\Products\ProductWriteService;
use App\Services\Storefront\StoreSettingsService;
use App\Tenancy\StoreManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Catálogo e cadastro do piloto-azul: depósito de bebidas (cara de app de gelada).
 *
 *   php artisan db:seed --class=PilotAzulCatalogSeeder --force
 *
 * Com o Motor Central ligado, entra sozinho no banco do piloto-azul.
 * Reexecução não duplica produtos; o cadastro da loja é atualizado.
 */
class PilotAzulCatalogSeeder extends Seeder
{
    public const SLUG = 'piloto-azul';

    public const COMPANY = [
        'trade_name' => 'Adega Azul',
        'legal_name' => 'Adega Azul Comércio de Bebidas Ltda',
        'cnpj' => '11.222.333/0001-81',
        'phone' => '11987654321',
        'address' => 'Av. das Geladas 420, loja 2',
        'city' => 'São Paulo — Vila Mariana',
        'hours' => 'Seg a qui · 10h–23h · Sex e sáb · 10h–00h · Dom · 11h–22h',
        'pickup_enabled' => true,
        'delivery_text' => 'Entrega no bairro em até 40 min. Gelo e fardo saem com taxa de volume. Consulte no chat.',
        'instagram' => 'https://instagram.com/adegaazul',
        'facebook' => 'https://facebook.com/adegaazul',
        'legal_notice' => 'Venda proibida para menores de 18 anos. Beba com moderação. CNPJ de demonstração do piloto Vendix.',
        'hero_fallback' => '#122033',
    ];

    public function run(?StoreManager $manager = null): void
    {
        if (config('tenancy.enabled') && ! tenancy()->initialized) {
            $store = Store::query()->where('slug', self::SLUG)->first();
            if (! $store) {
                throw new RuntimeException('Cadastre o piloto-azul (PilotStoresSeeder) antes de popular o catálogo.');
            }
            if ($store->status !== Store::ACTIVE) {
                throw new RuntimeException('O piloto-azul precisa estar ativo para receber o catálogo.');
            }
            $manager ??= app(StoreManager::class);
            $manager->inStore($store, fn () => $this->seedStore());

            return;
        }

        $this->seedStore();
    }

    private function seedStore(): void
    {
        $this->authenticateForWrite();
        app(StoreSettingsService::class)->save(self::COMPANY);
        $this->seedBrandAssets();
        $categories = $this->categories();
        $writer = app(ProductWriteService::class);
        $created = 0;

        foreach ($this->products() as $row) {
            [$name, $categorySlug, $price, $promo, $onSale, $stock, $barcode, $description] = $row;
            $slug = Str::slug($name);
            if (Product::query()->where(fn ($q) => $q->where('slug', $slug)->orWhere('barcode', $barcode))->exists()) {
                continue;
            }

            $writer->save([
                'name' => $name,
                'description' => $description,
                'slug' => $slug,
                'sku' => 'AZL-'.substr($barcode, -6),
                'barcode' => $barcode,
                'category_id' => $categories[$categorySlug]->id,
                'price' => $price,
                'promotional_price' => $promo,
                'is_on_sale' => $onSale,
                'stock' => $stock,
                'min_stock' => max(6, (int) floor($stock * 0.2)),
                'is_active' => true,
                'stock_reason' => 'Saldo inicial do depósito piloto-azul',
            ]);
            $created++;
        }

        app(DemoCustomerCouponsSeeder::class)->run();

        $this->command?->info("PilotAzulCatalogSeeder: cadastro Adega Azul e {$created} produtos de bebidas.");
    }

    private function seedBrandAssets(): void
    {
        $dir = public_path('assets/piloto-azul');
        $disk = Storage::disk('public');
        $row = app(StoreSettingsService::class)->current();

        foreach (['logo_path' => 'logo.jpg', 'favicon_path' => 'favicon.jpg'] as $column => $file) {
            $source = $dir.DIRECTORY_SEPARATOR.$file;
            if (! is_file($source)) {
                continue;
            }
            $path = 'storefront/azul-'.$file;
            $disk->put($path, (string) file_get_contents($source));
            $row->{$column} = $path;
        }
        $row->save();

        $banner = $dir.DIRECTORY_SEPARATOR.'banner.jpg';
        if (! is_file($banner)) {
            return;
        }
        $path = 'storefront/azul-banner.jpg';
        $disk->put($path, (string) file_get_contents($banner));
        $row = StorefrontBanner::query()->where('image_path', $path)->first();
        if ($row) {
            $row->update([
                'title' => 'Adega Azul',
                'subtitle' => 'Gelada no bairro · retirada ou entrega',
                'is_active' => true,
            ]);

            return;
        }
        StorefrontBanner::query()->create([
            'title' => 'Adega Azul',
            'subtitle' => 'Gelada no bairro · retirada ou entrega',
            'link' => '#catalogo',
            'image_path' => $path,
            'sort' => 1,
            'is_active' => true,
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<string, Category>
     */
    private function categories()
    {
        return collect([
            ['name' => 'Cervejas', 'slug' => 'cervejas'],
            ['name' => 'Fardos', 'slug' => 'fardos'],
            ['name' => 'Destilados', 'slug' => 'destilados'],
            ['name' => 'Vinhos e espumantes', 'slug' => 'vinhos'],
            ['name' => 'Sem álcool', 'slug' => 'sem-alcool'],
            ['name' => 'Energéticos', 'slug' => 'energeticos'],
            ['name' => 'Gelo e mixer', 'slug' => 'gelo-mixer'],
            ['name' => 'Petiscos', 'slug' => 'petiscos'],
        ])->mapWithKeys(function (array $item, int $index) {
            $category = Category::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'context' => 'catalog',
                    'order' => $index + 1,
                    'status' => true,
                ]
            );

            return [$item['slug'] => $category];
        });
    }

    /**
     * @return list<array{0: string, 1: string, 2: float, 3: ?float, 4: bool, 5: int, 6: string, 7: string}>
     */
    private function products(): array
    {
        return [
            ['Cerveja pilsen lata 350 ml', 'cervejas', 3.49, 2.99, true, 240, '7898500100001', 'Lata gelada para o fim de tarde. Unidade.'],
            ['Cerveja pilsen long neck 330 ml', 'cervejas', 4.79, null, false, 180, '7898500100002', 'Long neck. Deixe no freezer 20 min.'],
            ['Cerveja puro malte lata 473 ml', 'cervejas', 4.99, 4.49, true, 160, '7898500100003', 'Latão 473 ml. Recorrente no boteco.'],
            ['IPA artesanal 355 ml', 'cervejas', 12.90, null, false, 48, '7898500100004', 'Lata importada/artesanal. Amargor médio.'],
            ['Chopp de vinho 350 ml', 'cervejas', 6.90, null, false, 40, '7898500100005', 'Ready to drink. Servir bem gelado.'],
            ['Fardo pilsen 12x350 ml', 'fardos', 38.90, 34.90, true, 70, '7898500100006', 'Fardo com 12 latas. Melhor custo da casa.'],
            ['Fardo latão 12x473 ml', 'fardos', 52.90, null, false, 45, '7898500100007', 'Fardo de latão. Entrega com taxa de volume.'],
            ['Fardo long neck 6x330 ml', 'fardos', 26.90, 24.90, true, 55, '7898500100008', 'Pack com 6 long necks.'],
            ['Vodka 1 L', 'destilados', 42.90, null, false, 30, '7898500100009', 'Garrafa 1 litro. Pedido sujeito a conferência de idade.'],
            ['Cachaça ouro 700 ml', 'destilados', 36.50, 32.90, true, 22, '7898500100010', 'Cachaça envelhecida. Boa para caipirinha.'],
            ['Gin 750 ml', 'destilados', 79.90, null, false, 18, '7898500100011', 'Gin seco. Combina com tônica e limão.'],
            ['Whisky 1 L', 'destilados', 89.90, 79.90, true, 14, '7898500100012', 'Blended. Unidade. Estoque controlado.'],
            ['Vinho tinto seco 750 ml', 'vinhos', 34.90, null, false, 36, '7898500100013', 'Tinto para mesa. Servir em temperatura ambiente.'],
            ['Vinho branco suave 750 ml', 'vinhos', 29.90, 26.90, true, 28, '7898500100014', 'Branco gelado. Harmonia com petiscos.'],
            ['Espumante moscatel 750 ml', 'vinhos', 39.90, null, false, 20, '7898500100015', 'Espumante doce. Festa e happy hour.'],
            ['Refrigerante cola 2 L', 'sem-alcool', 9.49, 7.99, true, 90, '7898500100016', 'PET 2 litros. Para acompanhar o fardo.'],
            ['Guaraná 2 L', 'sem-alcool', 8.99, null, false, 80, '7898500100017', 'PET 2 litros.'],
            ['Água sem gás 1,5 L', 'sem-alcool', 3.49, null, false, 120, '7898500100018', 'Água mineral. Caixa no estoque.'],
            ['Água com gás 500 ml', 'sem-alcool', 3.99, null, false, 70, '7898500100019', 'Garrafa individual.'],
            ['Suco de laranja 1 L', 'sem-alcool', 8.90, null, false, 40, '7898500100020', 'Néctar. Geladeira.'],
            ['Energético lata 473 ml', 'energeticos', 8.50, 7.49, true, 96, '7898500100021', 'Latão. Combina com destilado.'],
            ['Energético 250 ml c/6', 'energeticos', 27.90, null, false, 40, '7898500100022', 'Pack com 6 latas pequenas.'],
            ['Gelo em cubo 2 kg', 'gelo-mixer', 8.90, null, false, 60, '7898500100023', 'Saco 2 kg. Separar no isopor na entrega.'],
            ['Gelo em cubo 5 kg', 'gelo-mixer', 16.90, 14.90, true, 35, '7898500100024', 'Saco 5 kg para festa.'],
            ['Tônica 350 ml c/6', 'gelo-mixer', 22.90, null, false, 32, '7898500100025', 'Pack para gin tônica.'],
            ['Limão siciliano (kg)', 'gelo-mixer', 12.90, null, false, 18, '7898500100026', 'Para caipirinha e drinks.'],
            ['Amendoim torrado 200 g', 'petiscos', 7.49, null, false, 50, '7898500100027', 'Porção de boteco.'],
            ['Batata palha 140 g', 'petiscos', 6.99, 5.99, true, 44, '7898500100028', 'Acompanha cerveja.'],
            ['Salame fatiado 100 g', 'petiscos', 14.90, null, false, 24, '7898500100029', 'Frio. Manter refrigerado.'],
            ['Torresmo 80 g', 'petiscos', 8.50, null, false, 36, '7898500100030', 'Pacote crocante.'],
            ['Carvão 3 kg', 'petiscos', 18.90, null, false, 8, '7898500100031', 'Saco 3 kg. Estoque baixo.'],
            ['Isopor 12 L', 'gelo-mixer', 29.90, null, false, 0, '7898500100032', 'Caixa térmica. Sem saldo — testar esgotado.'],
        ];
    }

    private function authenticateForWrite(): void
    {
        Gate::before(function (?User $user, string $ability) {
            return true;
        });

        $needed = ['create-products', 'edit-products', 'create-stock-movements'];
        foreach ($needed as $name) {
            Permission::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::query()->orderBy('id')->first();
        if (! $user) {
            throw new RuntimeException('O piloto precisa de um usuário administrador antes do catálogo.');
        }

        $user->givePermissionTo($needed);
        Auth::login($user);
    }
}
