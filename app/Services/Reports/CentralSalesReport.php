<?php

namespace App\Services\Reports;

use App\Models\Store;
use App\Services\Products\ProductPricingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use PDOException;

class CentralSalesReport
{
    private const CONNECTION = 'central_sales_report';

    public function __construct(
        private readonly SalesActivityService $activity,
        private readonly ProductPricingService $pricing,
    ) {}

    public function forMonth(CarbonImmutable $month): array
    {
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $stores = Store::query()
            ->whereIn('status', [Store::ACTIVE, Store::SUSPENDED])
            ->orderBy('name')
            ->get()
            ->map(fn (Store $store) => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'metrics' => $this->storeMetrics($store, $start, $end),
            ]);

        $available = $stores->whereNotNull('metrics');

        return [
            'month' => $start->locale('pt_BR')->translatedFormat('F \\d\\e Y'),
            'total' => [
                'gross' => $available->sum('metrics.gross'),
                'net' => $available->sum('metrics.net'),
                'sales' => $available->sum('metrics.sales'),
            ],
            'unavailable' => $stores->count() - $available->count(),
            'stores' => $stores->sortByDesc(fn (array $store) => $store['metrics']['net'] ?? PHP_INT_MIN)->values()->all(),
        ];
    }

    private function storeMetrics(Store $store, CarbonImmutable $start, CarbonImmutable $end): ?array
    {
        $configKey = 'database.connections.'.self::CONNECTION;

        try {
            // Uma conexão explícita mantém a autenticação e a sessão no contexto central.
            config([$configKey => $store->database()->connection()]);

            $sales = $this->activity->salesTotals($this->activity->confirmedSales($start, $end, self::CONNECTION));
            $payments = $this->activity->paymentTotals($this->activity->payments($start, $end, self::CONNECTION));

            $received = $this->pricing->cents($payments['received']);
            $refunded = $this->pricing->cents($payments['refunded']);

            return [
                'gross' => $this->pricing->cents($sales['total']),
                'sales' => $sales['count'],
                'received' => $received,
                'refunded' => $refunded,
                'net' => $received - $refunded,
            ];
        } catch (PDOException $exception) {
            report($exception);

            return null;
        } finally {
            DB::purge(self::CONNECTION);
            config([$configKey => null]);
        }
    }
}
