<?php

namespace App\Services\Reports;

use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class SalesReportService
{
    public const STATUS_LABELS = [
        'draft' => 'Rascunho',
        'confirmed' => 'Confirmada',
        'canceled' => 'Cancelada',
    ];

    public const PAYMENT_STATUS_LABELS = Sale::PAYMENT_STATUS_LABELS;

    public function __construct(private SalesActivityService $activity) {}

    public function build(array $filters, int $perPage = 15, bool $export = false): array
    {
        $filters = $this->normalizeFilters($filters);
        $start = $filters['start_date'];
        $end = $filters['end_date'];

        $confirmed = $this->activity->confirmedSales($start, $end);
        $this->applyFilters($confirmed, $filters);
        $salesTotals = $this->activity->salesTotals($confirmed);

        $itemsQuery = SaleItem::query()
            ->whereIn('sale_id', (clone $confirmed)->select('sales.id'));

        $sales = clone $confirmed;
        $orderColumn = 'confirmed_at';
        if ($filters['status'] === 'draft') {
            $sales = $this->activity->inPeriod(Sale::query(), 'created_at', $start, $end);
            $this->applyFilters($sales, $filters);
            $orderColumn = 'created_at';
        }

        $matchingSales = Sale::withTrashed()->select('sales.id');
        $this->applyFilters($matchingSales, $filters);
        $payments = $this->activity->payments($start, $end)->whereIn('sale_id', $matchingSales);
        $paymentTotals = $this->activity->paymentTotals($payments);

        return [
            'filters' => $filters,
            'sales' => $sales->with(['client', 'user'])->withSum('items', 'quantity')
                ->orderByDesc($orderColumn)->orderByDesc('id')
                ->paginate($perPage, ['*'], 'page', $export ? 1 : null),
            'payments' => $payments->orderByDesc('created_at')->orderByDesc('id')
                ->paginate($perPage, ['*'], 'paymentsPage', $export ? 1 : null),
            'totals' => [
                ...$paymentTotals,
                'sales' => $salesTotals['count'],
                'confirmed_total' => $salesTotals['total'],
                'items' => (int) $itemsQuery->sum('quantity'),
                'discount' => (float) $itemsQuery->sum('discount'),
                'revenue' => $paymentTotals['net'],
                'ticket_medio' => $salesTotals['ticket'],
            ],
            'status_labels' => self::STATUS_LABELS,
            'payment_status_labels' => self::PAYMENT_STATUS_LABELS,
        ];
    }

    private function normalizeFilters(array $filters): array
    {
        $defaults = [
            'start_date' => null,
            'end_date' => null,
            'status' => null,
            'payment_status' => null,
            'user_id' => null,
            'client_id' => null,
            'min_total' => null,
            'max_total' => null,
        ];

        $filters = array_merge($defaults, $filters);

        $filters['start_date'] = $this->parseDate($filters['start_date']);
        $filters['end_date'] = $this->parseDate($filters['end_date']);
        $filters['status'] = $filters['status'] ?: null;
        $filters['payment_status'] = $filters['payment_status'] ?: null;

        return $filters;
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        if ($filters['payment_status']) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if ($filters['user_id']) {
            $query->where('user_id', $filters['user_id']);
        }

        if ($filters['client_id']) {
            $query->where('client_id', $filters['client_id']);
        }

        if (filled($filters['min_total'])) {
            $query->where('total', '>=', (float) $filters['min_total']);
        }

        if (filled($filters['max_total'])) {
            $query->where('total', '<=', (float) $filters['max_total']);
        }
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            $value = $value->toDateString();
        }

        return CarbonImmutable::parse($value, config('app.business_timezone'))->startOfDay();
    }
}
