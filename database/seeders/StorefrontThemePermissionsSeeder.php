<?php

namespace Database\Seeders;

use App\Services\Storefront\StorefrontThemeService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class StorefrontThemePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('Admin', 'web')->givePermissionTo(
            Permission::findOrCreate(StorefrontThemeService::PERMISSION, 'web'),
        );
    }
}
