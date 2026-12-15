<?php

namespace Tests\Feature;

use App\Filament\Pages\CustomizeStorefront;
use App\Filament\Pages\StoreSettingsPage;
use App\Http\Controllers\VitrineController;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\PlatformPlan;
use App\Models\Product;
use App\Models\Store;
use App\Models\StorefrontBanner;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Products\ProductWriteService;
use App\Services\Storefront\StoreSettingsService;
use App\Services\Storefront\StorefrontThemeService;
use App\Services\Storefront\ThemeSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StorefrontRelease4bTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['create-products', 'create-stock-movements', 'edit-products'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::all());
        $this->actingAs($user);
    }

    public function test_central_home_lists_plans_and_client_path(): void
    {
        config(['app.company.phone' => '11988887777']);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Abra sua loja', 'Vendix Open Source'])
            ->assertSee('Como funciona')
            ->assertSee('Planos Vendix')
            ->assertSee('Como sua loja entra no ar')
            ->assertSee('Loja piloto')
            ->assertSee('Sob consulta')
            ->assertSee('Quero abrir uma loja')
            ->assertSee('https://wa.me/5511988887777', false)
            ->assertSee(rawurlencode('Quero abrir minha loja com o Vendix.'), false);
        $this->assertGreaterThanOrEqual(3, PlatformPlan::query()->count());
    }

    public function test_vitrine_uses_store_name_and_omits_empty_placeholders(): void
    {
        config(['app.company' => [
            'name' => 'Piloto Roxo',
            'phone' => '11911112222',
            'address' => 'Rua da Loja 10',
            'cnpj' => null,
        ]]);
        app(StoreSettingsService::class)->save([
            'trade_name' => 'Piloto Roxo',
            'phone' => '11911112222',
            'address' => 'Rua da Loja 10',
            'pickup_enabled' => true,
        ]);

        $html = $this->get(route('vitrine.preview'))->assertOk()->getContent();
        $this->assertStringContainsString('Piloto Roxo', $html);
        $this->assertStringContainsString('Categorias', $html);
        $this->assertStringContainsString('Cupons', $html);
        $this->assertStringContainsString('11911112222', $html);
        $this->assertStringNotContainsString('nao informado', $html);
        $this->assertStringContainsString('hero--fallback', $html);
        $login = $this->get(route('portal.login'))->assertOk()->getContent();
        $this->assertStringContainsString('Piloto Roxo', $login);
        $this->assertStringContainsString('Voltar à loja', $login);
        $this->assertStringContainsString('auth-card', $login);
        $this->assertStringNotContainsString('dark:bg-gray-900', $login);
        $this->assertStringNotContainsString('@vite', $login);
    }

    public function test_storefront_coupons_and_orders_share_navigation_search_and_shopping_tools(): void
    {
        config(['app.company.name' => 'Piloto Roxo', 'app.company.phone' => '11911112222']);
        Coupon::create([
            'code' => 'VITRINE10', 'name' => 'Promoção da loja', 'type' => Coupon::PERCENT,
            'value' => 10, 'min_subtotal' => 35, 'is_active' => true,
        ]);

        foreach (['vitrine.preview', 'vitrine.coupons', 'order-status.show', 'order-status.token'] as $page) {
            $parameters = $page === 'order-status.token' ? ['token' => 'token-invalido'] : [];
            $this->get(route($page, $parameters))->assertOk()
                ->assertSee('class="topbar__nav"', false)
                ->assertSee('class="site-footer"', false)
                ->assertSee('class="tabbar"', false)
                ->assertSee('href="'.route('vitrine.preview').'#catalogo"', false)
                ->assertSee('action="'.route('vitrine.preview').'#catalogo"', false)
                ->assertSee('11911112222')
                ->assertSee('id="cart-drawer"', false)
                ->assertSee('id="chatbot-panel"', false);
        }

        $this->get(route('vitrine.coupons'))->assertOk()
            ->assertSee('Copiar código VITRINE10')
            ->assertSee('Em compras a partir de R$ 35,00');
        $this->get(route('vitrine.preview', ['q' => 'Café & chá']))->assertOk()
            ->assertSee('value="Café &amp; chá"', false)
            ->assertSee('Limpar busca');
    }

    public function test_banner_replaces_color_hero(): void
    {
        Storage::fake('public');
        StorefrontBanner::query()->create([
            'title' => 'Campanha secundária',
            'image_path' => UploadedFile::fake()->image('secondary.jpg', 800, 320)->store('storefront', 'public'),
            'sort' => 2,
            'is_active' => true,
        ]);
        StorefrontBanner::query()->create([
            'title' => 'Campanha Roxo',
            'image_path' => UploadedFile::fake()->image('hero.jpg', 800, 320)->store('storefront', 'public'),
            'sort' => 1,
            'is_active' => true,
        ]);

        $this->get(route('vitrine.preview'))->assertOk()
            ->assertSee('class="banners wrap"', false)
            ->assertSeeInOrder(['class="banner__image"', 'class="banner__caption"', 'id="banners-controls"'], false)
            ->assertSeeInOrder(['Campanha Roxo', 'Campanha secundária'])
            ->assertSee('data-banner-index="1"', false)
            ->assertDontSee('class="banner__link"', false)
            ->assertSee('Próxima campanha')
            ->assertSee('Pausar carrossel')
            ->assertSee('1 / 2')
            ->assertDontSee('hero--fallback');

        $theme = ThemeSettings::DEFAULTS + ['banner_background' => '#F5C400'];
        $html = app(VitrineController::class)->index()->with('theme', $theme)->render();
        $this->assertStringNotContainsString('--banner-background:', $html);
        $this->assertSame(ThemeSettings::DEFAULTS, ThemeSettings::validated($theme));

        StorefrontBanner::query()->update(['title' => null, 'subtitle' => null]);
        $this->get(route('vitrine.preview'))->assertOk()
            ->assertSee('class="banner__image"', false)
            ->assertSee('alt="Campanha 1 de ', false)
            ->assertDontSee('class="banner__caption"', false);
    }

    public function test_banner_title_visibility_can_be_set_when_creating_and_editing(): void
    {
        Storage::fake('public');
        config(['tenancy.bootstrappers' => []]);
        auth()->user()->givePermissionTo(Permission::findOrCreate(StoreSettingsService::PERMISSION, 'web'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        tenancy()->initialize(new Store(['id' => (string) Str::uuid()]));

        try {
            $editor = Livewire::test(StoreSettingsPage::class)
                ->assertSet('bannerData.show_title', false)
                ->set('bannerData.banner_image', [UploadedFile::fake()->image('campanha.jpg', 800, 320)])
                ->set('bannerData.title', 'Campanha de dezembro')
                ->set('bannerData.subtitle', 'Entregas até sexta')
                ->call('addBanner')->assertHasNoErrors();

            $banner = StorefrontBanner::query()->sole();
            $this->assertFalse($banner->show_title);
            $this->get(route('initial-page'))->assertOk()
                ->assertDontSee('<strong>Campanha de dezembro</strong>', false)
                ->assertSee('<p>Entregas até sexta</p>', false);

            $editor->callAction('editBanner', data: ['show_title' => true], arguments: ['bannerId' => $banner->id])
                ->assertHasNoErrors();
            $this->assertTrue($banner->fresh()->show_title);
            $this->assertSame($banner->image_path, $banner->fresh()->image_path);
            $this->get(route('initial-page'))->assertOk()
                ->assertSee('<strong>Campanha de dezembro</strong>', false);
        } finally {
            tenancy()->end();
        }
    }

    public function test_category_without_a_cover_uses_a_photo_from_its_visible_catalog(): void
    {
        Storage::fake('public');
        $category = Category::query()->create(['name' => 'Cafés', 'slug' => 'cafes', 'context' => 'product', 'status' => true]);
        $photo = Archive::query()->create([
            'disk' => 'public', 'path' => 'products/cafe.jpg', 'type' => 'image', 'mime_type' => 'image/jpeg',
            'original_name' => 'cafe.jpg', 'extension' => 'jpg', 'size' => 500,
        ]);
        app(ProductWriteService::class)->save([
            'name' => 'Café em grãos', 'slug' => 'cafe-graos', 'price' => 25, 'stock' => 5,
            'is_active' => true, 'category_id' => $category->id, 'image_id' => $photo->id,
        ]);

        $this->get(route('vitrine.preview'))->assertOk()
            ->assertSee('hero--with-product', false)
            ->assertSee('class="rail-item__img" src="'.$photo->url.'"', false)
            ->assertSee('Café em grãos');
    }

    public function test_panel_chat_previews_palette_and_saves_the_store_name_immediately(): void
    {
        config([
            'database.connections.central_test' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
            ],
            'tenancy.database.central_connection' => 'central_test',
        ]);
        $this->artisan('migrate', [
            '--database' => 'central_test',
            '--path' => 'database/central/2026_11_29_000001_create_motor_central_tables.php',
        ])->assertSuccessful();

        config([
            'tenancy.bootstrappers' => [],
            'app.company.name' => 'Mercado de Teste',
            'services.storefront_theme.api_key' => 'theme-test-key',
            'services.storefront_theme.model' => 'gemini-theme-test',
        ]);
        $store = Store::create([
            'slug' => 'mercado-teste', 'name' => 'Mercado de Teste',
            'status' => Store::ACTIVE, 'tenancy_db_name' => 'mercado_teste',
        ]);
        auth()->user()->givePermissionTo(Permission::findOrCreate(StorefrontThemeService::PERMISSION, 'web'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'message' => 'Preparei uma paleta azul para a prévia.',
                    'store_name' => 'Mercado Horizonte',
                    'changes' => [
                        'primary' => '#1E3A8A', 'accent' => '#BFDBFE', 'background' => '#EFF6FF',
                        'headline' => 'Mercado Horizonte',
                    ],
                ], JSON_THROW_ON_ERROR)]]]]],
            ]),
        ]);

        tenancy()->initialize($store);
        try {
            $editor = Livewire::test(CustomizeStorefront::class)
                ->set('prompt', 'Mude o nome para Mercado Horizonte e use uma paleta azul.')
                ->call('sendPrompt')->assertHasNoErrors()
                ->assertSet('theme.primary', '#1E3A8A');

            $this->assertSame('Mercado Horizonte', $store->fresh()->name);
            $this->assertSame('Mercado Horizonte', app(StoreSettingsService::class)->current()->trade_name);
            $this->get(route('initial-page'))->assertOk()
                ->assertSee('Mercado Horizonte')->assertDontSee('--folha: #1E3A8A;', false);
            $this->get($editor->get('previewUrl'))->assertOk()
                ->assertSee('--folha: #1E3A8A;', false);

            $editor->call('publish')->assertHasNoErrors();
            $this->get(route('initial-page'))->assertOk()
                ->assertSee('--folha: #1E3A8A;', false)
                ->assertSee('--papel: #EFF6FF;', false);
        } finally {
            tenancy()->end();
        }
    }

    public function test_assistant_rename_saves_trade_name_and_matching_banner(): void
    {
        Storage::fake('public');
        app(StoreSettingsService::class)->save([
            'trade_name' => 'Piloto Roxo',
            'pickup_enabled' => true,
        ]);
        StorefrontBanner::query()->create([
            'title' => 'Piloto Roxo',
            'image_path' => UploadedFile::fake()->image('hero.jpg', 800, 320)->store('storefront', 'public'),
            'sort' => 1,
            'is_active' => true,
        ]);

        app(StoreSettingsService::class)->renameTradeName('Armazém Imports');

        $this->assertSame('Armazém Imports', app(StoreSettingsService::class)->current()->trade_name);
        $this->assertSame('Armazém Imports', StorefrontBanner::query()->value('title'));
        $this->assertStringContainsString('Armazém Imports', $this->get(route('vitrine.preview'))->getContent());
    }

    public function test_cart_add_uses_same_session_cart(): void
    {
        config(['app.company' => ['name' => 'Loja de teste', 'phone' => '(55) 99111-2222']]);
        $product = app(ProductWriteService::class)->save([
            'name' => 'Produto Roxo',
            'slug' => (string) Str::uuid(),
            'description' => 'Produto com detalhes para a vitrine.',
            'price' => 19.5,
            'stock' => 7,
            'is_active' => true,
        ]);

        $direct = app(CartService::class)->addItem('4b-cart', $product, 2, []);
        $this->assertSame(2, $direct['total_items']);
        $this->get(route('vitrine.preview'))->assertOk()
            ->assertSee('data-cart-quick-add', false)
            ->assertSee('data-product-details', false)
            ->assertSee('data-product-description="Produto com detalhes para a vitrine."', false)
            ->assertSee('data-whatsapp-url="https://wa.me/5555991112222"', false);
        $this->postJson(route('storefront.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('items.0.quantity', 1)
            ->assertJsonPath('items.0.line_total', 19.5);
        $this->assertInstanceOf(Product::class, $product);
    }
}
