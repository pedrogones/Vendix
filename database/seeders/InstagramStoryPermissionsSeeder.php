<?php

namespace Database\Seeders;

use App\Services\Instagram\InstagramStoryService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class InstagramStoryPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('Admin', 'web')->givePermissionTo(
            Permission::findOrCreate(InstagramStoryService::PERMISSION, 'web'),
        );
    }
}
