<?php

namespace Database\Seeders;

use App\Services\StoreAssistant\StoreAssistant;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class StoreAssistantPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('Admin', 'web')->givePermissionTo(
            Permission::findOrCreate(StoreAssistant::PERMISSION, 'web'),
        );
    }
}
