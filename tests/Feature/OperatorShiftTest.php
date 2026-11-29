<?php

namespace Tests\Feature;

use App\Filament\Pages\CashRegister;
use App\Filament\Pages\ChatOrders;
use App\Filament\Pages\SaleReceipt;
use App\Filament\Pages\SalesReport;
use App\Filament\Pages\StartSale;
use App\Filament\Resources\DeliveryZones\DeliveryZoneResource;
use App\Models\CashSession;
use App\Models\DeliveryParameter;
use App\Models\DeliveryZone;
use App\Models\Sale;
use App\Models\User;
use App\Services\Products\ProductWriteService;
use Database\Seeders\DeliveryPermissionsSeeder;
use Database\Seeders\OperatorPermissionsSeeder;
use Database\Seeders\SalesStockPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OperatorShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_shift_reconciles_pdv_chat_stock_receipts_and_cash(): void
    {
        $this->freezeTime();
        config(['services.gemini.api_key' => '']);
        $this->seed([SalesStockPermissionsSeeder::class, DeliveryPermissionsSeeder::class, OperatorPermissionsSeeder::class]);
        $this->actingAs(User::factory()->create()->assignRole('Admin'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $product = app(ProductWriteService::class)->save([
            'name' => 'Agua Mineral Piloto', 'slug' => 'agua-mineral-piloto',
            'price' => 10, 'stock' => 20, 'is_active' => true,
        ]);
        DeliveryParameter::create([
            'max_radius_km' => 5, 'base_fee' => 3, 'price_per_km' => 2,
            'estimated_time_minutes' => 3, 'is_active' => true,
        ]);
        DeliveryZone::create(['name' => 'Centro', 'distance_km' => 2, 'is_active' => true]);
        $operator = User::factory()->create()->assignRole('Operador');
        $this->actingAs($operator);
        $this->get(DeliveryZoneResource::getUrl(panel: 'admin'))->assertForbidden();
        $this->get(StartSale::getUrl(panel: 'admin'))->assertOk();

        Livewire::test(CashRegister::class)->set('openingAmount', '100.00')->call('openCash')->assertHasNoErrors();
        $session = CashSession::sole();
        $this->assertSame($operator->id, $session->opened_by);

        $pdv = Livewire::test(StartSale::class)
            ->fillForm(['product_id' => $product->id, 'quantity' => 2, 'discount' => 0], 'saleForm')
            ->call('addItem')->assertHasNoErrors();
        $counter = $pdv->instance()->sale;
        $pdv->set('paymentLines', [['method' => 'cash', 'amount' => 20, 'amount_tendered' => 25]])
            ->call('confirmSale')->assertHasNoErrors();
        $this->assertSame(Sale::PAYMENT_PAID, $counter->refresh()->payment_status);
        $this->get(SaleReceipt::getUrl(['sale' => $counter->id], panel: 'admin'))->assertOk()->assertSee('Troco total');

        auth()->forgetGuards();
        $this->withCredentials()->withCookie(config('session.cookie'), Str::random(40));
        $this->chat('quero 3 agua mineral', 'order_item_added');
        $this->chat('finalizar pedido', 'awaiting_contact');
        $this->chat('Maria 11999998888', 'awaiting_fulfillment_type');
        $this->chat('entrega', 'awaiting_delivery_address');
        $this->chat('Rua das Flores 120', 'awaiting_delivery_neighborhood');
        $quote = $this->chat('Centro', 'order_confirm');
        $this->assertEquals(7, $quote['delivery_fee']);
        $this->assertEquals(37, $quote['order_total']);
        $delivery = Sale::findOrFail($this->chat('sim', 'order_confirmed')['sale_id']);

        $this->withCookie(config('session.cookie'), Str::random(40));
        $this->chat('quero 1 agua mineral', 'order_item_added');
        $this->chat('finalizar pedido', 'awaiting_contact');
        $this->chat('João 11988887777', 'awaiting_fulfillment_type');
        $this->chat('entrega', 'awaiting_delivery_address');
        $this->chat('Rua do Mercado 56', 'awaiting_delivery_neighborhood');
        $this->chat('Centro', 'order_confirm');
        $canceledOrder = Sale::findOrFail($this->chat('sim', 'order_confirmed')['sale_id']);
        $this->assertSame(14, $product->refresh()->stock);

        $this->actingAs($operator);
        $orders = Livewire::test(ChatOrders::class)
            ->callAction('recordPayment', data: ['method' => 'pix'], arguments: ['saleId' => $delivery->id])
            ->callAction('recordPayment', data: ['method' => 'cash'], arguments: ['saleId' => $canceledOrder->id])
            ->callAction('cancelOrder', data: ['reason' => 'Cliente desistiu'], arguments: ['saleId' => $canceledOrder->id])
            ->assertHasNoErrors();
        $orders->call('advanceStatus', $delivery->id)->assertHasNoErrors();
        $this->assertSame(Sale::FULFILLMENT_PREPARING, $delivery->refresh()->fulfillment_status);
        $this->assertSame('37.00', $delivery->payments()->sole()->amount);
        $this->assertSame(Sale::PAYMENT_REFUNDED, $canceledOrder->refresh()->payment_status);
        $this->assertSame(15, $product->refresh()->stock);
        $this->assertDatabaseHas('sale_payments', [
            'sale_id' => $canceledOrder->id, 'type' => 'refund', 'amount' => 17,
            'cash_session_id' => $session->id, 'recorded_by' => $operator->id,
        ]);

        $this->get(SaleReceipt::getUrl(['sale' => $delivery->id], panel: 'admin'))
            ->assertOk()->assertSee('Frete')->assertSee('R$ 37,00');
        Livewire::test(SaleReceipt::class, ['sale' => $delivery])->call('downloadPdf')->assertFileDownloaded();
        $this->get(route('order-status.token', $canceledOrder->public_token))->assertOk()->assertSee('Estornado');

        Livewire::test(CashRegister::class)
            ->assertViewHas('dailyPayments', ['received' => 74.0, 'refunded' => 17.0, 'net' => 57.0])
            ->set('countedCash', '120.00')->call('closeCash')->assertHasNoErrors();
        $session->refresh();
        $this->assertSame($operator->id, $session->closed_by);
        $this->assertSame('120.00', $session->expected_cash);
        $this->assertSame('0.00', $session->difference);

        Livewire::test(SalesReport::class)->assertViewHas('report', fn (array $report): bool => $report['totals']['sales'] === 3
            && $report['totals']['confirmed_total'] === 74.0
            && $report['totals']['received'] === 74.0
            && $report['totals']['refunded'] === 17.0
            && $report['totals']['net'] === 57.0);
    }

    private function chat(string $message, string $expectedIntent): array
    {
        return $this->postJson(route('chatbot.message'), ['message' => $message])
            ->assertOk()->assertJsonPath('intent', $expectedIntent)->json('meta');
    }
}
