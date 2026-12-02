<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\Courier\CourierCredentials;
use App\Services\Courier\CourierManager;
use App\Services\Courier\PathaoClient;
use App\Services\Courier\SteadfastClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CourierGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_delivery_gateways_admin_page_loads(): void
    {
        $admin = User::query()->where('email', 'admin@latafa.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/delivery-gateways')
            ->assertOk();
    }

    public function test_credentials_are_encrypted_when_saved(): void
    {
        CourierCredentials::save([
            'default_provider' => 'steadfast',
            'pathao_enabled' => true,
            'pathao_environment' => 'sandbox',
            'pathao_client_id' => 'cid-1',
            'pathao_client_secret' => 'super-secret',
            'pathao_username' => 'merchant@example.com',
            'pathao_password' => 'pass-secret',
            'pathao_store_id' => '99',
            'pathao_default_weight' => 0.5,
            'pathao_delivery_type' => 48,
            'steadfast_enabled' => true,
            'steadfast_api_key' => 'sf-api',
            'steadfast_secret_key' => 'sf-secret',
            'steadfast_delivery_type' => 0,
        ]);

        $stored = Setting::group(CourierCredentials::GROUP);
        $this->assertStringStartsWith('encrypted:', (string) $stored['pathao.client_secret']);
        $this->assertStringStartsWith('encrypted:', (string) $stored['steadfast.api_key']);
        $this->assertSame('super-secret', CourierCredentials::get('pathao.client_secret'));
        $this->assertSame('sf-api', CourierCredentials::get('steadfast.api_key'));
        $this->assertTrue((bool) CourierCredentials::get('pathao.enabled'));
        $this->assertSame('steadfast', CourierCredentials::get('default_provider'));
    }

    public function test_blank_secret_keeps_previous_value(): void
    {
        CourierCredentials::save([
            'default_provider' => 'pathao',
            'pathao_enabled' => true,
            'pathao_environment' => 'sandbox',
            'pathao_client_id' => 'cid-1',
            'pathao_client_secret' => 'first-secret',
            'pathao_username' => 'a@b.com',
            'pathao_password' => 'pw1',
            'pathao_store_id' => '1',
            'pathao_default_weight' => 0.5,
            'pathao_delivery_type' => 48,
            'steadfast_enabled' => false,
            'steadfast_delivery_type' => 0,
        ]);

        CourierCredentials::save([
            'default_provider' => 'pathao',
            'pathao_enabled' => true,
            'pathao_environment' => 'sandbox',
            'pathao_client_id' => 'cid-2',
            'pathao_client_secret' => '',
            'pathao_username' => 'a@b.com',
            'pathao_password' => '',
            'pathao_store_id' => '1',
            'pathao_default_weight' => 0.5,
            'pathao_delivery_type' => 48,
            'steadfast_enabled' => false,
            'steadfast_delivery_type' => 0,
        ]);

        $this->assertSame('first-secret', CourierCredentials::get('pathao.client_secret'));
        $this->assertSame('pw1', CourierCredentials::get('pathao.password'));
        $this->assertSame('cid-2', CourierCredentials::get('pathao.client_id'));
    }

    public function test_steadfast_balance_and_create_consignment(): void
    {
        $this->enableSteadfast();

        Http::fake([
            'portal.packzy.com/api/v1/get_balance' => Http::response([
                'status' => 200,
                'current_balance' => 1500.5,
            ], 200),
            'portal.packzy.com/api/v1/create_order' => Http::response([
                'status' => 200,
                'message' => 'Consignment has been created successfully.',
                'consignment' => [
                    'consignment_id' => 991122,
                    'invoice' => 'LTF-TEST',
                    'tracking_code' => 'TRKABC',
                    'status' => 'in_review',
                ],
            ], 200),
            'portal.packzy.com/api/v1/status_by_cid/*' => Http::response([
                'status' => 200,
                'delivery_status' => 'delivered',
                'tracking_code' => 'TRKABC',
            ], 200),
        ]);

        $client = app(SteadfastClient::class);
        $balance = $client->getBalance();
        $this->assertTrue($balance->ok);
        $this->assertSame(1500.5, $balance->balance);

        $order = $this->makeAssignableOrder('LTF-TEST');
        $result = app(CourierManager::class)->assign($order, 'steadfast', [
            'cod_amount' => 500,
        ]);

        $this->assertTrue($result->ok, $result->message);
        $order->refresh();
        $this->assertSame('steadfast', $order->courier_provider);
        $this->assertSame('991122', $order->consignment_id);
        $this->assertSame('TRKABC', $order->courier_tracking_number);
        $this->assertSame('shipped', $order->status);
        $this->assertNotNull($order->handed_to_courier_at);

        $status = app(CourierManager::class)->refreshStatus($order->fresh());
        $this->assertTrue($status->ok);
        $this->assertSame('delivered', $order->fresh()->status);
    }

    public function test_pathao_create_consignment(): void
    {
        $this->enablePathao();

        Http::fake([
            'courier-api-sandbox.pathao.com/aladdin/api/v1/issue-token' => Http::response([
                'access_token' => 'tok_test',
                'expires_in' => 3600,
                'refresh_token' => 'ref',
            ], 200),
            'courier-api-sandbox.pathao.com/aladdin/api/v1/orders' => Http::response([
                'message' => 'Order created successfully',
                'type' => 'success',
                'code' => 200,
                'data' => [
                    'consignment_id' => 'PTH-555',
                    'order_status' => 'Pending',
                    'delivery_fee' => 80,
                ],
            ], 200),
            'courier-api-sandbox.pathao.com/aladdin/api/v1/stores' => Http::response([
                'message' => 'Store list fetched.',
                'data' => [
                    'data' => [
                        ['store_id' => 10, 'store_name' => 'Latafa Hub'],
                    ],
                ],
            ], 200),
        ]);

        $connection = app(PathaoClient::class)->testConnection();
        $this->assertTrue($connection->ok, $connection->message);

        $order = $this->makeAssignableOrder('LTF-PATHAO');
        $result = app(CourierManager::class)->assign($order, 'pathao', [
            'amount_to_collect' => 900,
            'item_weight' => 0.5,
        ]);

        $this->assertTrue($result->ok, $result->message);
        $order->refresh();
        $this->assertSame('pathao', $order->courier_provider);
        $this->assertSame('PTH-555', $order->consignment_id);
        $this->assertSame(80, $order->delivery_fee_bdt);
        $this->assertSame('Pathao', $order->courier_name);
    }

    public function test_assign_rejects_wrong_status(): void
    {
        $this->enableSteadfast();
        Http::fake();

        $order = $this->makeAssignableOrder('LTF-PEND');
        $order->update(['status' => 'pending_confirmation']);

        $result = app(CourierManager::class)->assign($order, 'steadfast');
        $this->assertFalse($result->ok);
        $this->assertStringContainsString('processing or quality checked', $result->message);
    }

    public function test_pathao_webhook_updates_order(): void
    {
        $this->enablePathao(['pathao_webhook_secret' => 'pathao-hook']);
        $order = $this->makeAssignableOrder('LTF-WH');
        $order->update([
            'status' => 'shipped',
            'courier_provider' => 'pathao',
            'consignment_id' => 'PTH-WH-1',
            'handed_to_courier_at' => now(),
        ]);

        $this->postJson('/webhooks/pathao', [
            'consignment_id' => 'PTH-WH-1',
            'order_status' => 'Delivered',
        ], ['X-PATHAO-Signature' => 'pathao-hook'])->assertOk();

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->delivered_at);
    }

    public function test_webhooks_reject_every_request_when_no_secret_is_configured(): void
    {
        $order = $this->makeAssignableOrder('LTF-NOSECRET');
        $order->update(['status' => 'shipped', 'courier_provider' => 'pathao', 'consignment_id' => 'PTH-OPEN']);

        $this->postJson('/webhooks/pathao', ['consignment_id' => 'PTH-OPEN', 'order_status' => 'Delivered'])
            ->assertUnauthorized();
        $this->postJson('/webhooks/steadfast', ['consignment_id' => 'PTH-OPEN', 'delivery_status' => 'delivered'])
            ->assertUnauthorized();

        $this->assertSame('shipped', $order->fresh()->status);
    }

    public function test_webhook_secret_in_query_string_is_not_accepted(): void
    {
        $this->enablePathao(['pathao_webhook_secret' => 'pathao-hook']);
        $order = $this->makeAssignableOrder('LTF-QS');
        $order->update(['status' => 'shipped', 'courier_provider' => 'pathao', 'consignment_id' => 'PTH-QS']);

        $this->postJson('/webhooks/pathao?secret=pathao-hook', ['consignment_id' => 'PTH-QS', 'order_status' => 'Delivered'])
            ->assertUnauthorized();

        $this->assertSame('shipped', $order->fresh()->status);
    }

    public function test_steadfast_webhook_requires_secret_when_configured(): void
    {
        CourierCredentials::save([
            'default_provider' => 'steadfast',
            'pathao_enabled' => false,
            'pathao_environment' => 'sandbox',
            'pathao_default_weight' => 0.5,
            'pathao_delivery_type' => 48,
            'steadfast_enabled' => true,
            'steadfast_api_key' => 'k',
            'steadfast_secret_key' => 's',
            'steadfast_webhook_secret' => 'hook-secret',
            'steadfast_delivery_type' => 0,
        ]);

        $order = $this->makeAssignableOrder('LTF-SF-WH');
        $order->update([
            'status' => 'shipped',
            'courier_provider' => 'steadfast',
            'consignment_id' => '888',
            'courier_tracking_number' => 'AAA',
        ]);

        $this->postJson('/webhooks/steadfast', [
            'consignment_id' => '888',
            'delivery_status' => 'delivered',
        ])->assertUnauthorized();

        $this->postJson('/webhooks/steadfast', [
            'consignment_id' => '888',
            'delivery_status' => 'delivered',
        ], [
            'X-Steadfast-Secret' => 'hook-secret',
        ])->assertOk();

        $this->assertSame('delivered', $order->fresh()->status);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function enablePathao(array $overrides = []): void
    {
        CourierCredentials::save($overrides + [
            'default_provider' => 'pathao',
            'pathao_enabled' => true,
            'pathao_environment' => 'sandbox',
            'pathao_client_id' => '267',
            'pathao_client_secret' => 'secret',
            'pathao_username' => 'test@pathao.com',
            'pathao_password' => 'lovePathao',
            'pathao_store_id' => '10',
            'pathao_default_weight' => 0.5,
            'pathao_delivery_type' => 48,
            'steadfast_enabled' => false,
            'steadfast_delivery_type' => 0,
        ]);
    }

    protected function enableSteadfast(): void
    {
        CourierCredentials::save([
            'default_provider' => 'steadfast',
            'pathao_enabled' => false,
            'pathao_environment' => 'sandbox',
            'pathao_default_weight' => 0.5,
            'pathao_delivery_type' => 48,
            'steadfast_enabled' => true,
            'steadfast_api_key' => 'test-api',
            'steadfast_secret_key' => 'test-secret',
            'steadfast_delivery_type' => 0,
        ]);
    }

    protected function makeAssignableOrder(string $number): Order
    {
        $order = Order::query()->create([
            'number' => $number,
            'customer_name' => 'Test Customer',
            'phone' => '01712345678',
            'email' => 'customer@example.com',
            'district' => 'Dhaka Metro - Gulshan / Banani / Baridhara',
            'is_dhaka_metro' => true,
            'address' => 'House 12, Road 4, Gulshan',
            'payment_method' => 'cod',
            'payment_status' => 'partial',
            'subtotal_bdt' => 2000,
            'shipping_bdt' => 80,
            'discount_bdt' => 0,
            'total_bdt' => 2080,
            'advance_bdt' => 500,
            'status' => 'processing',
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => null,
            'product_name' => 'Test Saree',
            'product_slug' => 'test-saree',
            'image' => null,
            'stitching' => 'unstitched',
            'size' => null,
            'unit_price_bdt' => 2000,
            'quantity' => 1,
        ]);

        return $order->fresh(['items']);
    }
}
