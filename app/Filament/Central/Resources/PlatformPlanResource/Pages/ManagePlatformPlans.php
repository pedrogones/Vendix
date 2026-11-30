<?php

namespace App\Filament\Central\Resources\PlatformPlanResource\Pages;

use App\Filament\Central\Resources\PlatformPlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePlatformPlans extends ManageRecords
{
    protected static string $resource = PlatformPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
