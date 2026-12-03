@php
    use Filament\Support\Icons\Heroicon;
    use Illuminate\Support\Number;

    $money = fn (int $cents) => Number::currency($cents / 100, in: 'BRL', locale: 'pt_BR');
    $count = fn (int $value) => Number::format($value, locale: 'pt_BR');
    $hasTotals = $report['stores'] === [] || $report['unavailable'] < count($report['stores']);
@endphp

@push('styles')
    <style>
        .central-period-form { display: flex; flex-wrap: wrap; align-items: end; gap: .75rem; }
        .central-period-form label { display: block; margin-bottom: .375rem; font-size: .875rem; font-weight: 600; }
        .central-period-input { min-width: 12rem; }
        .central-period-error { margin-top: .5rem; }
        .central-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 17rem), 1fr)); gap: 1rem; }
        .central-report-table { overflow-x: auto; }
        .central-report-table th, .central-report-table td { padding: .75rem 1rem; white-space: nowrap; }
        .central-report-table :is(th, td):first-child { text-align: start; white-space: normal; }
        .central-report-table :is(th, td):not(:first-child) { text-align: end; }
        .central-store-slug { display: block; font-size: .75rem; font-weight: 400; }
    </style>
@endpush

<x-filament-panels::page>
    <x-filament::section>
        <form wire:submit="applyMonth" class="central-period-form">
            <div class="central-period-input">
                <label for="central-report-month">Mês de referência</label>
                <x-filament::input.wrapper :valid="! $errors->has('month')">
                    <x-filament::input
                        id="central-report-month"
                        type="month"
                        wire:model="month"
                        :max="now(config('app.business_timezone'))->format('Y-m')"
                        aria-describedby="{{ $errors->has('month') ? 'central-report-month-error' : '' }}"
                        required
                    />
                </x-filament::input.wrapper>
            </div>
            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="applyMonth">
                Aplicar filtro
            </x-filament::button>
        </form>

        @error('month')
            <p class="central-period-error" id="central-report-month-error" role="alert">
                <x-filament::badge color="danger">{{ $message }}</x-filament::badge>
            </p>
        @enderror
    </x-filament::section>

    @if ($report['unavailable'] > 0)
        <x-filament::section>
            <p role="status">
                @if ($hasTotals)
                    {{ $report['unavailable'] }} {{ $report['unavailable'] === 1 ? 'loja está indisponível' : 'lojas estão indisponíveis' }}. Os totais cobrem as lojas consultadas.
                @else
                    Os dados das lojas estão indisponíveis. Aplique o filtro novamente para tentar outra vez.
                @endif
            </p>
        </x-filament::section>
    @endif

    <div class="central-kpis" aria-label="Totais de {{ $report['month'] }}">
        @foreach ([
            ['Faturamento bruto', $money($report['total']['gross']), Heroicon::OutlinedBanknotes, 'Pela data da confirmação da venda'],
            ['Líquido recebido', $money($report['total']['net']), Heroicon::OutlinedWallet, 'Recebimentos menos estornos do mês'],
            ['Vendas confirmadas', $count($report['total']['sales']), Heroicon::OutlinedShoppingBag, 'Inclui confirmações de vendas depois canceladas'],
        ] as [$label, $value, $icon, $description])
            <div class="fi-wi-stats-overview-stat">
                <div class="fi-wi-stats-overview-stat-content">
                    <div class="fi-wi-stats-overview-stat-label-ctn">
                        <x-filament::icon :icon="$icon" class="fi-size-md" />
                        <span class="fi-wi-stats-overview-stat-label">{{ $label }}</span>
                    </div>
                    <div class="fi-wi-stats-overview-stat-value">{{ $hasTotals ? $value : '—' }}</div>
                    <div class="fi-wi-stats-overview-stat-description">{{ $description }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <x-filament::section>
        <x-slot name="heading">Resultado por loja</x-slot>
        <x-slot name="description">{{ $report['month'] }} · Ordenado pelo líquido recebido</x-slot>

        @if ($report['stores'] === [])
            <p>Nenhuma loja provisionada para consultar.</p>
        @else
            <div class="central-report-table">
                <table class="fi-ta-table" aria-label="Resultado por loja em {{ $report['month'] }}">
                    <thead>
                        <tr>
                            <th scope="col">Loja</th>
                            <th scope="col">Vendas confirmadas</th>
                            <th scope="col">Faturamento bruto</th>
                            <th scope="col">Recebimentos</th>
                            <th scope="col">Estornos</th>
                            <th scope="col">Líquido recebido</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['stores'] as $store)
                            <tr class="fi-ta-row" wire:key="central-store-{{ $store['id'] }}">
                                <th scope="row">
                                    {{ $store['name'] }}
                                    <span class="central-store-slug">{{ $store['slug'] }}</span>
                                </th>
                                @if ($metrics = $store['metrics'])
                                    <td>{{ $count($metrics['sales']) }}</td>
                                    <td>{{ $money($metrics['gross']) }}</td>
                                    <td>{{ $money($metrics['received']) }}</td>
                                    <td>{{ $money($metrics['refunded']) }}</td>
                                    <td><strong>{{ $money($metrics['net']) }}</strong></td>
                                @else
                                    <td colspan="5"><x-filament::badge color="warning">Dados indisponíveis</x-filament::badge></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
