<?php

namespace Tests\Feature;

use App\Filament\Pages\DeliveryCostReport;
use App\Filament\Pages\ManageDeliveryGateways;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\Courier\CourierCredentials;
use App\Services\DeliveryReport;
use App\Support\BangladeshDistricts;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class DeliveryOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@latafa.com')->firstOrFail();
    }

    public function test_delivery_page_saves_customer_charges_and_free_delivery_threshold(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ManageDeliveryGateways::class)
            ->fillForm(['dhaka_fee' => 70, 'outside_fee' => 140, 'free_delivery_over' => 5000])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(70, (int) Setting::group('checkout')['dhaka_fee']);
        $this->assertSame(70, BangladeshDistricts::shippingFee('Dhaka Metro - Gulshan / Banani / Baridhara', 4999));
        $this->assertSame(140, BangladeshDistricts::shippingFee('Sylhet', 4999));
        $this->assertSame(0, BangladeshDistricts::shippingFee('Sylhet', 5000));
    }

    public function test_status_cards_show_wallet_warning_parcels_on_the_way_and_unsettled_cod(): void
    {
        $this->enableSteadfast();
        Http::fake(['portal.packzy.com/api/v1/get_balance' => Http::response(['status' => 200, 'current_balance' => 300], 200)]);

        $this->makeOrder('LTF-DLV-1', ['status' => 'shipped', 'courier_provider' => 'steadfast', 'consignment_id' => '11']);
        $this->makeOrder('LTF-DLV-2', ['status' => 'delivered', 'courier_provider' => 'steadfast', 'consignment_id' => '12', 'delivery_fee_bdt' => 60]);

        $card = app(DeliveryReport::class)->cards()['steadfast'];

        $this->assertSame(300.0, $card['wallet']);
        $this->assertTrue($card['low_wallet']);
        $this->assertSame(1, $card['in_transit']);
        $this->assertSame(1, $card['cod_pending_orders']);
        $this->assertSame(1580 - 60, $card['cod_pending_bdt']);
    }

    public function test_marking_money_received_skips_orders_that_are_not_delivered(): void
    {
        $delivered = $this->makeOrder('LTF-DLV-3', ['status' => 'delivered', 'courier_provider' => 'pathao', 'delivery_fee_bdt' => 80]);
        $shipped = $this->makeOrder('LTF-DLV-4', ['status' => 'shipped', 'courier_provider' => 'pathao']);
        $this->actingAs($this->admin);

        Livewire::test(DeliveryCostReport::class)
            ->selectTableRecords([$delivered->id, $shipped->id])
            ->callAction(TestAction::make('settleCod')->table()->bulk(), ['reference' => 'PATHAO-INV-77'])
            ->assertNotified('1 order(s) marked as money received');

        $delivered->refresh();
        $this->assertNotNull($delivered->cod_settled_at);
        $this->assertSame(1580 - 80, $delivered->cod_settled_amount_bdt);
        $this->assertSame('PATHAO-INV-77', $delivered->cod_settlement_reference);
        $this->assertSame($this->admin->id, $delivered->cod_settled_by);
        $this->assertNull($shipped->fresh()->cod_settled_at);
        $this->assertSame(0, app(DeliveryReport::class)->unsettledCodQuery()->count());
    }

    public function test_monthly_costs_compare_customer_charge_with_courier_fee(): void
    {
        $this->makeOrder('LTF-DLV-5', ['status' => 'delivered', 'courier_provider' => 'pathao', 'shipping_bdt' => 80, 'delivery_fee_bdt' => 110, 'handed_to_courier_at' => now()]);
        $this->makeOrder('LTF-DLV-6', ['status' => 'shipped', 'courier_provider' => 'pathao', 'shipping_bdt' => 150, 'delivery_fee_bdt' => 120, 'handed_to_courier_at' => now()]);

        $row = app(DeliveryReport::class)->monthlyCosts()->firstWhere('provider', 'pathao');

        $this->assertSame(['month' => now()->format('Y-m'), 'provider' => 'pathao', 'orders' => 2, 'customer_paid' => 230, 'courier_cost' => 230, 'difference' => 0], $row);
        $this->actingAs($this->admin)->get(DeliveryCostReport::getUrl())->assertOk()->assertSee('LTF-DLV-5');
    }

    public function test_bulk_assign_sends_only_ready_orders_to_the_courier(): void
    {
        $this->enableSteadfast();
        Http::fake([
            'portal.packzy.com/api/v1/get_balance' => Http::response(['status' => 200, 'current_balance' => 5000], 200),
            'portal.packzy.com/api/v1/create_order' => Http::sequence()
                ->push(['status' => 200, 'consignment' => ['consignment_id' => 501, 'tracking_code' => 'T1', 'status' => 'in_review']], 200)
                ->push(['status' => 200, 'consignment' => ['consignment_id' => 502, 'tracking_code' => 'T2', 'status' => 'in_review']], 200),
        ]);
        $ready = $this->makeOrder('LTF-DLV-7', ['status' => 'processing']);
        $checked = $this->makeOrder('LTF-DLV-8', ['status' => 'quality_checked']);
        $pending = $this->makeOrder('LTF-DLV-9', ['status' => 'pending_confirmation']);
        $this->actingAs($this->admin);

        Livewire::test(ListOrders::class)
            ->selectTableRecords([$ready->id, $checked->id, $pending->id])
            ->callAction(TestAction::make('bulkAssignCourier')->table()->bulk(), ['provider' => 'steadfast'])
            ->assertNotified('2 order(s) sent to the courier');

        $this->assertSame('shipped', $ready->fresh()->status);
        $this->assertSame('shipped', $checked->fresh()->status);
        $this->assertNotNull($ready->fresh()->courier_synced_at);
        $this->assertNull($pending->fresh()->consignment_id);
        Http::assertSentCount(3);
    }

    public function test_bulk_packing_slips_download_one_pdf(): void
    {
        $first = $this->makeOrder('LTF-DLV-10', ['status' => 'processing']);
        $second = $this->makeOrder('LTF-DLV-11', ['status' => 'processing']);
        $this->actingAs($this->admin);

        Livewire::test(ListOrders::class)
            ->selectTableRecords([$first->id, $second->id])
            ->callAction(TestAction::make('bulkPackingSlips')->table()->bulk())
            ->assertFileDownloaded();
    }

    public function test_sync_command_updates_parcels_on_the_way(): void
    {
        $this->enableSteadfast();
        Http::fake(['portal.packzy.com/api/v1/status_by_cid/*' => Http::response(['status' => 200, 'delivery_status' => 'delivered'], 200)]);
        $order = $this->makeOrder('LTF-DLV-12', ['status' => 'shipped', 'courier_provider' => 'steadfast', 'consignment_id' => '777']);
        $delivered = $this->makeOrder('LTF-DLV-13', ['status' => 'delivered', 'courier_provider' => 'steadfast', 'consignment_id' => '778']);

        $this->artisan('couriers:sync')
            ->expectsOutput('Checked 1 parcels: 1 changed status, 0 failed.')
            ->assertSuccessful();

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->courier_synced_at);
        $this->assertNull($delivered->fresh()->courier_synced_at);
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeOrder(string $number, array $attributes): Order
    {
        $order = Order::query()->create($attributes + [
            'number' => $number,
            'customer_name' => 'Test Customer',
            'phone' => '01712345678',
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
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_name' => 'Test Saree',
            'product_slug' => 'test-saree',
            'stitching' => 'unstitched',
            'unit_price_bdt' => 2000,
            'quantity' => 1,
        ]);

        return $order;
    }
}
