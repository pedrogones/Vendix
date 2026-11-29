<?php

namespace App\Filament\Resources\DeliveryParameters\Pages;

use App\Filament\Resources\DeliveryParameters\DeliveryParameterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDeliveryParameters extends ManageRecords
{
    protected static string $resource = DeliveryParameterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->visible(fn () => auth()->user()->can('create-delivery-parameters')),
        ];
    }
}
