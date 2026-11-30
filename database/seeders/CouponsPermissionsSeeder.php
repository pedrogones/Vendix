<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CouponsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::findOrCreate('Admin', 'web');
        foreach (['view-coupons', 'view-any-coupons', 'create-coupons', 'edit-coupons', 'delete-coupons'] as $name) {
            $admin->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
