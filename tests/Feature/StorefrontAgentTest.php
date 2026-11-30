<?php

namespace Tests\Feature;

use App\Models\DeliveryParameter;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\User;
use App\Services\Chatbot\ChatbotService;
use App\Services\Products\ProductWriteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StorefrontAgentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['create-products', 'create-sales', 'cancel-sales', 'create-stock-movements', 'edit-products'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::all());
        $this->actingAs($user);
        config(['services.gemini.api_key' => '']);
    }

    private function product(string $name, int $stock = 10, float $price = 19.5, ?string $description = null): Product
    {
        return app(ProductWriteService::class)->save([
            'name' => $name,
            'slug' => (string) Str::uuid(),
            'price' => $price,
            'stock' => $stock,
            'is_active' => true,
            'description' => $description,
        ]);
    }

    public function test_product_question_without_details_admits_missing_facts(): void
    {
        $this->product('Produto Roxo', 7, 19.5);

        $reply = app(ChatbotService::class)->handle('q1', 'esse Produto Roxo rende pra quantas pessoas?');
        $this->assertSame('product_question', $reply['intent']);
        $this->assertStringContainsString('Produto Roxo', $reply['message']);
        $this->assertStringContainsString('R$ 19,50', $reply['message']);
        $this->assertStringContainsString('nao consta', $reply['message']);
        $this->assertStringNotContainsString('4 pessoas', $reply['message']);
    }

    public function test_product_question_repeats_only_the_store_description(): void
    {
        $this->product('Produto Roxo', 7, 19.5, 'Pacote de 1 kg para o dia a dia.');

        $reply = app(ChatbotService::class)->handle('q2', 'o que e o Produto Roxo');
        $this->assertSame('product_question', $reply['intent']);
        $this->assertStringContainsString('Pacote de 1 kg para o dia a dia.', $reply['message']);
        $this->assertStringContainsString('R$ 19,50', $reply['message']);
    }

    public function test_store_info_uses_tenant_company_config(): void
    {
        config(['app.company' => [
            'name' => 'Piloto Roxo',
            'phone' => '11911112222',
            'address' => 'Rua da Loja 10',
            'cnpj' => null,
        ]]);

        $reply = app(ChatbotService::class)->handle('info', 'qual o telefone da loja');
        $this->assertSame('store_info', $reply['intent']);
        $this->assertStringContainsString('Piloto Roxo', $reply['message']);
        $this->assertStringContainsString('11911112222', $reply['message']);
        $this->assertStringContainsString('Rua da Loja 10', $reply['message']);
    }

    public function test_quote_delivery_uses_registered_neighborhood(): void
    {
        DeliveryZone::create(['name' => 'Centro', 'distance_km' => 2, 'is_active' => true]);
        DeliveryParameter::create([
            'max_radius_km' => 5, 'base_fee' => 3, 'price_per_km' => 2,
            'estimated_time_minutes' => 10, 'is_active' => true,
        ]);

        $reply = app(ChatbotService::class)->handle('frete', 'entrega no Centro');
        $this->assertSame('quote_delivery', $reply['intent']);
        $this->assertStringContainsString('Centro', $reply['message']);
        $this->assertStringContainsString('R$ 7,00', $reply['message']);
    }

    public function test_quote_delivery_rejects_unknown_neighborhood(): void
    {
        DeliveryZone::create(['name' => 'Centro', 'distance_km' => 2, 'is_active' => true]);
        DeliveryParameter::create([
            'max_radius_km' => 5, 'base_fee' => 3, 'price_per_km' => 2,
            'estimated_time_minutes' => 10, 'is_active' => true,
        ]);

        $reply = app(ChatbotService::class)->handle('frete-x', 'entrega no Bairro Inexistente');
        $this->assertSame('quote_delivery', $reply['intent']);
        $this->assertStringContainsString('ainda não está na área', $reply['message']);
    }

    public function test_gemini_failure_falls_back_to_rules_for_cart(): void
    {
        $this->product('Agua Mineral 500ml');
        config(['services.gemini.api_key' => 'broken-key']);
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $reply = app(ChatbotService::class)->handle('fb', 'quero 3 agua mineral');
        $this->assertSame('order_item_added', $reply['intent']);
        $this->assertSame(3, $reply['meta']['quantity_added']);
        $this->assertSame('rules', $reply['meta']['classifier_source']);
    }

    public function test_structured_agent_classifies_product_question(): void
    {
        $product = $this->product('Produto Roxo', 7, 19.5);
        config(['services.gemini.api_key' => 'agent-key']);
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'intent' => 'product_question',
                    'product_name' => 'Produto Roxo',
                    'product_ids' => [$product->id],
                    'question' => 'rende para quantas pessoas',
                ], JSON_THROW_ON_ERROR)]]]]],
            ]),
        ]);

        $reply = app(ChatbotService::class)->handle('ag', 'e esse produto roxo, rende?');
        $this->assertSame('product_question', $reply['intent']);
        $this->assertSame('storefront_agent', $reply['meta']['classifier_source']);
        $this->assertStringContainsString('nao consta', $reply['message']);
        $this->assertSame($product->id, $reply['meta']['product_id']);
    }
}
