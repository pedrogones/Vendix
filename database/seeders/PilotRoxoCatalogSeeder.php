<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Products\ProductWriteService;
use App\Tenancy\StoreManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Catálogo operacional do piloto-roxo: atacado de importados e miudezas.
 *
 *   php artisan db:seed --class=PilotRoxoCatalogSeeder --force
 *
 * Com o Motor Central ligado, entra sozinho no banco do piloto-roxo.
 * Reexecução não duplica (slug / código de barras).
 */
class PilotRoxoCatalogSeeder extends Seeder
{
    public const SLUG = 'piloto-roxo';

    public function run(?StoreManager $manager = null): void
    {
        if (config('tenancy.enabled') && ! tenancy()->initialized) {
            $store = Store::query()->where('slug', self::SLUG)->first();
            if (! $store) {
                throw new RuntimeException('Cadastre o piloto-roxo (PilotStoresSeeder) antes de popular o catálogo.');
            }
            if ($store->status !== Store::ACTIVE) {
                throw new RuntimeException('O piloto-roxo precisa estar ativo para receber o catálogo.');
            }
            $manager ??= app(StoreManager::class);
            $manager->inStore($store, fn () => $this->seedCatalog());

            return;
        }

        $this->seedCatalog();
    }

    private function seedCatalog(): void
    {
        $this->authenticateForWrite();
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
                'sku' => 'NRX-'.substr($barcode, -6),
                'barcode' => $barcode,
                'category_id' => $categories[$categorySlug]->id,
                'price' => $price,
                'promotional_price' => $promo,
                'is_on_sale' => $onSale,
                'stock' => $stock,
                'min_stock' => max(6, (int) floor($stock * 0.2)),
                'is_active' => true,
                'stock_reason' => 'Saldo inicial do atacado piloto-roxo',
            ]);
            $created++;
        }

        app(DemoCustomerCouponsSeeder::class)->run();

        $this->command?->info("PilotRoxoCatalogSeeder: {$created} produtos no catálogo de importados e miudezas.");
    }

    /**
     * @return \Illuminate\Support\Collection<string, Category>
     */
    private function categories()
    {
        return collect([
            ['name' => 'Miudezas', 'slug' => 'miudezas'],
            ['name' => 'Utilidades', 'slug' => 'utilidades'],
            ['name' => 'Organização', 'slug' => 'organizacao'],
            ['name' => 'Cozinha', 'slug' => 'cozinha'],
            ['name' => 'Plásticos', 'slug' => 'plasticos'],
            ['name' => 'Eletrônicos', 'slug' => 'eletronicos'],
            ['name' => 'Beleza', 'slug' => 'beleza'],
            ['name' => 'Papelaria', 'slug' => 'papelaria'],
            ['name' => 'Festa', 'slug' => 'festa'],
            ['name' => 'Infantil', 'slug' => 'infantil'],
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
            ['Elástico colorido pct 100g', 'miudezas', 8.90, 7.50, true, 80, '7898400100001', 'Pacote atacado de elásticos sortidos para papelaria e artesanato.'],
            ['Prendedor de roupa plástico c/24', 'miudezas', 6.50, null, false, 120, '7898400100002', 'Cartela com 24 prendedores reforçados. Caixa com várias unidades.'],
            ['Alfinete de segurança niquelado c/50', 'miudezas', 4.90, null, false, 200, '7898400100003', 'Cartela de alfinetes tamanho sortido para costura e loja.'],
            ['Linha de costura 1000 jardas', 'miudezas', 5.40, null, false, 90, '7898400100004', 'Cone de linha poliéster. Cores sortidas no atacado.'],
            ['Fita métrica 150 cm', 'miudezas', 3.90, 2.99, true, 70, '7898400100005', 'Fita flexível com trava. Ideal para armarinho.'],
            ['Kit botões sortidos 200 un', 'miudezas', 12.90, null, false, 45, '7898400100006', 'Mistura de botões para conserto e artesanato.'],
            ['Agulha de mão sortida c/20', 'miudezas', 3.20, null, false, 150, '7898400100007', 'Envelope com agulhas de costura em vários tamanhos.'],
            ['Gancho adesivo 3M-like c/5', 'organizacao', 9.90, 8.49, true, 60, '7898400100008', 'Ganchos de parede sem furo. Cartela com 5.'],
            ['Cabide veludo fino c/10', 'organizacao', 24.90, null, false, 40, '7898400100009', 'Cabides finos antiderrapantes. Pacote com 10.'],
            ['Caixa organizadora TNT 44 L', 'organizacao', 18.50, null, false, 35, '7898400100010', 'Caixa dobrável com tampa e alça. Importada.'],
            ['Divisória de gaveta 4 nichos', 'organizacao', 14.90, 12.90, true, 48, '7898400100011', 'Módulo encaixável para meias, bijuteria e miudezas.'],
            ['Pote hermético 800 ml c/3', 'plasticos', 22.90, null, false, 55, '7898400100012', 'Jogo de 3 potes com trava. Livre de BPA.'],
            ['Cesto organizador 15 L', 'plasticos', 16.90, null, false, 42, '7898400100013', 'Cesto vazado empilhável para lavanderia ou quarto.'],
            ['Escorredor de louça dobrável', 'cozinha', 29.90, 24.90, true, 28, '7898400100014', 'Escorredor de silicone que fecha para guardar.'],
            ['Tábua de corte plástica 2 un', 'cozinha', 19.90, null, false, 36, '7898400100015', 'Par de tábuas flexíveis. Cores sortidas.'],
            ['Fouet inox cabo silicone', 'cozinha', 11.90, null, false, 50, '7898400100016', 'Batedor 10 polegadas para confeitaria.'],
            ['Forma de silicone muffin 12 cav', 'cozinha', 17.50, 14.90, true, 32, '7898400100017', 'Forma antiaderente para forno. Importada.'],
            ['Abridor de latas 3 em 1', 'cozinha', 8.90, null, false, 64, '7898400100018', 'Abridor, saca-rolhas e furador em um.'],
            ['Rodo de pia com suporte', 'utilidades', 13.90, null, false, 40, '7898400100019', 'Rodo compacto para bancada. Adesivo incluso.'],
            ['Luva térmica de silicone', 'utilidades', 15.90, 12.90, true, 38, '7898400100020', 'Par. Resistente a calor de forno e airfryer.'],
            ['Fone bluetooth TWS estojo', 'eletronicos', 39.90, 32.90, true, 22, '7898400100021', 'Fone intra-auricular com case. Lote importado.'],
            ['Cabo USB-C 1 m nylon', 'eletronicos', 12.90, null, false, 90, '7898400100022', 'Cabo reforçado. Atacado para revenda.'],
            ['Carregador parede 20 W', 'eletronicos', 27.90, null, false, 18, '7898400100023', 'Fonte USB-C. Certificado genérico de importação.'],
            ['Lâmpada LED 9 W branca c/4', 'eletronicos', 21.90, 18.90, true, 50, '7898400100024', 'Kit com 4 lâmpadas soquete E27.'],
            ['Pinça de sobrancelha inox', 'beleza', 6.90, null, false, 75, '7898400100025', 'Pinça ponta diagonal. Cartela individual.'],
            ['Espelho de bolsa LED', 'beleza', 18.90, 15.90, true, 26, '7898400100026', 'Espelho compacto com luz. Pilha inclusa.'],
            ['Necessaire transparente PVC', 'beleza', 14.50, null, false, 44, '7898400100027', 'Necessaire de viagem. Várias cores.'],
            ['Lixa de unha 2 faces c/12', 'beleza', 7.90, null, false, 100, '7898400100028', 'Cartela com 12 lixas. Atacado de miudeza.'],
            ['Caneta gel 0.5 mm c/12', 'papelaria', 16.90, 13.90, true, 60, '7898400100029', 'Caixa com 12 cores. Tinta importada.'],
            ['Bloco adesivo 76x76 c/4', 'papelaria', 11.90, null, false, 70, '7898400100030', 'Pacote com 4 blocos. 100 folhas cada.'],
            ['Caderno A5 pauta 80 fls', 'papelaria', 9.90, null, false, 48, '7898400100031', 'Capa dura sortida. Miolo offset.'],
            ['Copo descartável 200 ml c/50', 'festa', 8.50, null, false, 85, '7898400100032', 'Pacote colorido para festa e buffet.'],
            ['Vela de aniversário n° sortido', 'festa', 3.50, 2.90, true, 110, '7898400100033', 'Vela numérica. Estoque misto 0 a 9.'],
            ['Toalha de mesa plástica 1,5x2,2', 'festa', 12.90, null, false, 30, '7898400100034', 'Toalha descartável estampada. Rolo/unidade.'],
            ['Massinha 4 cores 80 g', 'infantil', 9.90, null, false, 40, '7898400100035', 'Potes de massa de modelar. Não tóxica.'],
            ['Bolinha pulo 45 mm c/20', 'infantil', 14.90, 11.90, true, 25, '7898400100036', 'Pacote com 20 bolinhas. Brinde e lojinha.'],
            ['Adesivo 3D cartela sortida', 'infantil', 5.90, null, false, 0, '7898400100037', 'Cartela infantil. Sem saldo — para testar esgotado.'],
            ['Mini grampeador + 500 grampos', 'papelaria', 13.50, null, false, 8, '7898400100038', 'Kit mesa. Estoque baixo para alerta do assistente.'],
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
