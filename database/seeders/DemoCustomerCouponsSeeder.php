<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Cliente de demonstração da vitrine + cupons ativos da loja.
 *
 *   php artisan db:seed --class=DemoCustomerCouponsSeeder --force
 *
 * Com tenancy, rode no banco da loja (ou via PilotAzul/PilotRoxo).
 */
class DemoCustomerCouponsSeeder extends Seeder
{
    public const EMAIL = 'cliente@exemplo.com';

    public const CPF = '12426722495';

    public const PHONE = '83991643401';

    public const PASSWORD = '123123';

    public function run(): void
    {
        $this->seedCustomer();
        $this->seedCoupons();
    }

    private function seedCustomer(): void
    {
        $user = User::query()->firstOrNew(['email' => self::EMAIL]);
        $user->name = 'Cliente Exemplo';
        $user->password = self::PASSWORD;
        $user->save();

        if (class_exists(Role::class) && Role::query()->where('name', 'Cliente')->where('guard_name', 'web')->exists()) {
            $user->syncRoles(['Cliente']);
        }

        $client = Client::query()
            ->where('email', self::EMAIL)
            ->orWhere('cpf', self::CPF)
            ->first() ?? new Client();
        $client->fill([
            'user_id' => $user->id,
            'cpf' => self::CPF,
            'phone' => self::PHONE,
            'email' => self::EMAIL,
            'status' => true,
        ]);
        $client->save();

        $this->command?->info('DemoCustomerCouponsSeeder: cliente '.self::EMAIL.' (senha '.self::PASSWORD.').');
    }

    private function seedCoupons(): void
    {
        if (! Schema::hasTable('coupons')) {
            return;
        }

        foreach ([
            ['code' => 'BEMVINDO10', 'name' => 'Bem-vindo: 10% na primeira sacola', 'type' => Coupon::PERCENT, 'value' => 10, 'min_subtotal' => 25],
            ['code' => 'PRIMEIRA5', 'name' => 'R$ 5 na primeira compra', 'type' => Coupon::FIXED, 'value' => 5, 'min_subtotal' => 30],
            ['code' => 'SEXTOU15', 'name' => 'Sextou: 15% acima de R$ 50', 'type' => Coupon::PERCENT, 'value' => 15, 'min_subtotal' => 50],
            ['code' => 'GELADA10', 'name' => '10% na gelada', 'type' => Coupon::PERCENT, 'value' => 10, 'min_subtotal' => 30],
            ['code' => 'FARDO5', 'name' => 'R$ 5 no fardo', 'type' => Coupon::FIXED, 'value' => 5, 'min_subtotal' => 35],
        ] as $row) {
            Coupon::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'type' => $row['type'],
                    'value' => $row['value'],
                    'min_subtotal' => $row['min_subtotal'],
                    'is_active' => true,
                    'starts_at' => null,
                    'ends_at' => now()->addMonths(3),
                ]
            );
        }

        $this->command?->info('DemoCustomerCouponsSeeder: cupons BEMVINDO10, PRIMEIRA5, SEXTOU15, GELADA10, FARDO5.');
    }
}
