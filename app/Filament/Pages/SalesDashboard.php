<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\Product;
use App\Models\SaleItem;
use App\Services\Reports\SalesActivityService;
use App\Services\Reports\StorefrontProductReport;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class SalesDashboard extends Page
{
    private const PERIOD_DAYS = 12;

    protected static ?string $title = 'Dashboard de Vendas';
    protected static ?string $navigationLabel = 'Dashboard de Vendas';
    protected static string|null|\BackedEnum $navigationIcon = Heroicon::OutlinedPresentationChartLine;
    protected static string|null|\UnitEnum $navigationGroup = 'Relatórios';

    protected string $view = 'filament.pages.sales-dashboard';

    public array $dashboard = [];

    public function mount(): void
    {
        $this->dashboard = $this->buildDashboard();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view-reports') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->can('view-reports') ?? false;
    }

    private function buildDashboard(): array
    {
        $activity = app(SalesActivityService::class);
        $today = $activity->today();
        $start = $today->subDays(self::PERIOD_DAYS - 1);
        $confirmed = $activity->confirmedSales($start, $today);
        $items = SaleItem::query()->whereIn('sale_id', (clone $confirmed)->select('sales.id'));
        $productsTotal = Product::query()->count();

        [$topProductLabels, $topProductValues] = $this->topProducts($items);
        [$categoryLabels, $categoryValues] = $this->categoryDistribution($items);

        $lowStockCount = Product::query()
            ->whereColumn('stock', '<=', 'min_stock')
            ->count();
        $highStockCount = max($productsTotal - $lowStockCount, 0);

        $lowStockList = Product::query()
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(4)
            ->get(['id', 'name', 'stock', 'min_stock'])
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'stock' => (int) $product->stock,
                'min_stock' => (int) $product->min_stock,
            ])
            ->all();

        $highStockList = Product::query()
            ->whereColumn('stock', '>', 'min_stock')
            ->orderByDesc('stock')
            ->limit(4)
            ->get(['id', 'name', 'stock'])
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'stock' => (int) $product->stock,
            ])
            ->all();

        return [
            'meta' => [
                'updated_at' => now(config('app.business_timezone'))->format('d/m/Y H:i'),
                'period_days' => self::PERIOD_DAYS,
            ],
            'kpis' => [
                'sales' => $activity->salesTotals($confirmed),
                'payments' => $activity->paymentTotals($activity->payments($start, $today)),
                'products_total' => $productsTotal,
            ],
            'charts' => [
                'sales' => $activity->paymentTrend($today, self::PERIOD_DAYS),
                'top_products' => [
                    'labels' => $topProductLabels,
                    'values' => $topProductValues,
                ],
                'categories' => [
                    'labels' => $categoryLabels,
                    'values' => $categoryValues,
                ],
                'stock' => [
                    'labels' => ['Estoque alto', 'Estoque baixo'],
                    'values' => [$highStockCount, $lowStockCount],
                ],
            ],
            'products' => $this->productInsights($items),
            'storefront' => app(StorefrontProductReport::class)->rankings($start, $today),
            'stock' => [
                'low' => $lowStockList,
                'high' => $highStockList,
            ],
        ];
    }

    private function topProducts(Builder $items): array
    {
        $rows = (clone $items)
            ->selectRaw('product_id, SUM(quantity) AS qty')
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->limit(6)
            ->with('product:id,name')
            ->get();

        $labels = [];
        $values = [];

        foreach ($rows as $row) {
            $labels[] = $row->product?->name ?? ('Produto #' . $row->product_id);
            $values[] = (int) $row->qty;
        }

        return [$labels, $values];
    }

    private function categoryDistribution(Builder $items): array
    {
        $rows = (clone $items)
            ->selectRaw('products.category_id, SUM(sale_items.total_price) AS total')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->groupBy('products.category_id')
            ->orderByDesc('total')
            ->get();

        $categoryMap = Category::query()
            ->whereIn('id', $rows->pluck('category_id')->filter())
            ->pluck('name', 'id');

        $labels = [];
        $values = [];

        foreach ($rows as $row) {
            $labels[] = $row->category_id
                ? ($categoryMap[$row->category_id] ?? 'Sem categoria')
                : 'Sem categoria';
            $values[] = (float) $row->total;
        }

        return [$labels, $values];
    }

    private function productInsights(Builder $items): array
    {
        $mostSoldRow = (clone $items)
            ->selectRaw('product_id, SUM(quantity) AS qty')
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->with('product:id,name')
            ->first();

        $featuredRow = (clone $items)
            ->selectRaw('product_id, SUM(total_price) AS total')
            ->groupBy('product_id')
            ->orderByDesc('total')
            ->with('product:id,name')
            ->first();

        $mostExpensive = Product::query()->orderByDesc('price')->first();
        $cheapest = Product::query()->orderBy('price')->first();

        return [
            'most_sold' => [
                'name' => $mostSoldRow?->product?->name ?? '—',
                'value' => (int) ($mostSoldRow?->qty ?? 0),
            ],
            'most_expensive' => [
                'name' => $mostExpensive?->name ?? '—',
                'value' => (float) ($mostExpensive?->price ?? 0),
            ],
            'cheapest' => [
                'name' => $cheapest?->name ?? '—',
                'value' => (float) ($cheapest?->price ?? 0),
            ],
            'featured' => [
                'name' => $featuredRow?->product?->name ?? '—',
                'value' => (float) ($featuredRow?->total ?? 0),
            ],
        ];
    }

}
