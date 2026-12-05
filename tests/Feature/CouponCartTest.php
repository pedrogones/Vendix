<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Services\Cart\CartService;
use App\Services\Cart\CouponService;
use App\Services\Products\ProductWriteService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CouponCartTest extends TestCase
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

    public function test_percent_coupon_reduces_cart_total(): void
    {
        $product = $this->product(40);
        Coupon::query()->create([
            'name' => 'Dez por cento',
            'code' => 'dez10',
            'type' => Coupon::PERCENT,
            'value' => 10,
            'is_active' => true,
        ]);

        $cart = app(CartService::class);
        $cart->addItem('coupon-session', $product, 1, []);
        $state = app(CouponService::class)->apply('coupon-session', 'DEZ10', $cart);

        $this->assertSame('DEZ10', $state['coupon']['code']);
        $this->assertEquals(4.0, $state['discount']);
        $this->assertEquals(36.0, $state['total']);
        $cleared = app(CouponService::class)->remove('coupon-session', $cart);
        $this->assertNull($cleared['coupon']);
        $this->assertEquals(40.0, $cleared['total']);
    }

    public function test_storefront_lists_active_coupons(): void
    {
        Coupon::query()->create([
            'name' => 'Cinco reais',
            'code' => 'OFF5',
            'type' => Coupon::FIXED,
            'value' => 5,
            'min_subtotal' => 20,
            'is_active' => true,
        ]);

        $this->get(route('vitrine.coupons'))->assertOk()->assertSee('OFF5')->assertSee('Cinco reais');
        $this->get(route('vitrine.preview'))->assertOk()
            ->assertSee('href="'.route('vitrine.coupons').'"', false)
            ->assertSee('href="'.route('portal.account').'"', false);
    }

    public function test_inactive_coupon_is_rejected(): void
    {
        $product = $this->product(20);
        Coupon::query()->create([
            'name' => 'Morto',
            'code' => 'MORTO',
            'type' => Coupon::FIXED,
            'value' => 5,
            'is_active' => false,
        ]);
        app(CartService::class)->addItem('dead-coupon', $product, 1, []);
        $this->expectException(\DomainException::class);
        app(CouponService::class)->apply('dead-coupon', 'MORTO', app(CartService::class));
    }

    public function test_storefront_removes_only_the_selected_item_and_updates_the_cart_totals(): void
    {
        $sessionId = Str::random(40);
        $this->withCredentials()->withCookie(config('session.cookie'), $sessionId);
        $first = $this->product(30);
        $second = $this->product(20);
        Coupon::query()->create([
            'name' => 'Cinco reais',
            'code' => 'MIN45',
            'type' => Coupon::FIXED,
            'value' => 5,
            'min_subtotal' => 45,
            'is_active' => true,
        ]);

        $this->postJson(route('storefront.cart.add'), ['product_id' => $first->id])->assertOk();
        $this->postJson(route('storefront.cart.add'), ['product_id' => $second->id])->assertOk()->assertJsonPath('total_items', 2);
        $this->postJson(route('storefront.cart.coupon'), ['code' => 'MIN45'])->assertOk()->assertJsonPath('total', 45);

        $this->deleteJson(route('storefront.cart.remove', ['productId' => $first->id]))->assertOk()
            ->assertJsonPath('items.0.product_id', $second->id)
            ->assertJsonPath('total_items', 1)
            ->assertJsonPath('coupon', null)
            ->assertJsonPath('total', 20);

        $removeSecond = route('storefront.cart.remove', ['productId' => $second->id]);
        $this->deleteJson($removeSecond)->assertOk()->assertJsonPath('items', [])->assertJsonPath('total', 0);
        $checkoutKey = app(CartService::class)->get($sessionId)['checkout_key'];
        $this->deleteJson($removeSecond)->assertOk()->assertJsonPath('total_items', 0);
        $this->assertSame($checkoutKey, app(CartService::class)->get($sessionId)['checkout_key']);
    }

    private function product(float $price): Product
    {
        return app(ProductWriteService::class)->save([
            'name' => 'Item cupom',
            'slug' => (string) Str::uuid(),
            'price' => $price,
            'stock' => 9,
            'is_active' => true,
        ]);
    }
}
