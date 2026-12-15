<?php

namespace Tests\Feature;

use App\Filament\Central\Pages\CentralDashboard;
use App\Filament\Central\Pages\Integrations;
use App\Filament\Central\Resources\CentralAdminResource\Pages\ManageCentralAdmins;
use App\Filament\Central\Resources\PlatformPlanResource\Pages\ManagePlatformPlans;
use App\Filament\Central\Resources\StoreResource\Pages\CreateStore;
use App\Filament\Central\Resources\StoreResource\Pages\EditStore;
use App\Filament\Central\Resources\StoreResource\Pages\ListStores;
use App\Jobs\PrepareStore;
use App\Models\CentralAdmin;
use App\Models\CentralIntegration;
use App\Models\PlatformPlan;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\StoreOwner;
use App\Models\User;
use App\Services\Ai\AgentContext;
use App\Services\Ai\GeminiAgent;
use App\Services\Ai\GeminiCredentials;
use App\Services\Products\GeminiProductLookup;
use App\Tenancy\CentralQueueHealth;
use App\Tenancy\StoreInvitation;
use App\Tenancy\StoreManager;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Client\Request;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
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
        DB::purge('tenant');
        parent::tearDown();
        gc_collect_cycles();

        foreach ($this->storeDatabases as $database) {
            unlink($database);
        }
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

    public function test_missing_store_has_a_vendix_error_page_linking_back_to_the_central_home(): void
    {
        config(['app.url' => 'http://'.self::HOST]);

        $this->get('http://loja-desconhecida.vendix.test/')
            ->assertNotFound()
            ->assertSee('Loja indisponível')
            ->assertSee('href="http://'.self::HOST.'/"', false);
    }

    public function test_store_creation_supports_a_new_or_existing_owner(): void
    {
        $this->signIn();
        Queue::fake();

        $this->get('http://'.self::HOST.'/central/proprietarios')->assertOk()->assertSee('Novo proprietário');
        $firstForm = Livewire::test(CreateStore::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('store_owner_id', 'form'), data: [
                'name' => 'Proprietária Exemplo',
                'email' => 'proprietaria@example.test',
                'cpf' => '529.982.247-25',
                'phone' => '(83) 90000-0000',
                'birth_date' => '1985-04-09',
                'password' => 'SenhaInicialTeste-21',
                'password_confirmation' => 'SenhaInicialTeste-21',
            ])
            ->assertHasNoActionErrors();

        $owner = StoreOwner::query()->sole();
        $this->assertSame($owner->id, (int) $firstForm->get('data.store_owner_id'));
        $this->assertSame('52998224725', $owner->cpf);
        $this->assertSame('83900000000', $owner->phone);
        $this->assertSame('1985-04-09', $owner->birth_date->toDateString());
        $this->assertTrue(Hash::check('SenhaInicialTeste-21', $owner->password));
        $this->assertArrayNotHasKey('password', $owner->toArray());
        $this->assertFalse(CentralAdmin::query()->where('email', $owner->email)->exists());

        $firstForm->fillForm(['name' => 'Primeira loja', 'slug' => 'primeira-loja'])->call('create')->assertHasNoFormErrors();
        Livewire::test(CreateStore::class)
            ->fillForm(['name' => 'Segunda loja', 'slug' => 'segunda-loja', 'store_owner_id' => $owner->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, $owner->stores()->where('owner_email', $owner->email)->count());
        $this->assertSame(2, $owner->stores()->where('owner_name', $owner->name)->count());
        Queue::assertPushed(PrepareStore::class, 2);

        $store = $owner->stores()->firstOrFail();
        $store->update(['status' => Store::ACTIVE]);
        Livewire::test(ListStores::class)->callTableAction('resetOwnerPassword', $store)->assertHasNoTableActionErrors();
        Queue::assertPushed(PrepareStore::class, fn (PrepareStore $job): bool => $job->storeId === $store->id && $job->inviteOnly && $job->resetPassword);
    }

    public function test_owner_access_emails_and_password_reset_are_bound_to_each_store(): void
    {
        $this->enableCentralQueueStorage();
        $this->app->instance(RateLimiter::class, new RateLimiter(Cache::store('array')));
        config(['app.url' => 'http://'.self::HOST, 'mail.default' => 'array']);

        $initialPassword = 'SenhaInicialTeste-39';
        $owner = StoreOwner::query()->create([
            'name' => 'Conta Proprietária', 'email' => 'dona@example.test', 'cpf' => '52998224725',
            'phone' => '83900000000', 'birth_date' => '1985-04-09', 'password' => $initialPassword,
        ]);
        $manager = app(StoreManager::class);
        $invitation = app(StoreInvitation::class);

        foreach (['loja-verde', 'loja-dourada'] as $slug) {
            $this->createStore('Loja '.$slug, $slug, Store::PENDING);
            $store = Store::query()->where('slug', $slug)->sole();
            $store->update(['store_owner_id' => $owner->id, 'owner_name' => $owner->name, 'owner_email' => $owner->email]);
            $store->domains()->create(['domain' => $slug.'.vendix.test']);

            (new PrepareStore($store->id))->handle($manager, $invitation);
            $this->assertSame(Store::ACTIVE, $store->refresh()->status);

            $manager->inStore($store, function () use ($owner, $initialPassword): void {
                $user = User::query()->sole();
                $this->assertTrue($user->hasRole('Admin'));
                $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
                $this->assertTrue($user->can('edit-products'));
                $this->assertSame($owner->email, $user->email);
                $this->assertSame($owner->cpf, $user->cpf);
                $this->assertSame($owner->phone, $user->phone);
                $this->assertSame($owner->birth_date->toDateString(), $user->birth_date->toDateString());
                $this->assertTrue(Hash::check($initialPassword, $user->password));
                $this->assertTrue(auth()->guard('web')->validate(['email' => $owner->email, 'password' => $initialPassword]));
            });
        }

        $first = Store::query()->where('slug', 'loja-verde')->sole();
        $second = Store::query()->where('slug', 'loja-dourada')->sole();
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $this->assertCount(2, $transport->messages());
        $welcome = $transport->messages()->first()->getOriginalMessage();
        $this->assertSame('Sua loja está pronta no Vendix', $welcome->getSubject());
        $this->assertStringContainsString($first->publicUrl('/admin/login'), $welcome->getHtmlBody());
        $this->assertStringContainsString($first->publicUrl('/admin/redefinir-senha?'), $welcome->getHtmlBody());
        $this->assertStringNotContainsString($initialPassword, $welcome->getTextBody());

        (new PrepareStore($first->id, inviteOnly: true, resetPassword: true))->handle($manager, $invitation);
        $reset = $transport->messages()->last()->getOriginalMessage();
        $this->assertSame('Redefina sua senha no Vendix', $reset->getSubject());
        $this->assertSame($owner->email, $reset->getTo()[0]->getAddress());
        $link = Str::afterLast(trim($reset->getTextBody()), "\n");
        $this->assertStringStartsWith($first->publicUrl('/admin/redefinir-senha?'), $link);

        $this->get($second->publicUrl('/admin/redefinir-senha?'.parse_url($link, PHP_URL_QUERY)))->assertNotFound();
        $this->get($first->publicUrl('/admin/redefinir-senha'))->assertForbidden();

        parse_str(parse_url($link, PHP_URL_QUERY), $query);
        $legacyPath = URL::temporarySignedRoute('store.invitation.legacy', (int) $query['expires'], [
            'email' => $query['email'], 'store' => $query['store'], 'token' => $query['token'], 'reset' => $query['reset'],
        ], absolute: false);
        $this->get($first->publicUrl($legacyPath))->assertOk()->assertSee('fi-panel-admin');

        [$cookie, $customerSession] = $manager->inStore($first, function (): array {
            $customer = User::factory()->create()->assignRole('Cliente');
            session()->start();
            session()->put(Auth::guard('web')->getName(), $customer->id);
            session()->save();

            return [config('session.cookie'), session()->getId()];
        });
        $this->withCookie($cookie, $customerSession);
        $login = $first->publicUrl('/admin/login');
        $this->get($login)->assertRedirect();
        $this->get($link)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('Painel da loja '.$first->name)->assertSee('Redefinir senha')
            ->assertSee('fi-panel-admin')->assertDontSee('fi-simple-layout-header')->assertDontSee('Voltar à loja');

        $this->post($link, ['password' => 'curta'], ['Referer' => $first->publicUrl('/conta')])
            ->assertRedirect($link);

        $password = ['password' => 'SenhaRedefinida-82', 'password_confirmation' => 'SenhaRedefinida-82'];
        $response = $this->post($link, $password)->assertRedirect($login);
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue())
            ->get($login)->assertOk()->assertSee('autocomplete="current-password"', false);
        $this->postJson($link, $password)->assertUnprocessable();

        $manager->inStore($first, function () use ($owner, $password, $customerSession): void {
            $user = User::query()->where('email', $owner->email)->sole();
            $this->assertTrue(Hash::check($password['password'], $user->password));
            $this->assertFalse(DB::table('sessions')->where('id', $customerSession)->exists());
        });
        $this->assertTrue($manager->inStore($second, fn (): bool => Hash::check($initialPassword, User::query()->sole()->password)));
    }

    public function test_central_gemini_key_is_encrypted_and_shared_by_all_gemini_contexts(): void
    {
        $url = 'http://'.self::HOST.'/central/integracoes';
        config([
            'services.gemini.api_key' => 'server-fixture-key',
            'services.storefront_agent.api_key' => 'storefront-fixture-key',
            'services.product_lookup_gemini.api_key' => 'product-fixture-key',
        ]);

        $this->get($url)->assertRedirect('http://'.self::HOST.'/central/login');
        $this->signIn();
        $this->get($url)->assertOk()->assertSee('Chave compartilhada pelo servidor');
        $this->assertSame('storefront-fixture-key', app(GeminiAgent::class)->apiKey(AgentContext::StorefrontShopper));

        $fixtureKey = 'central-gemini-fixture-key';
        $page = Livewire::test(Integrations::class)
            ->fillForm(['api_key' => $fixtureKey])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('data.api_key', null)
            ->assertDontSee($fixtureKey)
            ->assertSee('Chave compartilhada pela Central');

        $integration = CentralIntegration::query()->findOrFail('gemini');
        $this->assertSame($fixtureKey, $integration->api_key);
        $this->assertNotSame($fixtureKey, $integration->getRawOriginal('api_key'));
        $this->assertArrayNotHasKey('api_key', $integration->toArray());

        foreach (AgentContext::cases() as $context) {
            $this->assertSame($fixtureKey, app(GeminiAgent::class)->apiKey($context));
        }

        Http::preventStrayRequests();
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([])
            ->push([])
            ->push(['candidates' => [['groundingMetadata' => ['webSearchQueries' => ['7896290300011']]]]])
            ->push(['error' => ['details' => [['reason' => 'API_KEY_INVALID']]]], 400)
            ->push(['error' => ['message' => 'Please check your plan and billing details.']], 429)
            ->push(['error' => ['details' => [['reason' => 'BILLING_DISABLED']]]], 403)]);
        app(GeminiProductLookup::class)->lookup('7896290300011');
        $page->call('testKey')->assertSet('testResult.success', false)->assertSee('sem confirmar a busca do Google');
        $page->call('testKey')->assertSet('testResult.success', true)->assertSee('Busca confirmada');
        $page->call('testKey')->assertSet('testResult.success', false)->assertSee('recusou a chave');
        $page->call('testKey')->assertSee('Confira a cota e o faturamento');
        $page->call('testKey')->assertSee('O Google informou um problema de faturamento')->assertDontSee($fixtureKey);
        Http::assertSentCount(6);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key', $fixtureKey)
            && $request['contents'][0]['parts'][0]['text'] === 'Qual produto tem o GTIN 7896290300011?'
            && str_contains($request->body(), '"googleSearch":{}'));

        $this->get($url)->assertOk()->assertDontSee($fixtureKey);

        $page->callAction('useEnvironment')->assertHasNoActionErrors();
        $page->assertSet('testResult', null);
        $this->assertNull(CentralIntegration::query()->find('gemini'));
        $this->assertSame('server-fixture-key', app(GeminiCredentials::class)->key());
        $this->assertSame('storefront-fixture-key', app(GeminiAgent::class)->apiKey(AgentContext::StorefrontShopper));
    }

    public function test_the_central_can_edit_a_store_and_a_plan_without_changing_the_store_address_or_status(): void
    {
        $this->enableCentralQueueStorage();
        $this->signIn();
        $this->createStore('Loja de teste', 'original', Store::ACTIVE);
        $store = Store::query()->where('slug', 'original')->sole();
        $store->update(['owner_name' => 'Primeiro responsável', 'owner_email' => 'original@example.test']);
        $store->domains()->create(['domain' => 'original.vendix.test']);

        app(StoreManager::class)->inStore($store, function (): void {
            $this->artisan('migrate', ['--database' => 'tenant', '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/0001_01_01_000001_create_cache_table.php',
                'database/migrations/2025_12_28_182743_create_permission_tables.php',
            ]])->assertSuccessful();

            $admin = User::factory()->create(['email' => 'admin@example.test']);
            $admin->assignRole(Role::findOrCreate('Admin', 'web'));
            User::factory()->create(['email' => 'cliente@example.test']);
        });

        Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])
            ->fillForm(['owner_email' => 'cliente@example.test'])
            ->call('save')
            ->assertHasFormErrors(['owner_email']);
        $this->assertSame('original@example.test', $store->refresh()->owner_email);

        Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])
            ->fillForm(['name' => 'Loja editada', 'owner_email' => 'admin@example.test', 'phone' => '(11) 98765-4321'])
            ->set('data.slug', 'endereco-trocado')
            ->call('save')
            ->assertHasNoFormErrors();

        $store->refresh();
        $this->assertSame('Loja editada', $store->name);
        $this->assertSame('admin@example.test', $store->owner_email);
        $this->assertSame('11987654321', $store->phone);
        $this->assertSame('original', $store->slug);
        $this->assertSame('original.vendix.test', $store->host());
        $this->assertSame(Store::ACTIVE, $store->status);

        $plan = PlatformPlan::query()->create(['name' => 'Plano original', 'includes' => 'Vitrine', 'price_label' => 'Sob consulta']);
        Livewire::test(ManagePlatformPlans::class)
            ->callTableAction('edit', $plan, data: ['name' => 'Plano atualizado', 'price_label' => 'R$ 89', 'is_active' => false])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Plano atualizado', $plan->refresh()->name);
        $this->assertSame('R$ 89', $plan->price_label);
        $this->assertFalse($plan->is_active);
    }

    public function test_the_queue_page_shows_worker_activity_and_sanitized_failures(): void
    {
        $this->enableCentralQueueStorage();
        $this->signIn();
        $this->travelTo(CarbonImmutable::parse('2026-12-12 15:00 UTC'));
        $url = 'http://'.self::HOST.'/central/fila-de-lojas';

        Event::dispatch(new Looping('database', 'outra-fila'));
        $this->get($url)->assertOk()->assertSee('Sem sinal recente');

        $store = Store::query()->create([
            'id' => Str::uuid()->toString(), 'slug' => 'fila-teste', 'name' => 'Fila teste',
            'status' => Store::ACTIVE, 'tenancy_db_name' => 'fila_teste',
        ]);
        Queue::connection('database')->push(new PrepareStore($store->id, inviteOnly: true));
        $this->assertSame(1, app(CentralQueueHealth::class)->snapshot()['pending']);
        $this->artisan('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0])->assertSuccessful();
        $this->get($url)->assertOk()->assertSee('Sinal recente');

        $this->assertSame(now()->timestamp, app(CentralQueueHealth::class)->snapshot()['last_completion']);

        DB::table('failed_jobs')->insert([
            'uuid' => Str::uuid()->toString(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => PrepareStore::class], JSON_THROW_ON_ERROR),
            'exception' => 'Symfony\Component\Mailer\Exception\TransportException: senha-confidencial-smtp',
            'failed_at' => now(),
        ]);

        $this->travel(4)->minutes();
        $this->get($url)
            ->assertOk()
            ->assertSee('Sem sinal recente')
            ->assertSee('12/12/2026 12:00:00')
            ->assertSee('O serviço de e-mail falhou ao enviar o convite.')
            ->assertDontSee('senha-confidencial-smtp');
    }

    private function enableCentralQueueStorage(): void
    {
        config([
            'cache.stores.database.connection' => 'sqlite',
            'cache.stores.database.lock_connection' => 'sqlite',
            'queue.connections.database.connection' => 'sqlite',
            'queue.connections.database.queue' => 'default',
            'queue.failed.database' => 'sqlite',
        ]);
        Cache::forgetDriver('database');

        $this->artisan('migrate', ['--path' => [
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/0001_01_01_000002_create_jobs_table.php',
        ]])->assertSuccessful();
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
