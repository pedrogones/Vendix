<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class OperatorPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $operator = Role::findOrCreate('Operador', 'web');
        foreach ([
            'view-dashboard', 'create-sales', 'view-sales', 'view-any-sales', 'cancel-sales',
            'view-cash-register', 'open-cash', 'close-cash',
            'view-chat-orders', 'manage-chat-orders', 'view-reports',
        ] as $name) {
            $operator->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
