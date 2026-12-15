<?php

namespace Tests\Tenancy;

use App\Filament\Central\Resources\StoreResource\Pages\CreateStore;
use App\Filament\Pages\CustomizeStorefront;
use App\Filament\Pages\StoreAssistantPage;
use App\Models\AssistantExchange;
use App\Models\CentralAdmin;
use App\Models\DeliveryParameter;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\StoreOwner;
use App\Models\StorefrontThemeVersion;
use App\Models\User;
use App\Services\AssistantHistory;
use App\Services\Cart\CartService;
use App\Services\Cash\CashSessionService;
use App\Services\Chatbot\ChatbotService;
use App\Services\Chatbot\ConversationStateService;
use App\Services\Delivery\DeliveryQuoteService;
use App\Services\Products\ProductWriteService;
use App\Services\Reports\SalesReportService;
use App\Services\Sales\ChatbotCheckoutService;
use App\Services\Sales\RecordSalePaymentService;
use App\Services\Sales\SaleItemService;
use App\Services\Stocks\ConfirmSaleService;
use App\Services\StoreAssistant\StoreAssistant;
use App\Models\StorefrontBanner;
use App\Services\Storefront\StorefrontThemeService;
use App\Services\Storefront\StoreSettingsService;
use App\Tenancy\CpanelDatabaseProvisioner;
use App\Tenancy\StoreManager;
use Carbon\CarbonImmutable;
use Database\Seeders\PilotStoresSeeder;
use Database\Seeders\StoreRolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class StoreIsolationTest extends TestCase
{
    private const CENTRAL = 'http://central.vendix.test';

    public function test_central_adopts_and_provisions_isolated_vendix_stores_on_mysql(): void
    {
        if (getenv('VENDIX_TENANCY_TESTS') !== '1') {
            $this->markTestSkipped('Requires explicitly enabled disposable MySQL schemas.');
        }

        $this->assertTrue(config('tenancy.enabled'));
        $this->assertSame('mysql', DB::getDriverName());
        $this->assertSame('vendix_tenancy_test', DB::getDatabaseName());
        $this->assertStringNotContainsString('MariaDB', DB::selectOne('select version() as version')->version);
        $this->travelTo(CarbonImmutable::parse('2026-12-01 02:30:00', 'UTC'));

        $this->artisan('vendix:central-migrate', ['--force' => true])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('sales'));
        $this->get(self::CENTRAL.'/central/login')->assertOk()->assertSee('Motor Central Vendix');
        $this->get(self::CENTRAL.'/central/lojas')->assertRedirect(self::CENTRAL.'/central/login');

        $admin = CentralAdmin::query()->create([
            'name' => 'Central Teste', 'email' => 'central@example.test', 'password' => Str::random(25),
        ]);
        $this->actingAs($admin, 'central')->get(self::CENTRAL.'/central/lojas/create')->assertOk()->assertSee('Subdomínio');
        Auth::forgetGuards();
        Auth::shouldUse('web');

        $manager = app(StoreManager::class);
        $originalFiles = storage_path('app/legacy-test-files');
        File::ensureDirectoryExists($originalFiles);
        File::put($originalFiles.'/legado.txt', 'arquivo da loja original');

        $legacy = new Store(['id' => (string) Str::uuid(), 'name' => 'Loja Original', 'tenancy_db_name' => 'vendix_legacy_test']);
        $legacyOwner = $manager->inStore($legacy, function (): array {
            $this->artisan('migrate', ['--database' => 'tenant', '--force' => true])->assertSuccessful();
            app(StoreRolesSeeder::class)->run();
            $owner = User::factory()->create(['email' => 'dono@example.test'])->assignRole('Admin');
            $sale = DB::table('sales')->insertGetId([
                'user_id' => $owner->id, 'status' => 'confirmed', 'total' => 25,
            ]);

            return [$owner->id, $owner->getRawOriginal('password'), $sale];
        });

        $this->artisan('vendix:adopt-store', [
            'slug' => 'loja-original', 'database' => 'vendix_legacy_test', '--name' => 'Loja Original',
            '--public-files' => $originalFiles, '--force' => true,
        ])->assertSuccessful();
        $first = Store::query()->where('slug', 'loja-original')->sole();
        $this->assertSame(Store::ACTIVE, $first->status);
        $manager->inStore($first, function () use ($legacyOwner): void {
            $this->assertSame($legacyOwner[1], User::findOrFail($legacyOwner[0])->getRawOriginal('password'));
            $this->assertEquals(25, Sale::findOrFail($legacyOwner[2])->total);
            $this->assertSame('arquivo da loja original', Storage::disk('public')->get('legado.txt'));
        });

        $this->actingAs($admin, 'central');
        Filament::setCurrentPanel(Filament::getPanel('central'));
        $profile = StoreOwner::query()->create(['name' => 'Dono da Loja Dois', 'email' => 'dono@example.test']);
        Livewire::withHeaders(['Host' => 'central.vendix.test'])
            ->test(CreateStore::class)
            ->fillForm([
                'slug' => 'loja-dois', 'name' => 'Loja Dois', 'store_owner_id' => $profile->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $second = Store::query()->where('slug', 'loja-dois')->sole();

        $this->assertSame(Store::PENDING, $second->status);
        $this->get($second->publicUrl())->assertNotFound();
        $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 1])->assertSuccessful();
        $this->assertSame(Store::ACTIVE, $second->refresh()->status);
        $this->assertNotSame($first->tenancy_db_name, $second->tenancy_db_name);
        $this->assertCount(2, Store::all());
        $this->assertFalse(tenancy()->initialized);
        $this->assertSame('vendix_tenancy_test', DB::getDatabaseName());

        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->sole();
        $this->assertSame('dono@example.test', $message->getEnvelope()->getRecipients()[0]->getAddress());
        $link = Str::afterLast(trim($message->getOriginalMessage()->getTextBody()), "\n");
        $this->assertStringStartsWith($second->publicUrl('/admin/redefinir-senha?'), $link);
        $this->get($first->publicUrl('/admin/redefinir-senha?'.parse_url($link, PHP_URL_QUERY)))->assertNotFound();
        $this->get($link)->assertOk()->assertSee('Loja Dois');
        $this->post($link, ['password' => 'Loja2-Nov@Senha', 'password_confirmation' => 'Loja2-Nov@Senha'])
            ->assertRedirect($second->publicUrl('/admin/login'));
        $this->postJson($link, ['password' => 'Senha-Nao-Reusada', 'password_confirmation' => 'Senha-Nao-Reusada'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');

        $firstToken = $manager->inStore($first, fn () => $this->exerciseStore('A', 20));
        $secondToken = $manager->inStore($second, function (): string {
            $this->assertSame(0, Sale::count());
            $this->assertTrue(Hash::check('Loja2-Nov@Senha', User::query()->sole()->password));

            return $this->exerciseStore('B', 50);
        });

        foreach ([[$first, 'A', $firstToken], [$second, 'B', $secondToken]] as [$store, $label, $token]) {
            $this->get($store->publicUrl())->assertOk()->assertSee('Produto Local '.$label);
            $this->get($store->publicUrl('/admin/login'))->assertOk();
            $this->get($store->publicUrl('/pedido/t/'.$token))->assertOk()->assertSee('Produto Local '.$label);
            $this->assertSame($label, $this->get($store->publicUrl('/media/compartilhado.txt'))->assertOk()->streamedContent());
            $manager->inStore($store, function () use ($label): void {
                $this->assertSame($label, Cache::get('mesma-chave'));
                $this->assertSame($label, DB::table('sessions')->where('id', 'mesma-sessao')->value('payload'));
            });
        }

        $this->get($first->publicUrl())->assertDontSee('Produto Local B');
        $this->get($second->publicUrl('/pedido/t/'.$firstToken))
            ->assertOk()->assertSee('Link de acompanhamento inválido ou expirado')->assertDontSee('Produto Local A');
        $this->get($second->publicUrl('/media/legado.txt'))->assertNotFound();
        $this->get($second->publicUrl('/storage/legado.txt'))->assertNotFound();
        $this->get(self::CENTRAL.'/pedido/t/'.$firstToken)->assertRedirect($first->publicUrl('/pedido/t/'.$firstToken));
        $this->get(self::CENTRAL.'/admin/login')->assertNotFound();
        $this->get($second->publicUrl('/central/lojas'))->assertNotFound();
        $this->get('http://nao-cadastrada.vendix.test/')->assertNotFound();

        [$cookieName, $sessionId] = $manager->inStore($first, function (): array {
            session()->start();
            session()->put(Auth::guard('web')->getName(), User::query()->sole()->id);
            session()->save();

            return [config('session.cookie'), session()->getId()];
        });
        $secondName = $manager->inStore($second, fn () => config('session.cookie'));
        $this->assertNotSame($cookieName, $secondName);
        $this->withCookie($cookieName, $sessionId)->get($first->publicUrl('/admin/caixa'))->assertOk();
        $this->withCookie($secondName, $sessionId)->get($second->publicUrl('/admin/caixa'))
            ->assertRedirect($second->publicUrl('/admin/login'));

        $this->verifyStorefrontThemes($manager, $first, $second);
        $this->verifyStoreAssistant($manager, $first, $second);
        $this->verifyStorefrontAgent($manager, $first, $second);
        $this->verifyStorefrontSettings($manager, $first, $second);

        $second->update(['status' => Store::SUSPENDED]);
        $this->get($second->publicUrl())->assertNotFound();
        $this->get($first->publicUrl())->assertOk();
        $second->update(['status' => Store::ACTIVE]);
        $this->get($second->publicUrl())->assertOk();

        $this->artisan('vendix:migrate-stores', ['--force' => true])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('products'));
        $this->assertFalse(tenancy()->initialized);

        $this->verifyPilotSeeder($manager);
        $this->verifyCpanelProvisioning($manager);
    }

    private function verifyCpanelProvisioning(StoreManager $manager): void
    {
        $panel = 'https://cpanel.example.test:2083';
        config([
            'tenancy.database.provisioner' => 'cpanel',
            'tenancy.database.cpanel.url' => $panel,
            'tenancy.database.cpanel.user' => 'conta_teste',
            'tenancy.database.cpanel.token' => 'cpanel-qa-token',
        ]);
        $store = $manager->register([
            'slug' => 'loja-cpanel', 'name' => 'Loja cPanel',
            'owner_name' => 'Dono da Loja', 'owner_email' => 'cpanel@example.test',
        ]);
        $database = $store->tenancy_db_name;
        $databaseManager = $store->database()->manager();
        $endpoint = $panel.'/execute/Mysql/';

        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            $endpoint.'list_databases' => Http::sequence()
                ->push(['status' => 1, 'data' => []])
                ->push(['result' => ['status' => 1, 'data' => [['database' => $database]]]])
                ->push('<html>Login do painel</html>', 200, ['Content-Type' => 'text/html; charset=utf-8']),
            $endpoint.'create_database*' => function (Request $request) use ($database, $databaseManager, $store) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
                $this->assertSame(['name' => $database], $query);
                $this->assertTrue($databaseManager->createDatabase($store));

                return Http::response(['status' => 1]);
            },
            $endpoint.'set_privileges_on_database*' => Http::sequence()
                ->push(['status' => 0, 'errors' => ['Falha ao atribuir acesso cpanel-qa-token']])
                ->push(['result' => ['status' => 1]]),
        ]);

        try {
            $manager->prepare($store);
            $this->fail('O provisionamento deveria falhar quando o cPanel recusa o acesso ao banco.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Falha ao atribuir acesso', $error->getMessage());
            $this->assertStringNotContainsString('cpanel-qa-token', $error->getMessage());
        }
        $this->assertSame(Store::FAILED, $store->refresh()->status);
        $this->assertSame([], Schema::getTableListing($database));

        $manager->prepare($store);
        $this->assertSame(Store::ACTIVE, $store->refresh()->status);
        $manager->inStore($store, function () use ($database): void {
            $this->assertSame($database, DB::getDatabaseName());
            $this->assertTrue(User::query()->sole()->hasRole('Admin'));
        });

        $requests = Http::recorded()->pluck(0);
        $this->assertSame([
            'list_databases', 'create_database', 'set_privileges_on_database',
            'list_databases', 'set_privileges_on_database',
        ], $requests->map(fn (Request $request) => basename(parse_url($request->url(), PHP_URL_PATH)))->all());
        foreach ($requests as $request) {
            $this->assertTrue($request->hasHeader('Authorization', 'cpanel conta_teste:cpanel-qa-token'));
        }
        parse_str(parse_url($requests->last()->url(), PHP_URL_QUERY) ?? '', $grant);
        $this->assertSame([
            'user' => $store->database()->connection()['username'],
            'database' => $database,
            'privileges' => 'ALL PRIVILEGES',
        ], $grant);
        $this->assertFalse(tenancy()->initialized);

        try {
            app(CpanelDatabaseProvisioner::class)->databaseNames();
            $this->fail('Uma página HTML com HTTP 200 não deve ser aceita como resposta da UAPI.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('devolveu uma página HTML', $error->getMessage());
            $this->assertStringNotContainsString('Login do painel', $error->getMessage());
        }
    }

    private function verifyPilotSeeder(StoreManager $manager): void
    {
        $seed = ['--class' => PilotStoresSeeder::class, '--force' => true];
        $this->artisan('db:seed', $seed)
            ->expectsQuestion('E-mail do responsável pelo Piloto Roxo', 'roxo@example.test')
            ->expectsQuestion('E-mail do responsável pelo Piloto Azul', 'azul@example.test')
            ->assertSuccessful();

        $purple = Store::query()->where('slug', 'piloto-roxo')->sole();
        $blue = Store::query()->where('slug', 'piloto-azul')->sole();
        $this->assertSame('roxo@example.test', $purple->owner_email);
        $this->assertSame('azul@example.test', $blue->owner_email);
        $this->assertNotSame($purple->tenancy_db_name, $blue->tenancy_db_name);
        $passwords = [];
        foreach ([[$purple, 'Produto Roxo', 7, '19.50'], [$blue, 'Produto Azul', 12, '47.00']] as [$store, $name, $stock, $amount]) {
            $this->assertSame(Store::ACTIVE, $store->status);
            $this->get($store->publicUrl())->assertOk()->assertSee($name);
            $this->get($store->publicUrl('/admin/login'))->assertOk();

            $passwords[$store->id] = $manager->inStore($store, function () use ($store, $name, $stock, $amount): string {
                $this->assertSame($store->tenancy_db_name, DB::getDatabaseName());
                $product = Product::query()->sole();
                $this->assertSame($name, $product->name);
                $this->assertSame($stock, (int) $product->stock);
                $this->assertTrue($product->isLowStock());
                $this->assertSame($amount, SalePayment::query()->sole()->amount);
                $this->assertSame(0, StorefrontThemeVersion::query()->count());
                $user = User::query()->sole();
                $this->assertSame($store->owner_email, $user->email);
                $this->assertTrue($user->can(StoreAssistant::PERMISSION));
                $this->assertTrue($user->can(StorefrontThemeService::PERMISSION));

                return $user->getRawOriginal('password');
            });
        }

        $this->artisan('db:seed', $seed + ['--no-interaction' => true])->assertSuccessful();
        $this->assertCount(2, Store::query()->whereIn('slug', ['piloto-roxo', 'piloto-azul'])->get());
        foreach ([$purple, $blue] as $store) {
            $manager->inStore($store, function () use ($store, $passwords): void {
                $this->assertSame($passwords[$store->id], User::query()->sole()->getRawOriginal('password'));
                $this->assertSame(1, Product::query()->count());
                $this->assertSame(1, Sale::query()->count());
                $this->assertSame(1, SalePayment::query()->count());
            });
        }
    }

    private function verifyStorefrontThemes(StoreManager $manager, Store $first, Store $second): void
    {
        config(['services.storefront_theme.api_key' => 'theme-test-key']);
        $gemini = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent';
        Http::fake([
            $gemini => Http::sequence()
                ->push($this->geminiThemeReply(['primary' => '#6D28D9', 'headline' => 'Mercado Roxo', 'offers_first' => false]))
                ->push($this->geminiThemeReply(['primary' => 'red; } body { color: red']))
                ->push($this->geminiThemeReply(['primary' => '#FF69B4', 'accent' => '#6D204C', 'background' => '#B64E83']))
                ->push($this->geminiThemeReply(['headline' => 'Armazém Imports'], 'Armazém Imports')),
        ]);

        $this->get($first->publicUrl('/admin/personalizar-vitrine'))->assertOk()->assertSee('Salvar rascunho');

        [$editor, $stale] = $manager->inStore($first, function (): array {
            Auth::setUser(User::query()->sole());
            Filament::setCurrentPanel(Filament::getPanel('admin'));
            $editor = Livewire::test(CustomizeStorefront::class)
                ->set('prompt', 'Use roxo escuro e mostre primeiro o catálogo')
                ->call('sendPrompt')->assertHasNoErrors()
                ->assertSet('theme.primary', '#6D28D9')
                ->assertSet('theme.headline', 'Mercado Roxo')
                ->call('saveDraft')->assertHasNoErrors();
            $this->assertSame(0, StorefrontThemeVersion::query()->count());

            $saved = AssistantExchange::query()->sole();
            $this->assertSame('Use roxo escuro e mostre primeiro o catálogo', $saved->question);
            $this->assertStringNotContainsString($saved->question, $saved->getRawOriginal('question'));

            return [$editor, Livewire::test(CustomizeStorefront::class)->assertSet('theme.primary', '#6D28D9')
                ->assertSee('Use roxo escuro e mostre primeiro o catálogo')->assertSee('Preparei uma proposta')];
        });

        Http::assertSent(fn ($request) => $request->url() === $gemini
            && $request->hasHeader('x-goog-api-key', 'theme-test-key')
            && isset($request['generationConfig']['responseFormat']['text']['schema']));
        $preview = $editor->get('previewUrl');
        $page = $this->get($first->publicUrl($preview))->assertOk()
            ->assertSee('Mercado Roxo')->assertSee('#6D28D9')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringNotContainsString('<script>', $page->getContent());
        $this->assertLessThan(
            strpos($page->getContent(), 'id="ofertas"'),
            strpos($page->getContent(), 'id="catalogo"'),
        );
        $this->get($first->publicUrl())->assertDontSee('Mercado Roxo');

        $manager->inStore($first, function () use ($editor, $stale): void {
            Auth::setUser(User::query()->sole());
            $editor->call('publish')->assertHasNoErrors()->assertSet('publishedVersion', 1);
            $stale->call('publish')->assertHasErrors('themeState');
            $editor->set('prompt', 'Mude a cor')->call('sendPrompt')->assertHasErrors('prompt')
                ->assertSet('theme.primary', '#6D28D9');
            $editor->set('prompt', 'Quero tudo bem rosinha')->call('sendPrompt')->assertHasNoErrors()
                ->assertSee('Ajustei os tons para manter o texto legível.');
            $this->assertNotSame('#FF69B4', $editor->get('theme.primary'));
            $this->assertNotSame('#6D204C', $editor->get('theme.accent'));
            $this->assertNotSame('#B64E83', $editor->get('theme.background'));
            $editor->call('reloadDraft')->assertSet('theme.primary', '#6D28D9');
            $this->assertSame(1, StorefrontThemeVersion::query()->count());
            $editor->set('prompt', 'Muda o nome para Armazém Imports')->call('sendPrompt')->assertHasNoErrors()
                ->assertSet('theme.headline', 'Armazém Imports');
            $this->assertSame('Armazém Imports', app(StoreSettingsService::class)->current()->trade_name);
        });
        $this->get($first->publicUrl())->assertSee('Mercado Roxo')->assertSee('#6D28D9');
        $this->get($second->publicUrl())->assertDontSee('Mercado Roxo')->assertDontSee('#6D28D9');

        [$otherCookie, $otherSession] = $manager->inStore($second, function (): array {
            $this->assertSame(0, StorefrontThemeVersion::query()->count());
            session()->start();
            session()->put(Auth::guard('web')->getName(), User::query()->sole()->id);
            session()->save();

            return [config('session.cookie'), session()->getId()];
        });
        $this->withCookie($otherCookie, $otherSession)->get($second->publicUrl($preview))->assertNotFound();

        $manager->inStore($first, function () use ($editor): void {
            Auth::setUser(User::query()->sole());
            $editor->set('theme.headline', 'Mercado Novo')->call('publish')->assertHasNoErrors()->assertSet('publishedVersion', 2);
        });
        $this->get($first->publicUrl())->assertSee('Mercado Novo');

        $manager->inStore($first, function () use ($editor): void {
            Auth::setUser(User::query()->sole());
            $editor->call('previewVersion', 1)->assertHasNoErrors()->assertSet('previewedVersion', 1);
            $editor->call('restoreVersion', 1)->assertHasNoErrors()->assertSet('publishedVersion', 3);
            $this->assertSame(1, StorefrontThemeVersion::query()->findOrFail(3)->restored_from_id);
        });
        $this->get($first->publicUrl())->assertSee('Mercado Roxo')->assertDontSee('Mercado Novo');

        [$operatorCookie, $operatorSession] = $manager->inStore($second, function (): array {
            $operator = User::factory()->create()->assignRole('Operador');
            session()->start();
            session()->put(Auth::guard('web')->getName(), $operator->id);
            session()->save();

            return [config('session.cookie'), session()->getId()];
        });
        $this->withCookie($operatorCookie, $operatorSession)->get($second->publicUrl('/admin/personalizar-vitrine'))->assertForbidden();
    }

    private function geminiThemeReply(array $changes, ?string $storeName = null): array
    {
        $payload = [
            'message' => 'Preparei uma proposta para a sua prévia.',
            'changes' => $changes,
            'store_name' => $storeName,
        ];

        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($payload, JSON_THROW_ON_ERROR)]]]]]];
    }

    private function verifyStoreAssistant(StoreManager $manager, Store $first, Store $second): void
    {
        config(['services.store_assistant.api_key' => 'assistant-test-key']);
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => function ($request) {
            $input = $this->assistantInput($request);
            $question = $input['question'];
            if (str_contains($question, 'saldo da loja')) {
                throw new ConnectionException('Timeout de teste');
            }

            $intent = match (true) {
                str_contains($question, 'movimentos') => 'unknown_intent',
                str_contains($question, 'estoque') => 'low_stock',
                str_contains($question, 'pedidos') => 'chat_queue',
                str_contains($question, 'caixa') => 'cash_status',
                str_contains($question, 'recebi'), $input['awaiting_receipts_period'] => 'receipts',
                default => 'clarify',
            };

            return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                'intent' => $intent,
            ], JSON_THROW_ON_ERROR)]]]]]]);
        }]);

        $this->get($first->publicUrl('/admin/assistente-lojista'))->assertOk()->assertSee('Assistente do lojista');
        $this->get($second->publicUrl('/admin/assistente-lojista'))->assertForbidden();
        $pageFromFirst = $manager->inStore($first, function (): mixed {
            $owner = User::query()->where('email', 'dono@example.test')->sole();
            Auth::setUser($owner);
            Filament::setCurrentPanel(Filament::getPanel('admin'));
            Product::query()->where('slug', 'produto-local')->update(['min_stock' => 17]);
            Product::query()->create(['name' => 'Inativo A', 'slug' => 'inativo-a', 'price' => 5, 'stock' => 0, 'min_stock' => 3, 'is_active' => false]);
            app(CashSessionService::class)->open(133);
            $this->insertAssistantPayment(3, type: 'refund');
            $this->insertAssistantPayment(999, notes: SalePayment::LEGACY_IMPORT_NOTE);
            $this->insertAssistantPayment(888, recordedAt: '2026-12-01 03:01:00');
            $report = app(SalesReportService::class)->build(['start_date' => '2026-11-24', 'end_date' => '2026-11-30']);
            $this->assertEquals(20, $report['totals']['received']);
            $this->assertEquals(3, $report['totals']['refunded']);

            Livewire::test(StoreAssistantPage::class)
                ->assertDontSee('Use roxo escuro e mostre primeiro o catálogo')
                ->set('question', 'Quais produtos estão com estoque baixo?')->call('sendQuestion')
                ->assertSee('Produto Local A · saldo 17 · mínimo 17')->assertDontSee('Inativo A')
                ->assertSeeHtml('href="/admin/alertas-estoque"')
                ->set('question', 'Tenho pedidos do chat para atender?')->call('sendQuestion')
                ->assertSee('1 pedido(s) do chat em aberto')
                ->set('question', 'O caixa está aberto?')->call('sendQuestion')
                ->assertSee('Saldo esperado em dinheiro · R$ 133,00')
                ->set('question', 'Quanto recebi nos últimos sete dias?')->call('sendQuestion')
                ->assertSee('24/11/2026 a 30/11/2026 (America/Sao_Paulo)')
                ->assertSee('Recebido · R$ 20,00')->assertSee('Estornado · R$ 3,00')->assertSee('Líquido · R$ 17,00')
                ->call('useShortcut', 'close_cash_help')->assertSee('informe o valor contado')
                ->set('question', 'Quanto recebi essa semana?')->call('sendQuestion')
                ->assertSee('Qual período você quer consultar?');

            $page = Livewire::test(StoreAssistantPage::class)
                ->assertSee('Qual período você quer consultar?')
                ->set('question', 'Hoje')->call('sendQuestion')
                ->assertSee('30/11/2026 a 30/11/2026')
                ->set('question', 'Quais os movimentos?')->call('sendQuestion')
                ->assertSee('Não consegui interpretar a resposta')
                ->set('question', 'Quero saber saldo da loja')->call('sendQuestion')
                ->assertSee('Os atalhos continuam disponíveis')
                ->set('question', 'Feche o caixa')->call('sendQuestion')->assertSee('Para executar alterações')
                ->set('question', 'Mostre o estoque de outra loja')->call('sendQuestion')->assertSee('Para executar alterações')
                ->set('question', 'Use o CPF 000.111.222-33')->call('sendQuestion')->assertSee('sem informar contatos')->assertDontSee('000.111.222-33')
                ->call('useShortcut', 'low_stock')->assertSee('O limite de consultas foi atingido');

            Livewire::test(StoreAssistantPage::class)
                ->assertSee('Pergunta com dados privados omitida.')->assertSee('Mais antigas')
                ->call('nextPage', AssistantHistory::PAGE)->assertSee('Produto Local A · saldo 17 · mínimo 17');

            $this->assertEquals(133, app(CashSessionService::class)->currentOpen()->opening_amount);
            $this->assertSame(17, (int) Product::query()->where('slug', 'produto-local')->value('stock'));
            $this->assertSame(1, Sale::query()->chatOrders()->openChatFulfillment()->count());

            return $page;
        });

        $manager->inStore($second, function () use ($pageFromFirst): void {
            $owner = User::query()->where('email', 'dono@example.test')->sole();
            Auth::setUser($owner);
            Product::query()->where('slug', 'produto-local')->update(['min_stock' => 50]);
            Product::query()->create(['name' => 'Esgotado B', 'slug' => 'esgotado-b', 'price' => 5, 'stock' => 0, 'min_stock' => 3, 'is_active' => true]);
            DB::table('sales')->insert(['total' => 11, 'status' => 'confirmed', 'origin' => 'chatbot', 'fulfillment_status' => Sale::FULFILLMENT_PREPARING]);
            app(CashSessionService::class)->open(299);
            $this->insertAssistantPayment(50);

            Livewire::test(StoreAssistantPage::class)->assertDontSee('Pergunta com dados privados omitida.')
                ->set('question', 'Quais produtos estão com estoque baixo?')->call('sendQuestion')
                ->assertSee('Produto Local B · saldo 47 · mínimo 50')
                ->assertSee('Esgotado B · saldo 0 · mínimo 3 · esgotado')->assertDontSee('Produto Local A')
                ->set('question', 'Tenho pedidos do chat para atender?')->call('sendQuestion')
                ->assertSee('2 pedido(s) do chat em aberto')->assertSee('Em preparo · 1')
                ->set('question', 'O caixa está aberto?')->call('sendQuestion')->assertSee('Saldo esperado em dinheiro · R$ 299,00')
                ->set('question', 'Quanto recebi nos últimos sete dias?')->call('sendQuestion')
                ->assertSee('Recebido · R$ 70,00')->assertSee('Estornado · R$ 0,00')->assertDontSee('R$ 17,00');
            $pageFromFirst->call('useShortcut', 'low_stock')->assertForbidden();

            $limited = User::factory()->create()->givePermissionTo(['view-dashboard', StoreAssistant::PERMISSION]);
            Auth::setUser($limited);
            $page = Livewire::test(StoreAssistantPage::class)->assertDontSee('Saldo esperado em dinheiro · R$ 299,00');
            DB::enableQueryLog();
            DB::flushQueryLog();
            try {
                $page->call('useShortcut', 'cash_status')->assertSee('Sua conta precisa de acesso a Caixa')
                    ->call('useShortcut', 'receipts')->assertSee('Sua conta precisa de acesso a Relatório de vendas')
                    ->call('useShortcut', 'chat_queue')->assertSee('Sua conta precisa de acesso a Pedidos do chat')
                    ->call('useShortcut', 'close_cash_help')->assertDontSeeHtml('class="assistant-chat__link"');
                $queries = implode("\n", array_column(DB::getQueryLog(), 'query'));
                $this->assertStringNotContainsString('cash_sessions', $queries);
                $this->assertStringNotContainsString('sale_payments', $queries);
                $this->assertStringNotContainsString('from `sales`', $queries);
            } finally {
                DB::disableQueryLog();
            }

            $limited->givePermissionTo('view-reports');
            Livewire::test(StoreAssistantPage::class)->call('useShortcut', 'receipts')->assertSee('Recebido · R$ 70,00');
            $limited->revokePermissionTo('view-reports');
            Livewire::test(StoreAssistantPage::class)->assertSee('Esta resposta exige acesso à tela consultada.')
                ->assertDontSee('Recebido · R$ 70,00');

            config(['services.store_assistant.stores' => ['loja-original']]);
            $this->assertFalse(StoreAssistantPage::canAccess());
            config(['services.store_assistant.stores' => []]);

            config(['services.store_assistant.api_key' => null, 'services.gemini.api_key' => null]);
            Livewire::test(StoreAssistantPage::class)->assertSee('O chat está indisponível')
                ->call('useShortcut', 'low_stock')->assertSee('Esgotado B');
        });

        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'assistant-test-key')
            && $this->assistantInput($request)['explicit_period'] === 'last_seven_days');
        Http::assertSent(fn ($request) => $this->assistantInput($request)['awaiting_receipts_period'] === true);
        Http::assertNotSent(fn ($request) => str_contains($request->body(), '000.111.222-33') || str_contains($request->body(), 'Produto Local'));
    }

    private function assistantInput($request): array
    {
        return json_decode($request['contents'][0]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
    }

    private function verifyStorefrontAgent(StoreManager $manager, Store $first, Store $second): void
    {
        config(['services.storefront_agent.api_key' => 'storefront-test-key']);
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => function ($request) {
            $input = $this->assistantInput($request);
            $message = (string) ($input['message'] ?? '');
            $intent = match (true) {
                str_contains($message, 'telefone') => 'store_info',
                str_contains($message, 'rende') => 'product_question',
                default => 'product_lookup',
            };
            $name = $input['catalog_matches'][0]['name'] ?? null;

            return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                'intent' => $intent,
                'product_name' => $name,
            ], JSON_THROW_ON_ERROR)]]]]]]);
        }]);

        $firstPrice = $manager->inStore($first, fn () => app(ChatbotService::class)->handle('iso-a', 'quanto custa o produto local'));
        $secondPrice = $manager->inStore($second, fn () => app(ChatbotService::class)->handle('iso-b', 'quanto custa o produto local'));
        $this->assertSame('storefront_agent', $firstPrice['meta']['classifier_source']);
        $this->assertStringContainsString('Produto Local A', $firstPrice['message']);
        $this->assertStringContainsString('Produto Local B', $secondPrice['message']);
        $this->assertStringNotContainsString('Produto Local B', $firstPrice['message']);

        $question = $manager->inStore($first, fn () => app(ChatbotService::class)->handle('iso-q', 'o Produto Local A rende pra quantas pessoas'));
        $this->assertSame('product_question', $question['intent']);
        $this->assertStringContainsString('nao consta', $question['message']);

        $info = $manager->inStore($second, fn () => app(ChatbotService::class)->handle('iso-i', 'qual o telefone da loja'));
        $this->assertSame('store_info', $info['intent']);
        $this->assertStringContainsString('Loja Dois', $info['message']);
    }

    private function verifyStorefrontSettings(StoreManager $manager, Store $first, Store $second): void
    {
        $manager->inStore($first, function (): void {
            app(StoreSettingsService::class)->save([
                'trade_name' => 'Vitrine Alfa',
                'phone' => '11911110000',
                'address' => 'Rua Alfa 1',
                'pickup_enabled' => true,
            ]);
            \Illuminate\Support\Facades\Storage::disk('public')->put('storefront/banner-alfa.jpg', 'img');
            StorefrontBanner::query()->create([
                'title' => 'Campanha Alfa',
                'image_path' => 'storefront/banner-alfa.jpg',
                'sort' => 1,
                'is_active' => true,
            ]);
        });
        $manager->inStore($second, function (): void {
            app(StoreSettingsService::class)->save([
                'trade_name' => 'Vitrine Beta',
                'phone' => '11922220000',
                'address' => 'Rua Beta 2',
                'pickup_enabled' => true,
            ]);
        });

        $this->get($first->publicUrl())->assertOk()
            ->assertSee('Vitrine Alfa')
            ->assertSee('Campanha Alfa')
            ->assertSee('/media/storefront/banner-alfa.jpg', false)
            ->assertDontSee('Vitrine Beta')
            ->assertDontSee('nao informado');
        $this->get($second->publicUrl())->assertOk()
            ->assertSee('Vitrine Beta')
            ->assertSee('11922220000')
            ->assertDontSee('Campanha Alfa')
            ->assertDontSee('banner-alfa.jpg')
            ->assertSee('hero--fallback', false);
    }

    private function insertAssistantPayment(int $amount, string $type = 'payment', ?string $notes = null, ?string $recordedAt = null): void
    {
        DB::table('sale_payments')->insert([
            'sale_id' => SalePayment::query()->oldest('id')->firstOrFail()->sale_id,
            'type' => $type,
            'method' => 'pix',
            'amount' => $amount,
            'notes' => $notes,
            'created_at' => $recordedAt ?? now(),
        ]);
    }

    private function exerciseStore(string $label, int $stock): string
    {
        $store = tenant();
        $this->assertSame($store->tenancy_db_name, DB::getDatabaseName());
        $owner = User::query()->where('email', 'dono@example.test')->sole();
        $this->assertTrue($owner->can('view-dashboard'));
        Auth::setUser($owner);

        $product = app(ProductWriteService::class)->save([
            'name' => 'Produto Local '.$label, 'slug' => 'produto-local', 'price' => 10, 'stock' => $stock, 'is_active' => true,
        ]);
        $this->assertSame(1, Product::count());
        $cash = app(CashSessionService::class)->open(100);

        $counter = Sale::query()->create(['user_id' => $owner->id]);
        app(SaleItemService::class)->add($counter, $product->id, 2);
        app(ConfirmSaleService::class)->confirm($counter);
        app(RecordSalePaymentService::class)->record($counter, [['method' => 'cash', 'amount' => 20]]);
        $this->assertSame(Sale::PAYMENT_PAID, $counter->refresh()->payment_status);
        $this->assertSame($cash->id, $counter->payments()->sole()->cash_session_id);

        DeliveryParameter::query()->create([
            'max_radius_km' => 5, 'base_fee' => 3, 'price_per_km' => 2,
            'estimated_time_minutes' => 10, 'is_active' => true,
        ]);
        DeliveryZone::query()->create(['name' => 'Centro', 'distance_km' => 2, 'is_active' => true]);
        $cart = app(CartService::class)->addItem('sessao-compartilhada', $product, 1, []);
        $quote = app(DeliveryQuoteService::class)->quote('Centro');
        app(ConversationStateService::class)->update('sessao-compartilhada', [
            'delivery_quote' => $quote, 'quoted_cart_key' => $cart['checkout_key'],
        ]);
        $order = app(ChatbotCheckoutService::class)->finalize('sessao-compartilhada', [
            'buyer_name' => 'Cliente Teste', 'buyer_phone' => '11999998888',
            'fulfillment_type' => 'delivery', 'delivery_address' => 'Rua Teste 10',
            'delivery_neighborhood' => 'Centro',
        ]);
        $this->assertEquals(17, $order['total']);
        $this->assertSame($stock - 3, $product->refresh()->stock);
        $closed = app(CashSessionService::class)->close($cash, 120);
        $this->assertEquals(0, $closed->difference);
        $report = app(SalesReportService::class)->build([]);
        $this->assertEquals(20, $report['totals']['received']);

        Cache::put('mesma-chave', $label);
        DB::table('sessions')->insert(['id' => 'mesma-sessao', 'payload' => $label, 'last_activity' => time()]);
        Storage::disk('public')->put('compartilhado.txt', $label);

        return $order['public_token'];
    }
}
