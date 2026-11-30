<?php

namespace Database\Seeders;

use App\Services\Storefront\StoreSettingsService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class StoreSettingsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('Admin', 'web')->givePermissionTo(
            Permission::findOrCreate(StoreSettingsService::PERMISSION, 'web'),
        );
    }
}
