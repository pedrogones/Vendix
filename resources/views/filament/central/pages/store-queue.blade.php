@php
    use Carbon\CarbonImmutable;
    use Filament\Support\Icons\Heroicon;

    $timezone = config('app.business_timezone', 'America/Sao_Paulo');
    $formatSignal = fn ($timestamp) => $timestamp === null
        ? 'Ainda sem registro'
        : CarbonImmutable::createFromTimestamp((int) $timestamp, 'UTC')->timezone($timezone)->format('d/m/Y H:i:s');
@endphp

<x-filament-panels::page>
    @once
        <style>
            .central-store-queue { display: grid; gap: 1.25rem; min-width: 0; }
            .central-store-queue__status { display: grid; gap: .625rem; }
            .central-store-queue__signals,
            .central-store-queue__totals { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr)); gap: 1rem; }
            .central-store-queue__signals dt,
            .central-store-queue__totals dt { font-size: .875rem; }
            .central-store-queue__totals dd { font-size: 1.5rem; font-weight: 700; }
            .central-store-queue__failures { display: grid; gap: .75rem; }
            .central-store-queue__failures li { padding: .75rem 0; border-bottom: 1px solid color-mix(in srgb, currentColor 12%, transparent); }
            .central-store-queue__failures time { display: block; margin-bottom: .25rem; font-size: .8125rem; font-variant-numeric: tabular-nums; }
        </style>
    @endonce

    <div class="central-store-queue" wire:poll.30s>
        <x-filament::section :icon="Heroicon::OutlinedArrowPath" icon-color="primary">
            <x-slot name="heading">Status do worker</x-slot>
            @if ($queue)
                <x-slot name="description">Fila {{ $queue['name'] }} · Atualização a cada 30 segundos</x-slot>
                <x-slot name="afterHeader">
                    <x-filament::badge :color="$queue['recent_signal'] ? 'success' : 'warning'">
                        {{ $queue['recent_signal'] ? 'Sinal recente' : 'Sem sinal recente' }}
                    </x-filament::badge>
                </x-slot>

                <div class="central-store-queue__status">
                    <dl class="central-store-queue__signals">
                        <div>
                            <dt>Último sinal do worker</dt>
                            <dd>{{ $formatSignal($queue['last_seen']) }}</dd>
                        </div>
                        <div>
                            <dt>Última tarefa de loja concluída</dt>
                            <dd>{{ $formatSignal($queue['last_completion']) }}</dd>
                        </div>
                    </dl>
                    @unless ($queue['recent_signal'])
                        <p>Confira o processo da fila no servidor se houver tarefas aguardando. Um job reservado pode estar em execução até o limite configurado.</p>
                    @endunless
                </div>
            @else
                <p>O banco da fila está indisponível para consulta.</p>
            @endif
        </x-filament::section>

        @if ($queue)
            <x-filament::section>
                <x-slot name="heading">Tarefas da fila</x-slot>
                <dl class="central-store-queue__totals">
                    <div><dt>Aguardando</dt><dd>{{ $queue['pending'] }}</dd></div>
                    <div><dt>Reservadas</dt><dd>{{ $queue['reserved'] }}</dd></div>
                    <div><dt>Agendadas</dt><dd>{{ $queue['delayed'] }}</dd></div>
                </dl>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Falhas recentes de lojas</x-slot>
                @if ($queue['failures'] === null)
                    <p>O histórico de falhas do Laravel está indisponível.</p>
                @else
                    <ul class="central-store-queue__failures">
                        @forelse ($queue['failures'] as $failure)
                            @php($time = CarbonImmutable::parse($failure['at'], config('app.timezone'))->timezone($timezone))
                            <li>
                                <time datetime="{{ $time->toIso8601String() }}">{{ $time->format('d/m/Y H:i:s') }}</time>
                                {{ $failure['reason'] }}
                            </li>
                        @empty
                            <li>Nenhuma falha definitiva registrada para as tarefas de lojas.</li>
                        @endforelse
                    </ul>
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
