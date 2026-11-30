<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoCustomerCouponsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DemoCustomerCouponsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_shopper_and_coupons(): void
    {
        Role::findOrCreate('Cliente', 'web');
        $this->seed(DemoCustomerCouponsSeeder::class);

        $user = User::query()->where('email', DemoCustomerCouponsSeeder::EMAIL)->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check(DemoCustomerCouponsSeeder::PASSWORD, $user->password));
        $this->assertSame(DemoCustomerCouponsSeeder::CPF, $user->client->cpf);
        $this->assertSame(DemoCustomerCouponsSeeder::PHONE, $user->client->phone);
        $this->assertDatabaseHas('coupons', ['code' => 'BEMVINDO10']);
        $this->assertDatabaseHas('coupons', ['code' => 'PRIMEIRA5']);
    }
}
