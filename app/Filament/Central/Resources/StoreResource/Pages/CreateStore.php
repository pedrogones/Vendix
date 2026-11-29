<?php

namespace App\Filament\Central\Resources\StoreResource\Pages;

use App\Filament\Central\Resources\StoreResource;
use App\Jobs\PrepareStore;
use App\Tenancy\StoreManager;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStore extends CreateRecord
{
    protected static string $resource = StoreResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $store = app(StoreManager::class)->register($data);
        PrepareStore::dispatch($store->id)->onConnection('database')->afterCommit();

        return $store;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Loja cadastrada. O provisionamento está na fila.';
    }
}
