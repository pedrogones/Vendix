<?php

namespace App\Filament\Central\Resources\StoreOwnerResource\Pages;

use App\Filament\Central\Resources\StoreOwnerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageStoreOwners extends ManageRecords
{
    protected static string $resource = StoreOwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Novo proprietário')];
    }
}
