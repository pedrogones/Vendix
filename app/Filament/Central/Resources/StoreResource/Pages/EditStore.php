<?php

namespace App\Filament\Central\Resources\StoreResource\Pages;

use App\Filament\Central\Resources\StoreResource;
use App\Tenancy\StoreManager;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditStore extends EditRecord
{
    protected static string $resource = StoreResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(StoreManager::class)->updateDetails($record, $data);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['data.name' => 'A loja está sendo provisionada. Tente editar após a conclusão.']);
        }
    }
}
