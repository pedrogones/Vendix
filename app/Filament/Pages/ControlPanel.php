<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Reports\SalesActivityService;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ControlPanel extends Page
{
    protected static bool $isDiscovered = false;
    protected static string $routePath = '/';

    protected static ?string $title = 'Painel de Controle';
    protected static ?string $navigationLabel = 'Painel de Controle';
    protected static string|null|\BackedEnum $navigationIcon = Heroicon::OutlinedHome;
    protected static string|null|\UnitEnum $navigationGroup = 'Painel';
    protected static ?int $navigationSort = -2;

    protected string $view = 'filament.pages.control-panel';

//    public static function canAccess(): bool
//    {
//        return auth()->user()?->can('view-dashboard') ?? false;
//    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->can('view-dashboard') ?? false;
    }

    protected function getViewData(): array
    {
        return [
            'data' => $this->buildData(),
            'urls' => [
                'start_sale' => StartSale::getUrl(),
                'products' => ProductResource::getUrl('index'),
                'stock' => StockMovementResource::getUrl('index'),
                'report' => SalesReport::getUrl(),
            ],
        ];
    }

    private function buildData(): array
    {
        $activity = app(SalesActivityService::class);
        $today = $activity->today();
        $todaySales = $activity->salesTotals($activity->confirmedSales($today, $today));
        $todayPayments = $activity->paymentTotals($activity->payments($today, $today));
        $monthPayments = $activity->paymentTotals(
            $activity->payments($today->startOfMonth(), $today)
        );

        $productsTotal = (int) Product::query()->count();
        $lowStockCount = (int) Product::query()
            ->whereColumn('stock', '<=', 'min_stock')
            ->count();

        $lowStock = Product::query()
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(5)
            ->get(['id', 'name', 'stock', 'min_stock'])
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'stock' => (int) $product->stock,
                'min_stock' => (int) $product->min_stock,
            ])
            ->all();

        $recentSales = $activity->confirmedSales()
            ->with(['client', 'user'])
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Sale $sale) => [
                'id' => $sale->id,
                'total' => (float) $sale->total,
                'confirmed_at' => $sale->confirmed_at->timezone(config('app.business_timezone'))->format('d/m H:i'),
                'client' => $sale->client?->cpf ?? 'Sem CPF',
                'user' => $sale->user?->name ?? '—',
                'status' => $sale->status,
            ])
            ->all();

        return [
            'kpis' => [
                'today_sales' => $todaySales,
                'today_payments' => $todayPayments,
                'month_payments' => $monthPayments,
                'products_total' => $productsTotal,
                'low_stock' => $lowStockCount,
            ],
            'trend' => $activity->paymentTrend($today, 7),
            'low_stock' => $lowStock,
            'recent_sales' => $recentSales,
            'meta' => [
                'updated_at' => now(config('app.business_timezone'))->format('d/m/Y H:i'),
            ],
        ];
    }

}

