<?php

namespace Database\Seeders;

use App\Models\Archive;
use App\Models\Category;
use App\Models\Client;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Products\ProductWriteService;
use App\Tenancy\StoreManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Catálogo, cupons e cliente da loja cesarbebidas.
 *
 *   php artisan db:seed --class=CesarBebidasCatalogSeeder --force
 *
 * Com o Motor Central ligado, entra sozinho no banco da loja.
 * Reexecução não duplica produto (slug / código), cupom nem cliente.
 */
class CesarBebidasCatalogSeeder extends Seeder
{
    public const SLUG = 'cesarbebidas';

    public function run(?StoreManager $manager = null): void
    {
        if (config('tenancy.enabled') && ! tenancy()->initialized) {
            $store = Store::query()->where('slug', self::SLUG)->first();
            if (! $store) {
                throw new RuntimeException('Cadastre a loja cesarbebidas na Central antes de popular o catálogo.');
            }
            if ($store->status !== Store::ACTIVE) {
                throw new RuntimeException('A loja cesarbebidas precisa estar ativa.');
            }
            $manager ??= app(StoreManager::class);
            $manager->inStore($store, fn () => $this->seed());

            return;
        }

        $this->seed();
    }

    private function seed(): void
    {
        $this->authenticateForWrite();
        $created = $this->products();
        $this->customer();
        $this->coupons();
        $this->command?->info("CesarBebidasCatalogSeeder: {$created} produtos novos. Cliente pedrotargi@gmail.com / senha 123.");
    }

    private function products(): int
    {
        $categories = collect([
            ['name' => 'Cervejas', 'slug' => 'cervejas'],
            ['name' => 'Refrigerantes', 'slug' => 'refrigerantes'],
            ['name' => 'Águas e sucos', 'slug' => 'aguas-e-sucos'],
            ['name' => 'Destilados', 'slug' => 'destilados'],
            ['name' => 'Gelados', 'slug' => 'gelados'],
            ['name' => 'Conveniência', 'slug' => 'conveniencia'],
        ])->mapWithKeys(function (array $item, int $index) {
            $category = Category::query()->firstOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'context' => 'catalog', 'order' => $index + 1, 'status' => true],
            );

            return [$item['slug'] => $category];
        });

        $rows = [
            ['Cerveja pilsen lata 350ml', 'cervejas', 4.49, 3.99, true, 180, '7893000100001', 'Lata gelada, unidade.'],
            ['Cerveja pilsen long neck 330ml', 'cervejas', 5.99, null, false, 96, '7893000100002', 'Garrafa long neck.'],
            ['Cerveja puro malte lata 350ml', 'cervejas', 5.49, 4.79, true, 120, '7893000100003', 'Lata puro malte.'],
            ['Cerveja sem álcool lata 350ml', 'cervejas', 4.99, null, false, 48, '7893000100004', 'Lata sem álcool.'],
            ['Fardo cerveja pilsen 12 latas', 'cervejas', 46.90, 42.90, true, 24, '7893000100005', 'Fardo com 12 latas de 350ml.'],
            ['Refrigerante cola 2L', 'refrigerantes', 10.99, 8.99, true, 60, '7893000100006', 'Garrafa de 2 litros.'],
            ['Refrigerante cola lata 350ml', 'refrigerantes', 4.50, null, false, 80, '7893000100007', 'Lata de 350ml.'],
            ['Refrigerante guaraná 2L', 'refrigerantes', 8.99, 7.49, true, 50, '7893000100008', 'Garrafa de 2 litros.'],
            ['Refrigerante laranja 2L', 'refrigerantes', 8.49, null, false, 40, '7893000100009', 'Garrafa de 2 litros.'],
            ['Refrigerante zero 2L', 'refrigerantes', 11.49, null, false, 36, '7893000100010', 'Garrafa sem açúcar.'],
            ['Água mineral sem gás 500ml', 'aguas-e-sucos', 2.50, null, false, 150, '7893000100011', 'Garrafa de 500ml.'],
            ['Água mineral com gás 500ml', 'aguas-e-sucos', 3.00, null, false, 80, '7893000100012', 'Garrafa de 500ml.'],
            ['Água de coco 1L', 'aguas-e-sucos', 9.90, 8.50, true, 30, '7893000100013', 'Caixa de 1 litro.'],
            ['Suco de uva integral 1L', 'aguas-e-sucos', 14.90, null, false, 22, '7893000100014', 'Garrafa de suco integral.'],
            ['Suco de laranja 1L', 'aguas-e-sucos', 12.90, 10.90, true, 24, '7893000100015', 'Garrafa de 1 litro.'],
            ['Energético lata 473ml', 'aguas-e-sucos', 12.50, 10.90, true, 40, '7893000100016', 'Lata de energético.'],
            ['Isotônico 500ml', 'aguas-e-sucos', 7.90, null, false, 36, '7893000100017', 'Garrafa de isotônico.'],
            ['Gelo cubo 2kg', 'gelados', 8.00, null, false, 20, '7893000100018', 'Saco de gelo em cubos.'],
            ['Picolé fruta unidade', 'gelados', 3.50, null, false, 40, '7893000100019', 'Picolé de fruta.'],
            ['Vodka garrafa 1L', 'destilados', 39.90, 34.90, true, 18, '7893000100020', 'Garrafa de 1 litro.'],
            ['Whisky 8 anos 1L', 'destilados', 79.90, null, false, 10, '7893000100021', 'Garrafa de 1 litro.'],
            ['Cachaça ouro 700ml', 'destilados', 22.90, 19.90, true, 16, '7893000100022', 'Garrafa de 700ml.'],
            ['Gin 750ml', 'destilados', 64.90, null, false, 8, '7893000100023', 'Garrafa de 750ml.'],
            ['Salgadinho 80g', 'conveniencia', 6.50, 5.49, true, 50, '7893000100024', 'Pacote de salgadinho.'],
            ['Amendoim japonês 150g', 'conveniencia', 5.90, null, false, 40, '7893000100025', 'Pacote de amendoim.'],
            ['Chocolate ao leite 90g', 'conveniencia', 7.49, null, false, 45, '7893000100026', 'Barra de chocolate.'],
            ['Cigarro de palha unidade', 'conveniencia', 3.00, null, false, 30, '7893000100027', 'Unidade de palha.'],
            ['Carvão 3kg', 'conveniencia', 18.90, null, false, 12, '7893000100028', 'Saco de carvão.'],
            ['Copo descartável 100 unidades', 'conveniencia', 9.90, null, false, 20, '7893000100029', 'Pacote com 100 copos.'],
            ['Limão kg', 'conveniencia', 6.99, 5.99, true, 15, '7893000100030', 'Limão a granel, por quilo.'],
        ];

        $writer = app(ProductWriteService::class);
        $created = 0;
        foreach ($rows as [$name, $categorySlug, $price, $promo, $onSale, $stock, $barcode, $description]) {
            $slug = Str::slug($name);
            $existing = Product::query()->where(fn ($q) => $q->where('slug', $slug)->orWhere('barcode', $barcode))->first();
            if ($existing) {
                if ($existing->image_id === null) {
                    $this->attachImage($existing, $categories[$categorySlug]->name);
                }
                continue;
            }

            $product = $writer->save([
                'name' => $name,
                'description' => $description,
                'slug' => $slug,
                'sku' => 'CSB-'.substr($barcode, -6),
                'barcode' => $barcode,
                'category_id' => $categories[$categorySlug]->id,
                'price' => $price,
                'promotional_price' => $promo,
                'is_on_sale' => $onSale,
                'stock' => $stock,
                'min_stock' => max(4, (int) floor($stock * 0.15)),
                'is_active' => true,
                'stock_reason' => 'Saldo inicial Cesar Bebidas',
            ]);
            $this->attachImage($product, $categories[$categorySlug]->name);
            $created++;
        }

        return $created;
    }

    private function attachImage(Product $product, string $label): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }

        $image = imagecreatetruecolor(800, 800);
        $bg = imagecolorallocate($image, 17, 17, 17);
        $yellow = imagecolorallocate($image, 244, 196, 48);
        $white = imagecolorallocate($image, 247, 244, 234);
        imagefilledrectangle($image, 0, 0, 800, 800, $bg);
        imagefilledrectangle($image, 40, 40, 760, 760, $yellow);
        imagefilledrectangle($image, 70, 180, 730, 620, $bg);
        $font = $this->font();
        if ($font) {
            imagettftext($image, 28, 0, 100, 280, $yellow, $font, $label);
            imagettftext($image, 36, 0, 100, 420, $white, $font, mb_substr($product->name, 0, 22));
        }
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        if (! is_string($png) || $png === '') {
            return;
        }

        $path = 'archives/image/cesar-'.$product->slug.'.png';
        Storage::disk('public')->put($path, $png);
        $archive = Archive::query()->create([
            'path' => $path,
            'disk' => 'public',
            'type' => 'image',
            'category' => 'product',
            'visibility' => 'public',
            'original_name' => $product->slug.'.png',
            'extension' => 'png',
            'mime_type' => 'image/png',
            'size' => strlen($png),
            'status' => true,
        ]);
        $product->image_id = $archive->id;
        $product->save();
    }

    private function font(): ?string
    {
        foreach ([
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
        ] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function customer(): void
    {
        $email = 'pedrotargi@gmail.com';
        $cpf = '12426722495';
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = 'Pedro Targino';
        $user->password = '123';
        $user->save();

        if (Role::query()->where('name', 'Cliente')->where('guard_name', 'web')->exists()) {
            $user->syncRoles(['Cliente']);
        }

        $client = Client::query()->where('email', $email)->orWhere('cpf', $cpf)->first() ?? new Client;
        $client->fill([
            'user_id' => $user->id,
            'cpf' => $cpf,
            'phone' => '83991643401',
            'email' => $email,
            'status' => true,
        ]);
        $client->save();
    }

    private function coupons(): void
    {
        foreach ([
            ['code' => 'CESAR10', 'name' => '10% na Cesar Bebidas', 'type' => Coupon::PERCENT, 'value' => 10, 'min_subtotal' => 30],
            ['code' => 'GELADA5', 'name' => 'R$ 5 na gelada', 'type' => Coupon::FIXED, 'value' => 5, 'min_subtotal' => 25],
            ['code' => 'FARDO15', 'name' => '15% no fardo acima de R$ 40', 'type' => Coupon::PERCENT, 'value' => 15, 'min_subtotal' => 40],
        ] as $row) {
            Coupon::query()->updateOrCreate(['code' => $row['code']], [
                'name' => $row['name'],
                'type' => $row['type'],
                'value' => $row['value'],
                'min_subtotal' => $row['min_subtotal'],
                'is_active' => true,
                'starts_at' => null,
                'ends_at' => now()->addMonths(3),
            ]);
        }
    }

    private function authenticateForWrite(): void
    {
        Gate::before(fn (?User $user, string $ability) => true);

        foreach (['create-products', 'edit-products', 'create-stock-movements'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::query()->orderBy('id')->first();
        if (! $user) {
            throw new RuntimeException('A loja precisa de um usuário administrador antes do catálogo.');
        }
        $user->givePermissionTo(['create-products', 'edit-products', 'create-stock-movements']);
        Auth::login($user);
    }
}
