<?php

namespace App\Filament\Central\Pages;

use App\Models\CentralAdmin;
use App\Tenancy\CentralQueueHealth;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class StoreQueue extends Page
{
    protected static ?string $slug = 'fila-de-lojas';

    protected static ?string $title = 'Fila de lojas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected string $view = 'filament.central.pages.store-queue';

    public static function canAccess(): bool
    {
        return Filament::auth()->user() instanceof CentralAdmin && ! tenancy()->initialized;
    }

    protected function getViewData(): array
    {
        return ['queue' => app(CentralQueueHealth::class)->snapshot()];
    }
}
