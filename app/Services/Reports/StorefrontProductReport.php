<?php

namespace App\Services\Reports;

use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StorefrontProductReport
{
    public function __construct(private readonly SalesActivityService $sales) {}

    public function rankings(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $activity = DB::table('storefront_product_metrics')
            ->whereBetween('day', [$start->toDateString(), $end->toDateString()]);

        $purchases = $this->sales->confirmedSales($start, $end)
            ->paidPurchases()
            ->where('origin', 'chatbot')
            ->select('sales.id');

        $units = DB::table('sale_items')->whereIn('sale_id', $purchases)
            ->select('product_id', 'quantity')
            ->unionAll(DB::table('sale_return_items')
                ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                ->whereIn('sale_returns.sale_id', $purchases)
                ->selectRaw('sale_return_items.product_id, -1.0 * sale_return_items.quantity AS quantity'))
            ->unionAll(DB::table('sale_exchange_items')
                ->join('sale_exchanges', 'sale_exchanges.id', '=', 'sale_exchange_items.sale_exchange_id')
                ->whereIn('sale_exchanges.sale_id', $purchases)
                ->select('sale_exchange_items.product_id', 'sale_exchange_items.quantity'));

        return [
            'views' => $this->topProducts(clone $activity, 'detail_views'),
            'cart' => $this->topProducts($activity, 'cart_additions'),
            'purchases' => $this->topProducts(DB::query()->fromSub($units, 'purchase_units'), 'quantity'),
        ];
    }

    private function topProducts(Builder $query, string $counter): array
    {
        $totals = $query->select('product_id')
            ->selectRaw("SUM({$counter}) AS total")
            ->groupBy('product_id')
            ->havingRaw("SUM({$counter}) > 0");

        return DB::query()->fromSub($totals, 'totals')
            ->join('products', 'products.id', '=', 'totals.product_id')
            ->orderByDesc('totals.total')
            ->orderBy('products.name')
            ->orderBy('products.id')
            ->limit(6)
            ->get(['products.name', 'totals.total'])
            ->map(fn (object $row): array => ['name' => $row->name, 'total' => (int) $row->total])
            ->all();
    }
}
