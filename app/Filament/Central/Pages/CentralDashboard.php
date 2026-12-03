<?php

namespace App\Filament\Central\Pages;

use App\Models\CentralAdmin;
use App\Services\Reports\CentralSalesReport;
use App\Services\Reports\SalesActivityService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Livewire\Attributes\Locked;

class CentralDashboard extends Dashboard
{
    protected static ?string $title = 'Dashboard';

    protected string $view = 'filament.central.pages.dashboard';

    public string $month = '';

    #[Locked]
    public array $report = [];

    public static function canAccess(): bool
    {
        return Filament::auth()->user() instanceof CentralAdmin && ! tenancy()->initialized;
    }

    public function mount(): void
    {
        $this->month = app(SalesActivityService::class)->today()->format('Y-m');
        $this->applyMonth();
    }

    public function applyMonth(): void
    {
        abort_unless(static::canAccess(), 403);

        $currentMonth = app(SalesActivityService::class)->today()->format('Y-m');
        $this->validate(['month' => ['required', 'date_format:Y-m', 'before_or_equal:'.$currentMonth]], [
            'month.required' => 'Selecione o mês de referência.',
            'month.date_format' => 'Informe um mês válido no formato AAAA-MM.',
            'month.before_or_equal' => 'Escolha o mês atual ou um mês anterior.',
        ]);

        $month = CarbonImmutable::createFromFormat('!Y-m', $this->month, config('app.business_timezone'));
        $this->report = app(CentralSalesReport::class)->forMonth($month);
    }
}
