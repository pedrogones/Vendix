<?php

namespace App\Filament\Central\Resources\CentralAdminResource\Pages;

use App\Filament\Central\Resources\CentralAdminResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCentralAdmins extends ManageRecords
{
    protected static string $resource = CentralAdminResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo administrador')
                ->modalDescription('A conta terá acesso às lojas, aos relatórios e à gestão de administradores da Central.'),
        ];
    }
}
