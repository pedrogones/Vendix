<?php

namespace Tests\Feature;

use App\Filament\Pages\CashRegister;
use App\Filament\Pages\ControlPanel;
use App\Filament\Pages\SalesDashboard;
use App\Filament\Pages\SalesReport;
use App\Filament\Pages\StockAlerts;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use App\Services\Cash\CashSessionService;
use App\Services\Products\ProductWriteService;
use App\Services\Reports\SalesReportService;
use App\Services\Sales\RecordSalePaymentService;
use App\Services\Sales\SaleItemService;
use App\Services\Stocks\CancelSaleService;
use App\Services\Stocks\ConfirmSaleService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SalesActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.business_timezone' => 'America/Sao_Paulo']);
        $operator = User::factory()->create();
        foreach ([
            'create-products', 'create-stock-movements', 'create-sales', 'edit-sales', 'cancel-sales',
            'open-cash', 'close-cash', 'view-cash-register', 'view-dashboard', 'view-reports', 'export-reports',
        ] as $name) {
            $operator->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->actingAs($operator);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_confirmation_receipt_and_refund_follow_their_own_business_dates(): void
    {
        $cash = app(CashSessionService::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-17 12:00:00', 'UTC'));
        $sale = $this->draft();
        $this->travelTo(CarbonImmutable::parse('2026-11-19 02:59:59', 'UTC'));
        app(ConfirmSaleService::class)->confirm($sale);

        $this->travelTo(CarbonImmutable::parse('2026-11-19 03:00:00', 'UTC'));
        $session = $cash->open(100);
        app(RecordSalePaymentService::class)->record($sale, [
            ['method' => 'cash', 'amount' => 50, 'amount_tendered' => 60],
            ['method' => 'pix', 'amount' => 30],
        ]);
        $this->assertSame(150.0, $cash->expectedCash($session));
        $this->assertSame('0.00', $cash->close($session, 150)->difference);

        $this->travelTo(CarbonImmutable::parse('2026-11-20 03:00:00', 'UTC'));
        $nextSession = $cash->open(100);
        app(CancelSaleService::class)->cancel($sale, 'Devolução');
        $this->assertSame('2026-11-19 02:59:59', $sale->confirmed_at->toDateTimeString());
        $this->assertSame(50.0, $cash->expectedCash($nextSession));
        $this->assertSame(150.0, $cash->expectedCash($session));

        $report = app(SalesReportService::class);
        $draftDay = $report->build(['end_date' => '2026-11-17']);
        $this->assertSame(0, $draftDay['totals']['sales']);

        $confirmed = $report->build(['start_date' => '2026-11-18', 'end_date' => '2026-11-18']);
        $this->assertSame(1, $confirmed['totals']['sales']);
        $this->assertSame(80.0, $confirmed['totals']['confirmed_total']);
        $this->assertSame(80.0, $confirmed['totals']['ticket_medio']);
        $this->assertSame(0.0, $confirmed['totals']['net']);
        $this->assertSame('canceled', $confirmed['sales']->first()->status);

        $received = $report->build(['start_date' => '2026-11-19', 'end_date' => '2026-11-19']);
        $this->assertSame(0, $received['totals']['sales']);
        $this->assertSame(80.0, $received['totals']['received']);
        $this->assertSame(80.0, $received['totals']['net']);
        $this->assertSame(2, $received['payments']->total());

        $refunded = $report->build(['start_date' => '2026-11-20', 'end_date' => '2026-11-20']);
        $this->assertSame(0, $refunded['totals']['sales']);
        $this->assertSame(0.0, $refunded['totals']['received']);
        $this->assertSame(80.0, $refunded['totals']['refunded']);
        $this->assertSame(-80.0, $refunded['totals']['net']);
        $this->assertSame(2, $refunded['payments']->total());
        $this->assertSame($nextSession->id, $refunded['payments']->first()->cash_session_id);

        Livewire::test(CashRegister::class)
            ->assertViewHas('dailyPayments', ['received' => 0.0, 'refunded' => 80.0, 'net' => -80.0])
            ->assertSee('Esperado na gaveta');

        Livewire::test(ControlPanel::class)
            ->assertViewHas('data', fn (array $data): bool => $data['kpis']['today_sales']['count'] === 0
                && $data['kpis']['today_payments']['net'] === -80.0
                && array_slice($data['trend']['net'], -3) === [0.0, 80.0, -80.0]);

        $dashboard = Livewire::test(SalesDashboard::class)->get('dashboard');
        $this->assertSame(1, $dashboard['kpis']['sales']['count']);
        $this->assertSame(['received' => 80.0, 'refunded' => 80.0, 'net' => 0.0], $dashboard['kpis']['payments']);
        $this->assertSame([0.0, 80.0, -80.0], array_slice($dashboard['charts']['sales']['net'], -3));

        Livewire::test(SalesReport::class)
            ->set('filters.start_date', '2026-11-20')
            ->set('filters.end_date', '2026-11-20')
            ->call('applyFilters')
            ->assertHasNoErrors()
            ->assertSee('20/11/2026 00:00')
            ->assertSee('R$ -80,00')
            ->call('downloadPdf')
            ->assertFileDownloaded();
    }

    public function test_migration_recovers_confirmation_dates_without_counting_undated_imports(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-17 12:00:00', 'UTC'));
        $sale = $this->draft();
        $withoutMovement = Sale::create(['user_id' => auth()->id()]);
        DB::table('sales')->where('id', $withoutMovement->id)->update(['status' => 'confirmed']);
        $draft = Sale::create(['user_id' => auth()->id()]);
        $this->travelTo(CarbonImmutable::parse('2026-11-18 12:00:00', 'UTC'));
        app(ConfirmSaleService::class)->confirm($sale);
        $sale->payments()->create([
            'type' => 'payment', 'method' => 'other', 'amount' => 80,
            'notes' => SalePayment::LEGACY_IMPORT_NOTE,
        ]);

        $migration = require database_path('migrations/2026_11_21_000001_add_confirmation_date_to_sales.php');
        $migration->down();
        $migration->up();

        $this->assertSame('2026-11-18 12:00:00', $sale->refresh()->confirmed_at->toDateTimeString());
        $this->assertSame('2026-11-17 12:00:00', $withoutMovement->refresh()->confirmed_at->toDateTimeString());
        $this->assertNull($draft->refresh()->confirmed_at);
        $this->assertSame(1, $sale->payments()->count());
        $this->assertSame(0.0, app(SalesReportService::class)->build([])['totals']['received']);
    }

    public function test_report_paginates_sales_and_payments_independently(): void
    {
        $product = app(ProductWriteService::class)->save([
            'name' => 'Água mineral', 'slug' => 'agua-mineral', 'price' => 5, 'stock' => 12, 'is_active' => true,
        ]);
        app(CashSessionService::class)->open(100);

        for ($index = 0; $index < 11; $index++) {
            $sale = Sale::create(['user_id' => auth()->id()]);
            app(SaleItemService::class)->add($sale, $product->id, 1);
            app(ConfirmSaleService::class)->confirm($sale);
            app(RecordSalePaymentService::class)->record($sale, [['method' => 'pix', 'amount' => 5]]);
        }

        Livewire::test(SalesReport::class)
            ->assertSeeHtml('class="fi-pagination"')
            ->assertSeeHtml('wire:key="report-sales-pagination"')
            ->assertSeeHtml('wire:key="report-payments-pagination"')
            ->assertViewHas('report', fn (array $report): bool => $report['sales']->firstItem() === 1
                && $report['payments']->firstItem() === 1)
            ->call('nextPage', 'page')
            ->assertViewHas('report', fn (array $report): bool => $report['sales']->firstItem() === 11
                && $report['payments']->firstItem() === 1)
            ->call('nextPage', 'paymentsPage')
            ->assertViewHas('report', fn (array $report): bool => $report['sales']->firstItem() === 11
                && $report['payments']->firstItem() === 11)
            ->call('clearFilters')
            ->assertViewHas('report', fn (array $report): bool => $report['sales']->firstItem() === 1
                && $report['payments']->firstItem() === 1);
    }

    public function test_stock_alerts_render_native_cards_and_keep_the_restock_action(): void
    {
        $product = app(ProductWriteService::class)->save([
            'name' => 'Gelo', 'slug' => 'gelo', 'price' => 8, 'stock' => 2, 'min_stock' => 4, 'is_active' => true,
        ]);

        Livewire::test(StockAlerts::class)
            ->assertSeeHtml('fi-wi-stats-overview-stat')
            ->assertSee('Itens com estoque baixo')
            ->assertSee('Produtos ativos')
            ->assertCanSeeTableRecords([$product])
            ->callTableAction('restock', $product, data: ['quantity' => 3])
            ->assertHasNoErrors()
            ->assertCanNotSeeTableRecords([$product]);

        $this->assertSame(5, $product->refresh()->stock);
    }

    private function draft(): Sale
    {
        $product = app(ProductWriteService::class)->save([
            'name' => 'Café',
            'slug' => 'cafe',
            'price' => 40,
            'stock' => 10,
            'is_active' => true,
        ]);
        $sale = Sale::create(['user_id' => auth()->id()]);
        app(SaleItemService::class)->add($sale, $product->id, 2);

        return $sale;
    }
}
