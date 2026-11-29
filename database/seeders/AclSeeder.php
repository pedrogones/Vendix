<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AclSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StoreRolesSeeder::class);


        $adminUser = User::updateOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('123'),
            ]
        );
        $adminUser->assignRole('Admin');
    }
}
