<?php

namespace App\Services\Reports;

use App\Models\Sale;
use App\Models\SalePayment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class SalesActivityService
{
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::today(config('app.business_timezone'));
    }

    public function inPeriod(Builder $query, string $column, ?CarbonImmutable $start, ?CarbonImmutable $end): Builder
    {
        return $query
            ->when($start, fn (Builder $query) => $query->where($column, '>=', $this->dayStart($start)))
            ->when($end, fn (Builder $query) => $query->where($column, '<', $this->dayStart($end->addDay())));
    }

    public function confirmedSales(?CarbonImmutable $start = null, ?CarbonImmutable $end = null, ?string $connection = null): Builder
    {
        return $this->inPeriod(Sale::on($connection)->whereNotNull('confirmed_at'), 'confirmed_at', $start, $end);
    }

    public function salesTotals(Builder $sales): array
    {
        $row = (clone $sales)->toBase()->selectRaw('COUNT(*) AS count, COALESCE(SUM(total), 0) AS total')->first();
        $count = (int) $row->count;
        $total = (float) $row->total;

        return ['count' => $count, 'total' => $total, 'ticket' => $count > 0 ? $total / $count : 0.0];
    }

    public function payments(?CarbonImmutable $start = null, ?CarbonImmutable $end = null, ?string $connection = null): Builder
    {
        // O lançamento de importação foi datado no dia da migração, sem registrar o dia do recebimento.
        $query = SalePayment::on($connection)->where(fn (Builder $query) => $query
            ->whereNull('notes')->orWhere('notes', '!=', SalePayment::LEGACY_IMPORT_NOTE));

        return $this->inPeriod($query, 'created_at', $start, $end);
    }

    public function paymentTotals(Builder $payments): array
    {
        return $this->formatPaymentTotals($this->paymentTotalsQuery($payments)->first());
    }

    public function paymentTrend(CarbonImmutable $end, int $numberOfDays): array
    {
        $start = $end->subDays($numberOfDays - 1);
        $days = [];
        $bindings = [];

        for ($day = $start; $day <= $end; $day = $day->addDay()) {
            $days[$day->toDateString()] = $day->format('d/m');
            $bindings[] = $this->dayStart($day->addDay());
            $bindings[] = $day->toDateString();
        }

        $case = str_repeat(' WHEN created_at < ? THEN ?', count($days));
        $rows = $this->paymentTotalsQuery($this->payments($start, $end))
            ->selectRaw('CASE'.$case.' END AS payment_day', $bindings)
            ->groupBy('payment_day')
            ->get()
            ->keyBy('payment_day');

        $trend = ['labels' => array_values($days), 'received' => [], 'refunded' => [], 'net' => []];

        foreach (array_keys($days) as $date) {
            foreach ($this->formatPaymentTotals($rows->get($date)) as $key => $total) {
                $trend[$key][] = $total;
            }
        }

        return $trend;
    }

    private function paymentTotalsQuery(Builder $payments): QueryBuilder
    {
        return (clone $payments)->toBase()->selectRaw(
            'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) AS received,
            COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) AS refunded',
            ['payment', 'refund'],
        );
    }

    private function formatPaymentTotals(?object $row): array
    {
        $received = (float) ($row->received ?? 0);
        $refunded = (float) ($row->refunded ?? 0);

        return ['received' => $received, 'refunded' => $refunded, 'net' => round($received - $refunded, 2)];
    }

    private function dayStart(CarbonImmutable $day): string
    {
        return $day->startOfDay()->setTimezone(config('app.timezone'))->toDateTimeString();
    }
}
