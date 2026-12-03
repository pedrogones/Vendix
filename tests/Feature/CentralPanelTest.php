<?php

namespace Tests\Feature;

use App\Filament\Central\Pages\CentralDashboard;
use App\Filament\Central\Resources\CentralAdminResource\Pages\ManageCentralAdmins;
use App\Models\CentralAdmin;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Stancl\Tenancy\TenantDatabaseManagers\SQLiteDatabaseManager;
use Tests\TestCase;

class CentralPanelTest extends TestCase
{
    private const HOST = 'central.vendix.test';

    private array $storeDatabases = [];

    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';

        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $app['config']->set([
                'tenancy.enabled' => true,
                'tenancy.central_host' => self::HOST,
                'tenancy.database.central_connection' => 'mysql',
                'database.connections.mysql.url' => null,
            ]);
        });

        $app->make(Kernel::class)->bootstrap();

        // O painel registra suas rotas no bootstrap. Os testes usam bancos descartáveis depois disso.
        $app['config']->set([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'tenancy.database.central_connection' => 'sqlite',
            'tenancy.database.template_tenant_connection' => 'sqlite',
            'tenancy.database.managers.sqlite' => SQLiteDatabaseManager::class,
            'cache.default' => 'array',
            'session.driver' => 'array',
            'app.business_timezone' => 'America/Sao_Paulo',
        ]);

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/central'])->assertSuccessful();
    }

    protected function tearDown(): void
    {
        foreach ($this->storeDatabases as $database) {
            unlink($database);
        }

        parent::tearDown();
    }

    public function test_dashboard_consolidates_store_activity_by_business_month_and_reports_partial_totals(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 12:00:00', 'UTC'));
        $this->createStore('Loja A', 'loja-a', Store::ACTIVE, [
            ['110.20', 'confirmed', '2026-11-01 03:00:00'],
            ['39.80', 'canceled', '2026-12-01 02:59:59'],
            ['10.00', 'confirmed', '2026-12-01 03:00:00'],
            ['70.00', 'confirmed', '2026-11-01 02:59:59'],
            ['33.00', 'draft', null],
        ], [
            ['100.10', 'payment', '2026-11-01 03:00:00', null],
            ['20.05', 'refund', '2026-12-01 02:59:59', null],
            ['10.00', 'payment', '2026-12-01 03:00:00', null],
            ['51.00', 'payment', '2026-11-01 03:01:00', SalePayment::LEGACY_IMPORT_NOTE],
        ]);
        $this->createStore('Loja B', 'loja-b', Store::SUSPENDED, [
            ['45.26', 'confirmed', '2026-11-21 03:00:00'],
        ], [
            ['45.26', 'payment', '2026-11-21 03:00:00', null],
        ]);
        $this->createStore('Loja C', 'loja-c', Store::ACTIVE);
        $this->createStore('Loja D', 'loja-d', Store::PENDING);
        $this->withoutExceptionHandling();
        Exceptions::fake([QueryException::class]);

        $admin = $this->signIn();
        $this->get('http://'.self::HOST.'/central')->assertOk()->assertSee('Faturamento bruto');

        Livewire::withHeaders(['Host' => self::HOST])->test(CentralDashboard::class)
            ->assertSet('month', '2026-12')
            ->assertSet('report.total', ['gross' => 1000, 'net' => 1000, 'sales' => 1])
            ->set('month', '2026-11')
            ->call('applyMonth')
            ->assertHasNoErrors()
            ->assertSet('report.month', 'novembro de 2026')
            ->assertSet('report.total', ['gross' => 19526, 'net' => 12531, 'sales' => 3])
            ->assertSet('report.stores.0.metrics', ['gross' => 15000, 'sales' => 2, 'received' => 10010, 'refunded' => 2005, 'net' => 8005])
            ->assertSet('report.stores.1.name', 'Loja B')
            ->assertSet('report.unavailable', 1)
            ->assertSee('Os totais cobrem as lojas consultadas.')
            ->assertDontSee('Loja D')
            ->set('month', '2026-13')
            ->call('applyMonth')
            ->assertHasErrors(['month' => 'date_format'])
            ->assertSet('report.month', 'novembro de 2026');

        $this->assertAuthenticatedAs($admin, 'central');
        $this->assertFalse(tenancy()->initialized);
        $this->assertSame('sqlite', DB::getDefaultConnection());
        $this->assertArrayNotHasKey('central_sales_report', DB::getConnections());
    }

    public function test_store_users_cannot_open_the_central_dashboard_or_manage_administrators(): void
    {
        $this->actingAs(new User(['name' => 'Usuário da loja']), 'web');
        $this->get('http://'.self::HOST.'/central')->assertRedirect('http://'.self::HOST.'/central/login');
        $this->get('http://'.self::HOST.'/central/administradores')->assertRedirect('http://'.self::HOST.'/central/login');
    }

    public function test_central_administrator_can_create_and_edit_an_account(): void
    {
        $this->signIn();
        $this->get('http://'.self::HOST.'/central/administradores')->assertOk()->assertSee('Novo administrador');

        $data = [
            'name' => 'Nova Administradora',
            'email' => 'nova@example.test',
            'password' => 'UmaSenhaInicial-25',
            'password_confirmation' => 'UmaSenhaInicial-25',
        ];

        $page = Livewire::withHeaders(['Host' => self::HOST])->test(ManageCentralAdmins::class)
            ->callAction('create', data: [...$data, 'password_confirmation' => 'Diferente'])
            ->assertHasActionErrors(['password' => 'confirmed'])
            ->setActionData($data)
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $created = CentralAdmin::query()->where('email', $data['email'])->sole();
        $this->assertTrue(Hash::check($data['password'], $created->password));

        $page->callAction('create', data: $data)
            ->assertHasActionErrors(['email' => 'unique'])
            ->call('unmountAction');

        $page->callTableAction('edit', $created, data: ['name' => 'Administradora Editada', 'email' => $created->email])
            ->assertHasNoTableActionErrors();
        $this->assertSame('Administradora Editada', $created->refresh()->name);
        $this->assertTrue(Hash::check($data['password'], $created->password));

        $previousHash = $created->password;

        $page->callTableAction('edit', $created, data: [
            'name' => $created->name,
            'email' => $created->email,
            'password' => 'NovaSenhaCentral-36',
            'password_confirmation' => 'NovaSenhaCentral-36',
        ])->assertHasNoTableActionErrors();
        $this->assertTrue(Hash::check('NovaSenhaCentral-36', $created->refresh()->password));

        $this->actingAs($created, 'central')
            ->withSession(['password_hash_central' => $previousHash])
            ->get('http://'.self::HOST.'/central/administradores')
            ->assertRedirect('http://'.self::HOST.'/central/login');
    }

    private function signIn(): CentralAdmin
    {
        $admin = CentralAdmin::query()->create([
            'name' => 'Conta Central', 'email' => 'central@example.test', 'password' => 'SenhaInicialCentral-72',
        ]);

        $this->actingAs($admin, 'central');
        Filament::setCurrentPanel(Filament::getPanel('central'));

        return $admin;
    }

    private function createStore(string $name, string $slug, string $status, ?array $sales = null, array $payments = []): void
    {
        $file = tempnam(database_path(), 'central-report-');
        $this->storeDatabases[] = $file;

        Store::query()->create([
            'id' => (string) Str::uuid(), 'name' => $name, 'slug' => $slug, 'status' => $status, 'tenancy_db_name' => basename($file),
        ]);

        if ($sales === null) {
            return;
        }

        config(['database.connections.store_fixture' => [...config('database.connections.sqlite'), 'database' => $file]]);

        try {
            Schema::connection('store_fixture')->create('sales', function (Blueprint $table): void {
                $table->decimal('total', 10, 2);
                $table->string('status');
                $table->timestamp('confirmed_at')->nullable();
                $table->softDeletes();
            });
            Schema::connection('store_fixture')->create('sale_payments', function (Blueprint $table): void {
                $table->decimal('amount', 10, 2);
                $table->string('type');
                $table->timestamp('created_at');
                $table->string('notes')->nullable();
            });

            $db = DB::connection('store_fixture');
            $db->table('sales')->insert(array_map(fn (array $row) => array_combine(['total', 'status', 'confirmed_at'], $row), $sales));
            $db->table('sale_payments')->insert(array_map(fn (array $row) => array_combine(['amount', 'type', 'created_at', 'notes'], $row), $payments));
        } finally {
            DB::purge('store_fixture');
        }
    }
}
