<?php

namespace App\Filament\Central\Resources\StoreResource\Pages;

use App\Filament\Central\Resources\StoreResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStores extends ListRecords
{
    protected static string $resource = StoreResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
