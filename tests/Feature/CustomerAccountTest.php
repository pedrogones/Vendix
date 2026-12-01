<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_conta_is_not_admin(): void
    {
        Role::findOrCreate('Cliente', 'web');
        $user = User::factory()->create(['name' => 'Cliente Exemplo', 'email' => 'cliente@exemplo.com']);
        $user->assignRole('Cliente');
        Client::query()->create([
            'user_id' => $user->id,
            'cpf' => '12426722495',
            'email' => $user->email,
            'phone' => '83991643401',
            'status' => true,
        ]);

        $this->actingAs($user);
        $this->get(route('portal.account'))
            ->assertOk()
            ->assertSee('Cliente Exemplo')
            ->assertSee('124.267.224-95')
            ->assertSee('Sair');

        $html = $this->get(route('vitrine.preview'))->assertOk()->getContent();
        $this->assertStringContainsString(route('portal.account'), $html);
        $this->assertStringNotContainsString('href="'.url('/admin').'"', $html);
    }

    public function test_staff_conta_stays_on_the_storefront(): void
    {
        Permission::findOrCreate('view-dashboard', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo('view-dashboard');
        $this->actingAs($user);

        $html = $this->get(route('vitrine.preview'))->assertOk()->getContent();
        $this->assertStringContainsString(route('portal.account'), $html);
        $this->assertStringNotContainsString('href="'.url('/admin').'"', $html);
    }
}
