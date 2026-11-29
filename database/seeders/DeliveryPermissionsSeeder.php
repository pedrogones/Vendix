<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DeliveryPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::findOrCreate('Admin', 'web');
        foreach ([
            'view-delivery-parameters', 'view-any-delivery-parameters', 'create-delivery-parameters',
            'edit-delivery-parameters', 'delete-delivery-parameters',
            'view-delivery-zones', 'view-any-delivery-zones', 'create-delivery-zones', 'edit-delivery-zones',
        ] as $name) {
            $admin->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
