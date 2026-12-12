<?php

namespace Database\Seeders;

use App\Models\CashMovement;
use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Models\Store;
use App\Models\User;
use App\Services\Cash\CashSessionService;
use App\Services\Products\ProductPricingService;
use App\Services\Products\ProductWriteService;
use App\Services\Sales\ConfirmSaleWithPaymentService;
use App\Services\Sales\ReturnSaleItemsService;
use App\Services\Sales\SaleDraftService;
use App\Services\Sales\SaleItemService;
use App\Services\Stocks\CancelSaleService;
use App\Services\Stocks\StockService;
use App\Tenancy\StoreManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CesarBebidasOperationsSeeder extends Seeder
{
    private const CASHIER_EMAIL = 'caixa.demonstracao@cesarbebidas.example';

    private const DEMO = '[Demonstração César] ';

    // Nome, categoria, GTIN unitário, preço, promoção, estoque inicial e lote de reposição.
    private const PRODUCTS = [
        'brahma' => ['Cerveja Brahma Chopp lata 350 ml', 'Cervejas', '7891149010509', 4.49, 3.99, 72, 48],
        'heineken' => ['Cerveja Heineken long neck 330 ml', 'Cervejas', '78936683', 7.49, null, 36, 24],
        'amstel' => ['Cerveja Amstel lata 350 ml', 'Cervejas', '7896045504831', 4.79, null, 48, 36],
        'coca' => ['Coca-Cola Original 2 L', 'Refrigerantes', '7894900011517', 11.49, 10.49, 24, 18],
        'guarana' => ['Guaraná Antarctica 2 L', 'Refrigerantes', '7891991003148', 8.99, null, 18, 12],
        'agua' => ['Água Mineral Crystal sem gás 500 ml', 'Águas e sucos', '7894900530001', 2.50, null, 36, 24],
        'redbull' => ['Red Bull Original 250 ml', 'Energéticos', '9002490100070', 11.99, null, 18, 12],
        'monster' => ['Monster Energy Original 473 ml', 'Energéticos', '7898938890014', 12.49, null, 18, 12],
        'doritos' => ['Doritos Queijo Nacho 75 g', 'Conveniência', '7892840822347', 8.49, null, 20, 12],
        'ruffles' => ['Ruffles Original 76 g', 'Conveniência', '7892840818203', 8.49, null, 18, 12],
        'gelo' => ['Gelo cubo 2kg', 'Gelados', null, 8.00, null, 16, 10],
    ];

    private const BASKETS = [
        ['agua' => 2],
        ['brahma' => 3],
        ['coca' => 1, 'doritos' => 1],
        ['redbull' => 1, 'ruffles' => 1],
        ['heineken' => 2, 'agua' => 1],
        ['guarana' => 1, 'ruffles' => 1],
        ['monster' => 1],
        ['amstel' => 4, 'gelo' => 1],
        ['agua' => 3, 'doritos' => 1],
        ['brahma' => 6, 'gelo' => 1],
    ];

    private const WEEKEND_BASKETS = [
        ['brahma' => 12, 'gelo' => 2, 'coca' => 1],
        ['heineken' => 6, 'gelo' => 1, 'ruffles' => 2],
        ['amstel' => 8, 'guarana' => 2, 'gelo' => 1],
        ['coca' => 2, 'guarana' => 1, 'doritos' => 2],
        ['brahma' => 6, 'redbull' => 2, 'gelo' => 1],
    ];

    private const CUSTOMER_NAMES = [
        'Marina Alves', 'Diego Ferreira', 'Bruna Lima', 'Rafael Nogueira',
        'Camila Nunes', 'Lucas Barros', 'Patrícia Ribeiro', 'André Teixeira',
        'Letícia Gomes', 'Felipe Azevedo', 'Aline Melo', 'João Martins',
    ];

    public function run(StoreManager $stores): void
    {
        $slug = CesarBebidasCatalogSeeder::SLUG;

        if (! config('tenancy.enabled') || tenancy()->initialized) {
            throw new RuntimeException('Execute o seed de demonstração no contexto da Central Vendix.');
        }

        $store = Store::query()->where('slug', $slug)->first();
        if ($store?->status !== Store::ACTIVE) {
            throw new RuntimeException('A loja cesarbebidas precisa estar cadastrada e ativa na Central.');
        }

        $end = CarbonImmutable::today(config('app.business_timezone'));
        $start = $end->subDays(15);
        $sales = $stores->inStore($store, fn () => $this->seedHistory($start, $end));

        $this->command?->info($sales === null
            ? 'O histórico de demonstração da César Bebidas já foi gerado.'
            : sprintf('César Bebidas recebeu %d vendas de demonstração, de %s a %s.', $sales, $start->format('d/m/Y'), $end->subDay()->format('d/m/Y')));
    }

    private function seedHistory(CarbonImmutable $start, CarbonImmutable $end): ?int
    {
        $guard = Auth::guard('web');
        $previousUser = $guard->user();
        $previousTime = Date::getTestNow();

        try {
            return DB::transaction(function () use ($start, $end, $guard): ?int {
                $this->at($start->setTime(9, 30));
                // A unicidade do e-mail e a transação tornam a geração repetível sem duplicação.
                $operator = User::query()->createOrFirst(['email' => self::CASHIER_EMAIL], [
                    'name' => 'Caixa César (demonstração)',
                    'password' => Str::random(48),
                ]);
                if (! $operator->wasRecentlyCreated) {
                    return null;
                }

                if (app(CashSessionService::class)->currentOpen()) {
                    throw new RuntimeException('Feche o caixa aberto da César Bebidas antes de gerar o histórico de demonstração.');
                }

                $operator->givePermissionTo(array_map(
                    fn (string $name) => Permission::findOrCreate($name, 'web'),
                    ['create-products', 'create-stock-movements', 'create-sales', 'cancel-sales', 'return-sales', 'open-cash', 'close-cash', 'manage-cash-movements'],
                ));
                $guard->setUser($operator);

                $products = $this->catalog();
                $role = Role::findOrCreate('Cliente', 'web');
                $clients = [];
                $sales = 0;
                for ($day = $start, $index = 0; $day < $end; $day = $day->addDay(), $index++) {
                    $this->at($day->setTime(10, 0));
                    if (isset(self::CUSTOMER_NAMES[$index])) {
                        $clients[] = $this->registerCustomer($index, $role);
                    }

                    $sales += $this->operateDay($day, $index, $operator, $products, $clients);
                }

                return $sales;
            }, 3);
        } finally {
            Date::setTestNow($previousTime);
            $previousUser ? $guard->setUser($previousUser) : $guard->forgetUser();
        }
    }

    private function catalog(): array
    {
        $writer = app(ProductWriteService::class);
        $products = [];
        foreach (self::PRODUCTS as $key => [$name, $categoryName, $gtin, $price, $promo]) {
            $slug = Str::slug($name);
            $product = $gtin === null
                ? Product::query()->where('slug', $slug)->first()
                : Product::query()->where('barcode', $gtin)->first();

            if ($product === null) {
                $category = Category::query()->firstOrCreate(['slug' => Str::slug($categoryName)], [
                    'name' => $categoryName,
                    'context' => 'catalog',
                    'status' => true,
                ]);
                $product = $writer->save([
                    'name' => $name,
                    'slug' => Product::query()->where('slug', $slug)->exists() ? $slug.'-'.$gtin : $slug,
                    'sku' => 'CESAR-DEMO-'.strtoupper($key),
                    'barcode' => $gtin,
                    'category_id' => $category->id,
                    'price' => $price,
                    'promotional_price' => $promo,
                    'is_on_sale' => $promo !== null,
                    'min_stock' => 4,
                    'is_active' => true,
                ]);
            }

            if (! $product->is_active || $product->final_price <= 0) {
                throw new RuntimeException("O produto {$product->name} precisa estar ativo e ter preço para gerar as vendas de demonstração.");
            }

            $products[$key] = $product;
        }

        return $products;
    }

    private function registerCustomer(int $index, Role $role): Client
    {
        $email = sprintf('cliente.%02d@cesarbebidas.example', $index + 1);
        $user = User::query()->create([
            'name' => self::CUSTOMER_NAMES[$index],
            'email' => $email,
            'password' => Str::random(48),
        ]);
        $user->assignRole($role);

        return $user->client()->create([
            'email' => $email,
            'cpf' => sprintf('000000000%02d', $index + 1),
            'status' => true,
        ]);
    }

    private function operateDay(CarbonImmutable $day, int $dayIndex, User $operator, array $products, array $clients): int
    {
        $cash = app(CashSessionService::class);
        $stock = app(StockService::class);
        $cashSession = $cash->open(100, self::DEMO.'Fundo de troco para abertura do balcão.');
        $baskets = $this->baskets($day, $dayIndex);

        $this->at($day->setTime(10, 25));
        foreach (self::PRODUCTS as $key => [, , , , , $openingStock, $caseSize]) {
            $needed = array_sum(array_column($baskets, $key)) + 4;
            $balance = $products[$key]->refresh()->stock;
            if ($dayIndex === 0 || $balance < $needed) {
                $quantity = $dayIndex === 0
                    ? max($openingStock, $needed - $balance)
                    : (int) ceil(($needed - $balance) / $caseSize) * $caseSize;
                $stock->manual($products[$key], $quantity, 'in', 'purchase', self::DEMO.'Recebimento do distribuidor');
            }
        }

        $this->at($day->setTime(11, 0));
        match ($dayIndex) {
            2, 8, 13 => $cash->addMovement($cashSession, CashMovement::TYPE_IN, 40, self::DEMO.'Reforço de notas e moedas para troco'),
            3 => $stock->manual($products['brahma'], 2, 'out', 'loss', self::DEMO.'Latas danificadas na conferência'),
            10 => $stock->manual($products['gelo'], 1, 'out', 'loss', self::DEMO.'Embalagem rompida no freezer'),
            default => null,
        };

        foreach ($baskets as $index => $basket) {
            $time = $day->setTime(12, ($index + $dayIndex) % 7)->addMinutes(intdiv(550 * $index, count($baskets) - 1));
            $client = ($dayIndex + $index) % 3 === 1 ? $clients[($index * 3 + $dayIndex) % count($clients)] : null;
            $this->recordSale($time, $dayIndex, $index, $operator, $products, $basket, $client);
        }

        $this->at($day->setTime(21, 40));
        $withdrawal = floor(max(0, $cash->expectedCash($cashSession) - 100) / 20) * 20;
        if ($withdrawal > 0) {
            $cash->addMovement($cashSession, CashMovement::TYPE_OUT, $withdrawal, self::DEMO.'Sangria para o cofre');
        }
        $this->at($day->setTime(22, 0));
        $cash->close($cashSession, $cash->expectedCash($cashSession), self::DEMO.'Conferência do caixa no fim do expediente.');

        return count($baskets);
    }

    private function baskets(CarbonImmutable $day, int $dayIndex): array
    {
        $count = match ($day->dayOfWeekIso) {
            1, 2 => 8,
            3, 4 => 10,
            5 => 14,
            6 => 18,
            7 => 12,
        };

        $baskets = [];
        for ($index = 0; $index < $count; $index++) {
            $options = $day->dayOfWeekIso >= 5 && $index >= 4 && $index % 3 !== 0
                ? self::WEEKEND_BASKETS
                : self::BASKETS;
            $baskets[] = $options[($dayIndex + $index) % count($options)];
        }
        if ($dayIndex === 8) {
            $baskets[0] = ['coca' => 2, 'doritos' => 1];
        }

        return $baskets;
    }

    private function recordSale(CarbonImmutable $time, int $dayIndex, int $index, User $operator, array $products, array $basket, ?Client $client): void
    {
        $this->at($time);
        $sale = app(SaleDraftService::class)->create($operator->id);
        if ($client !== null) {
            $sale->update(['client_id' => $client->id]);
        }

        $items = app(SaleItemService::class);
        $pricing = app(ProductPricingService::class);
        $totalCents = 0;
        foreach ($basket as $key => $quantity) {
            $item = $items->add($sale, $products[$key]->id, $quantity);
            $totalCents += $pricing->cents($item->total_price);
        }

        $method = ['pix', 'card', 'pix', 'cash', 'pix', 'card', 'cash'][($dayIndex + $index) % 7];
        $payment = ['method' => $method, 'amount' => $totalCents / 100, 'notes' => self::DEMO.'Venda no balcão'];
        if ($method === 'cash') {
            $payment['amount_tendered'] = ceil($totalCents / 500) * 5;
        }
        app(ConfirmSaleWithPaymentService::class)->confirm($sale, [$payment]);

        if ($index === 0 && in_array($dayIndex, [4, 12], true)) {
            $this->at($time->addMinutes(3));
            app(CancelSaleService::class)->cancel($sale, self::DEMO.'Cliente desistiu da compra no balcão.');
        }
        if ($index === 0 && $dayIndex === 8) {
            $this->at($time->addMinutes(7));
            $item = $sale->items()->where('product_id', $products['coca']->id)->sole();
            app(ReturnSaleItemsService::class)->returnItems(
                $sale,
                [['sale_item_id' => $item->id, 'quantity' => 1]],
                SaleReturn::DESTINATION_RESTOCK,
                self::DEMO.'Uma garrafa fechada devolvida ao balcão.',
                ['method' => $method, 'amount' => $item->unit_price],
            );
        }
    }

    private function at(CarbonImmutable $time): void
    {
        Date::setTestNow($time->setTimezone(config('app.timezone')));
    }
}
