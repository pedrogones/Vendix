<?php

namespace Tests\Feature;

use App\Filament\Pages\ChatOrders;
use App\Filament\Resources\DeliveryZones\Pages\ManageDeliveryZones;
use App\Models\Client;
use App\Models\DeliveryParameter;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cash\CashSessionService;
use App\Services\Chatbot\ChatbotService;
use App\Services\Chatbot\ConversationStateService;
use App\Services\Products\ProductWriteService;
use App\Services\Sales\ChatbotCheckoutService;
use App\Services\Sales\ReturnSaleItemsService;
use Database\Seeders\DeliveryPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ChatOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'create-products', 'create-stock-movements', 'edit-products',
            'view-chat-orders', 'manage-chat-orders', 'cancel-sales', 'open-cash', 'close-cash', 'return-sales',
        ] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::all());
        $this->actingAs($user);
        config(['services.gemini.api_key' => '']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function product(string $name = 'Agua Mineral', int $stock = 10): Product
    {
        return app(ProductWriteService::class)->save([
            'name' => $name,
            'slug' => (string) Str::uuid(),
            'price' => 10,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }

    private function createChatOrder(Product $product): Sale
    {
        $sessionId = (string) Str::uuid();
        app(CartService::class)->addItem($sessionId, $product, 2, []);
        $order = app(ChatbotCheckoutService::class)->finalize($sessionId, [
            'buyer_name' => 'Maria Silva',
            'buyer_phone' => '11988887777',
            'fulfillment_type' => Sale::FULFILLMENT_PICKUP,
        ]);

        return Sale::findOrFail($order['sale_id']);
    }

    public function test_chat_checkout_collects_contact_pickup_and_persists_fulfillment(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        $client = Client::create(['user_id' => $customer->id, 'cpf' => '12345678900']);
        $this->actingAs($customer);
        app(CartService::class)->addItem('flow-1', $product, 2, []);
        $chat = app(ChatbotService::class);

        $start = $chat->handle('flow-1', 'finalizar pedido');
        $this->assertSame('awaiting_contact', $start['intent']);

        $type = $chat->handle('flow-1', 'Maria Silva 11988887777');
        $this->assertSame('awaiting_fulfillment_type', $type['intent']);

        $confirm = $chat->handle('flow-1', 'retirada');
        $this->assertSame('order_confirm', $confirm['intent']);

        $done = $chat->handle('flow-1', 'sim');
        $this->assertSame('order_confirmed', $done['intent']);
        $sale = Sale::firstOrFail();
        $this->assertSame($client->id, $sale->client_id);
        $this->assertSame('Maria Silva', $sale->buyer_name);
        $this->assertSame('11988887777', $sale->buyer_phone);
        $this->assertSame(Sale::FULFILLMENT_PICKUP, $sale->fulfillment_type);
        $this->assertSame(Sale::FULFILLMENT_RECEIVED, $sale->fulfillment_status);
        $this->assertNotEmpty($sale->public_token);
    }

    public function test_delivery_requires_address_and_public_lookup_works(): void
    {
        $this->deliveryTariff();
        $product = $this->product('Suco Uva');
        $chat = app(ChatbotService::class);
        $this->beginDelivery($product);
        $this->assertSame('awaiting_delivery_address', $chat->handle('delivery-test', 'abc')['intent']);
        $this->assertSame('awaiting_delivery_neighborhood', $chat->handle('delivery-test', 'Rua das Flores 100')['intent']);
        $quote = $chat->handle('delivery-test', '  sao  jose  ');
        $this->assertSame('order_confirm', $quote['intent']);
        $this->assertStringContainsString('Frete: R$ 7,00', $quote['message']);
        $this->assertStringContainsString('Total: R$ 17,00', $quote['message']);
        $this->assertDatabaseCount('sales', 0);
        $confirmed = $chat->handle('delivery-test', 'sim');
        $this->assertSame('order_confirmed', $confirmed['intent']);
        $order = $confirmed['meta'];

        $this->assertDatabaseHas('sales', [
            'id' => $order['sale_id'],
            'fulfillment_type' => 'delivery',
            'delivery_address' => 'Rua das Flores 100',
            'delivery_neighborhood' => 'São José',
            'delivery_distance_km' => 2,
            'delivery_fee' => 7,
            'total' => 17,
        ]);
        $this->assertEquals(17, app(ChatbotCheckoutService::class)->finalize('delivery-test')['total']);
        $this->assertSame(9, $product->refresh()->stock);

        $this->post(route('order-status.lookup'), [
            'order_number' => $order['order_number'],
            'phone' => '11977776666',
        ])->assertOk()->assertSee('Recebido pela loja', false)->assertSee('Frete incluído')->assertSee('R$ 17,00');

        $this->post(route('order-status.lookup'), [
            'order_number' => $order['order_number'],
            'phone' => '11900001111',
        ])->assertOk()->assertSee('Não encontramos', false);
    }

    public function test_price_change_requires_new_confirmation_of_the_full_delivery_total(): void
    {
        $tariff = $this->deliveryTariff();
        $product = $this->product();
        $this->beginDelivery($product);
        $chat = app(ChatbotService::class);
        $chat->handle('delivery-test', 'Rua das Flores 100');
        $chat->handle('delivery-test', 'São José');

        $tariff->update(['base_fee' => 5]);
        $updated = $chat->handle('delivery-test', 'sim');
        $this->assertSame('order_price_changed', $updated['intent']);
        $this->assertStringContainsString('Frete: R$ 9,00', $updated['message']);
        $this->assertStringContainsString('Total: R$ 19,00', $updated['message']);
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(10, $product->refresh()->stock);

        $product->update(['price' => 12]);
        $repriced = $chat->handle('delivery-test', 'sim');
        $this->assertSame('order_price_changed', $repriced['intent']);
        $this->assertStringContainsString('Total: R$ 21,00', $repriced['message']);
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame('order_confirmed', $chat->handle('delivery-test', 'sim')['intent']);
        $this->assertSame('21.00', Sale::sole()->total);
    }

    public function test_unavailable_delivery_does_not_create_a_sale_and_allows_pickup(): void
    {
        $tariff = $this->deliveryTariff();
        $product = $this->product();
        $this->beginDelivery($product);
        $chat = app(ChatbotService::class);
        $chat->handle('delivery-test', 'Rua das Flores 100');

        $unknown = $chat->handle('delivery-test', 'Bairro Sem Cobertura');
        $this->assertSame('awaiting_delivery_neighborhood', $unknown['intent']);
        $this->assertStringContainsString('área de entrega', $unknown['message']);
        $this->assertSame('order_confirm', $chat->handle('delivery-test', 'São José')['intent']);

        $tariff->update(['max_radius_km' => 1]);
        $outside = $chat->handle('delivery-test', 'sim');
        $this->assertSame('awaiting_delivery_neighborhood', $outside['intent']);
        $this->assertStringContainsString('A loja atende até 1,00 km', $outside['message']);
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(10, $product->refresh()->stock);

        $this->assertEquals(10, $chat->handle('delivery-test', 'retirada')['meta']['order_total']);
        $this->assertSame('order_confirmed', $chat->handle('delivery-test', 'sim')['intent']);
        $this->assertSame('0.00', Sale::sole()->delivery_fee);
        $this->assertNull(Sale::sole()->delivery_neighborhood);
    }

    public function test_admin_can_register_a_zone_and_duplicate_names_are_normalized(): void
    {
        $this->seed(DeliveryPermissionsSeeder::class);
        auth()->user()->assignRole('Admin');

        Livewire::test(ManageDeliveryZones::class)
            ->callAction('create', data: ['name' => 'São José', 'distance_km' => 2, 'is_active' => true])
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('delivery_zones', ['name' => 'São José', 'normalized_name' => 'sao jose', 'distance_km' => 2]);

        Livewire::test(ManageDeliveryZones::class)
            ->callAction('create', data: ['name' => '  SAO  JOSE  ', 'distance_km' => 3, 'is_active' => true])
            ->assertHasFormErrors(['name']);
        $this->assertDatabaseCount('delivery_zones', 1);
    }

    public function test_delivery_without_coverage_does_not_ask_for_an_address(): void
    {
        app(CartService::class)->addItem('no-coverage', $this->product(), 1, []);
        $chat = app(ChatbotService::class);
        $chat->handle('no-coverage', 'finalizar pedido');
        $chat->handle('no-coverage', 'Joao 11977776666');
        $response = $chat->handle('no-coverage', 'entrega');

        $this->assertSame('awaiting_fulfillment_type', $response['intent']);
        $this->assertStringContainsString('entrega está indisponível', $response['message']);
        $this->assertNull(app(ConversationStateService::class)->get('no-coverage')['delivery_address']);
        $this->assertSame('order_confirm', $chat->handle('no-coverage', 'retirada')['intent']);
    }

    private function deliveryTariff(): DeliveryParameter
    {
        DeliveryZone::create(['name' => 'São José', 'distance_km' => 2, 'is_active' => true]);

        return DeliveryParameter::create([
            'max_radius_km' => 5, 'base_fee' => 3, 'price_per_km' => 2,
            'estimated_time_minutes' => 3, 'is_active' => true,
        ]);
    }

    private function beginDelivery(Product $product): void
    {
        app(CartService::class)->addItem('delivery-test', $product, 1, []);
        $chat = app(ChatbotService::class);
        $chat->handle('delivery-test', 'finalizar pedido');
        $chat->handle('delivery-test', 'Joao 11977776666');
        $this->assertSame('awaiting_delivery_address', $chat->handle('delivery-test', 'entrega')['intent']);
    }

    public function test_human_help_flags_session_and_existing_sale(): void
    {
        $product = $this->product('Cha Verde');
        app(CartService::class)->addItem('flow-3', $product, 1, []);
        $order = app(ChatbotCheckoutService::class)->finalize('flow-3', [
            'buyer_name' => 'Ana',
            'buyer_phone' => '11966665555',
            'fulfillment_type' => 'pickup',
            'needs_human_help' => false,
        ]);

        app(ConversationStateService::class)->update('flow-3', [
            'buyer_phone' => '11966665555',
            'buyer_name' => 'Ana',
        ]);
        $help = app(ChatbotService::class)->handle('flow-3', 'quero falar com um atendente');
        $this->assertSame('human_help', $help['intent']);
        $this->assertTrue((bool) app(ConversationStateService::class)->get('flow-3')['needs_human_help']);
        $this->assertTrue((bool) Sale::findOrFail($order['sale_id'])->fresh()->needs_human_help);
    }

    public function test_store_can_advance_fulfillment_status(): void
    {
        $product = $this->product('Cafe');
        app(CartService::class)->addItem('flow-4', $product, 1, []);
        $order = app(ChatbotCheckoutService::class)->finalize('flow-4', [
            'buyer_name' => 'Pedro',
            'buyer_phone' => '11955554444',
            'fulfillment_type' => 'pickup',
        ]);

        Livewire::test(ChatOrders::class)
            ->call('advanceStatus', $order['sale_id'])
            ->assertHasNoErrors();

        $this->assertSame(Sale::FULFILLMENT_PREPARING, Sale::findOrFail($order['sale_id'])->fulfillment_status);
    }

    public function test_manual_cash_payment_records_change_and_cannot_be_repeated(): void
    {
        $product = $this->product();
        $sale = $this->createChatOrder($product);
        $cashSession = app(CashSessionService::class)->open(50);
        $arguments = ['saleId' => $sale->id];
        $payment = ['method' => 'cash', 'amount_tendered' => '30.00'];

        Livewire::test(ChatOrders::class)
            ->assertSee('Registrar pagamento')
            ->callAction('recordPayment', data: $payment, arguments: $arguments)
            ->assertHasNoErrors()
            ->assertSee('Pago')
            ->assertDontSee('Registrar pagamento');

        $this->assertSame(Sale::PAYMENT_PAID, $sale->refresh()->payment_status);
        $this->assertSame(Sale::FULFILLMENT_RECEIVED, $sale->fulfillment_status);
        $this->assertSame(8, $product->refresh()->stock);
        $this->assertDatabaseHas('sale_payments', [
            'sale_id' => $sale->id, 'type' => 'payment', 'method' => 'cash',
            'amount' => 20, 'amount_tendered' => 30, 'change_amount' => 10,
            'cash_session_id' => $cashSession->id, 'recorded_by' => auth()->id(),
        ]);
        $this->assertEquals(70, app(CashSessionService::class)->expectedCash($cashSession));
        $this->get(route('order-status.token', $sale->public_token))->assertOk()->assertSee('Pago');

        Livewire::test(ChatOrders::class)
            ->callAction('recordPayment', data: $payment, arguments: $arguments)
            ->assertActionHalted('recordPayment');
        $this->assertSame(1, $sale->payments()->count());
    }

    public function test_canceling_unpaid_order_restores_stock_and_preserves_tracking(): void
    {
        $product = $this->product();
        $sale = $this->createChatOrder($product);
        $arguments = ['saleId' => $sale->id];
        $data = ['reason' => 'Cliente desistiu'];

        Livewire::test(ChatOrders::class)
            ->assertSee('Cancelar pedido')
            ->callAction('cancelOrder', data: $data, arguments: $arguments)
            ->assertHasNoErrors()
            ->assertDontSee($sale->orderNumber())
            ->call('setFilter', 'all')
            ->assertSee($sale->orderNumber())
            ->assertSee('Pedido cancelado');

        $sale->refresh();
        $this->assertSame('canceled', $sale->status);
        $this->assertSame(Sale::FULFILLMENT_CANCELED, $sale->getRawOriginal('fulfillment_status'));
        $this->assertSame(Sale::PAYMENT_UNPAID, $sale->payment_status);
        $this->assertSame($data['reason'], $sale->cancellation_reason);
        $this->assertSame(auth()->id(), $sale->canceled_by);
        $this->assertSame(10, $product->refresh()->stock);
        $this->assertSame(0, $sale->payments()->count());

        $this->post(route('order-status.lookup'), [
            'order_number' => $sale->orderNumber(),
            'phone' => $sale->buyer_phone,
        ])->assertOk()->assertSee('Pedido cancelado');
        $this->get(route('order-status.token', $sale->public_token))
            ->assertOk()->assertSee('Pedido cancelado');

        Livewire::test(ChatOrders::class)
            ->callAction('cancelOrder', data: $data, arguments: $arguments)
            ->assertActionHalted('cancelOrder');
        $this->assertSame(10, $product->refresh()->stock);
    }

    public function test_canceling_paid_order_refunds_only_the_remaining_amount_after_cash_close(): void
    {
        $product = $this->product();
        $sale = $this->createChatOrder($product);
        $cash = app(CashSessionService::class);
        $session = $cash->open(0);
        $arguments = ['saleId' => $sale->id];

        Livewire::test(ChatOrders::class)
            ->callAction('recordPayment', data: ['method' => 'cash'], arguments: $arguments)
            ->assertHasNoErrors();
        $cash->close($session, 20);

        app(ReturnSaleItemsService::class)->returnItems(
            $sale->refresh(),
            [['sale_item_id' => $sale->items()->firstOrFail()->id, 'quantity' => 1]],
            'restock',
            'Devolução de uma unidade',
            ['method' => 'pix', 'amount' => 10],
        );

        Livewire::test(ChatOrders::class)
            ->callAction('cancelOrder', data: ['reason' => 'Devolução da última unidade'], arguments: $arguments)
            ->assertHasNoErrors();

        $this->assertSame('canceled', $sale->refresh()->status);
        $this->assertSame(Sale::PAYMENT_REFUNDED, $sale->payment_status);
        $this->assertSame(0, $sale->amountPaidCents());
        $this->assertSame(10, $product->refresh()->stock);
        $this->assertEquals(20, $cash->expectedCash($session));
        $this->assertDatabaseHas('sale_payments', [
            'sale_id' => $sale->id, 'type' => 'refund', 'method' => 'cash',
            'amount' => 10, 'cash_session_id' => null,
        ]);
        $this->get(route('order-status.token', $sale->public_token))
            ->assertOk()->assertSee('Pedido cancelado')->assertSee('Estornado');
    }

    public function test_chat_order_viewer_cannot_record_payment(): void
    {
        $sale = $this->createChatOrder($this->product());
        auth()->user()->revokePermissionTo('manage-chat-orders');

        Livewire::test(ChatOrders::class)
            ->assertDontSee('Registrar pagamento')
            ->callAction('recordPayment', data: ['method' => 'pix'], arguments: ['saleId' => $sale->id])
            ->assertForbidden();

        $this->assertSame(0, $sale->payments()->count());
    }

    public function test_chat_order_manager_needs_sale_cancel_permission(): void
    {
        $sale = $this->createChatOrder($this->product());
        auth()->user()->revokePermissionTo('cancel-sales');

        Livewire::test(ChatOrders::class)
            ->assertDontSee('Cancelar pedido')
            ->callAction('cancelOrder', data: ['reason' => 'Teste'], arguments: ['saleId' => $sale->id])
            ->assertForbidden();

        $this->assertSame('confirmed', $sale->refresh()->status);
    }
}
