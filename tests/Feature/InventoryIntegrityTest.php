<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\RelationManagers\OrderItemsRelationManager;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Courier\CourierCredentials;
use App\Services\InventoryService;
use App\Services\OrderStatusService;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->product = Product::query()->published()->firstOrFail();
        $this->product->update(['track_inventory' => true, 'stock_qty' => 3, 'is_stitched_available' => true]);
    }

    public function test_checkout_counts_stitched_and_unstitched_lines_of_one_product_together(): void
    {
        $this->putInCart([
            ['stitching' => 'unstitched', 'quantity' => 2],
            ['stitching' => 'stitched', 'size' => 'M', 'quantity' => 2],
        ]);

        $this->post(route('checkout.store'), $this->checkoutPayload())
            ->assertSessionHasErrors('cart');

        $this->assertSame(3, $this->product->fresh()->stock_qty);
        $this->assertSame(0, Order::query()->where('customer_name', 'Stock Tester')->count());
    }

    public function test_second_buyer_of_the_last_piece_is_refused_without_creating_an_order(): void
    {
        $this->product->update(['stock_qty' => 1]);
        $first = $this->placeOrder(1);

        $this->expectException(InsufficientStockException::class);

        try {
            $second = Order::query()->create($this->orderAttributes('LTF-RACE-2'));
            $second->items()->create($this->itemAttributes(1));
            app(InventoryService::class)->deductForOrder($second);
        } finally {
            $this->assertNotNull($first->fresh()->stock_deducted_at);
            $this->assertSame(0, $this->product->fresh()->stock_qty);
        }
    }

    public function test_cancel_restores_stock_once_even_if_return_is_attempted_afterwards(): void
    {
        $order = $this->placeOrder(2);
        $this->assertSame(1, $this->product->fresh()->stock_qty);

        app(OrderStatusService::class)->transition($order, 'cancelled');
        app(OrderStatusService::class)->transition($order->fresh(), 'cancelled');

        $this->assertSame(3, $this->product->fresh()->stock_qty);

        $this->expectException(\InvalidArgumentException::class);
        app(InventoryService::class)->receiveReturn($order->fresh(), [$order->items()->first()->id => ['sellable' => 2]]);
    }

    public function test_cancelling_from_the_edit_form_restores_stock(): void
    {
        $order = $this->placeOrder(2);
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['status' => 'cancelled'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(3, $this->product->fresh()->stock_qty);
    }

    public function test_cancel_after_courier_handover_does_not_restock_automatically(): void
    {
        $order = $this->placeOrder(1);
        $order->update(['status' => 'shipped', 'handed_to_courier_at' => now(), 'courier_provider' => 'steadfast', 'consignment_id' => 'SF-1']);

        app(OrderStatusService::class)->transition($order->fresh(), 'cancelled');

        $this->assertSame(2, $this->product->fresh()->stock_qty);
        $this->assertTrue($order->fresh()->holdsStock());
    }

    public function test_courier_returned_status_changes_no_stock(): void
    {
        CourierCredentials::save([
            'default_provider' => 'steadfast',
            'pathao_enabled' => false,
            'pathao_environment' => 'sandbox',
            'pathao_default_weight' => 0.5,
            'pathao_delivery_type' => 48,
            'steadfast_enabled' => true,
            'steadfast_webhook_secret' => 'hook',
            'steadfast_delivery_type' => 0,
        ]);
        $order = $this->placeOrder(1);
        $order->update(['status' => 'shipped', 'courier_provider' => 'steadfast', 'consignment_id' => '991']);

        $this->postJson('/webhooks/steadfast', ['consignment_id' => '991', 'delivery_status' => 'cancelled'], ['Authorization' => 'Bearer hook'])
            ->assertOk();

        $this->assertSame('returned', $order->fresh()->status);
        $this->assertSame(2, $this->product->fresh()->stock_qty);
    }

    public function test_cancelled_order_cannot_be_moved_to_delivered_by_a_webhook(): void
    {
        $order = $this->placeOrder(1);
        app(OrderStatusService::class)->transition($order, 'cancelled');

        $this->assertFalse(OrderStatusService::canTransition($order->fresh(), 'delivered'));
    }

    public function test_cancel_gives_the_coupon_use_back_once(): void
    {
        $coupon = Coupon::query()->create(['code' => 'BACK1', 'type' => 'fixed', 'value' => 100, 'min_subtotal' => 0, 'is_active' => true, 'used_count' => 1]);
        $order = $this->placeOrder(1);
        $order->update(['promo_code' => 'BACK1']);

        app(OrderStatusService::class)->transition($order->fresh(), 'cancelled');
        app(OrderStatusService::class)->releaseCoupon($order->fresh());

        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_order_holding_stock_cannot_be_deleted(): void
    {
        $order = $this->placeOrder(1);

        $order->delete();

        $this->assertModelExists($order);
    }

    public function test_order_numbers_come_from_a_counter_and_never_repeat(): void
    {
        $numbers = collect(range(1, 5))->map(fn (): string => Order::generateNumber());

        $this->assertCount(5, $numbers->unique());
        $this->assertMatchesRegularExpression('/^LTF-\d+$/', $numbers->first());
    }

    public function test_adding_a_line_in_admin_deducts_stock_and_updates_totals(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());
        $order = $this->placeOrder(1);

        Livewire::test(OrderItemsRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditOrder::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'product_id' => $this->product->id,
                'product_name' => $this->product->name,
                'stitching' => 'unstitched',
                'unit_price_bdt' => 1000,
                'quantity' => 2,
            ])
            ->assertHasNoFormErrors();

        $this->assertSame(0, $this->product->fresh()->stock_qty);
        $this->assertSame(1000 * 2 + $this->product->price_bdt, $order->fresh()->subtotal_bdt);
    }

    public function test_admin_can_select_products_when_creating_an_order(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());
        $this->product->update(['price_bdt' => 1500, 'stock_qty' => 5]);

        Livewire::test(CreateOrder::class)
            ->assertFormFieldExists('items')
            ->fillForm([
                'customer_name' => 'Phone Order Buyer',
                'phone' => '01799998888',
                'district' => 'Gazipur',
                'address' => 'Board Bazar',
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'shipping_bdt' => 80,
                'discount_bdt' => 0,
                'advance_bdt' => 0,
                'status' => 'pending_confirmation',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'product_name' => $this->product->name,
                        'product_slug' => $this->product->slug,
                        'stitching' => 'unstitched',
                        'unit_price_bdt' => 1500,
                        'quantity' => 2,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $order = Order::query()->where('customer_name', 'Phone Order Buyer')->first();
        $this->assertNotNull($order);
        $this->assertCount(1, $order->items);
        $this->assertSame(3000, $order->subtotal_bdt);
        $this->assertSame(3080, $order->total_bdt);
        $this->assertSame(3, $this->product->fresh()->stock_qty);
        $this->assertNotNull($order->stock_deducted_at);
    }

    public function test_stock_count_records_the_difference_and_balance(): void
    {
        $movement = app(InventoryService::class)->setCountedQuantity($this->product, 7, 'Shelf count');

        $this->assertSame(4, $movement->delta);
        $this->assertSame(7, $movement->balance_after);
        $this->assertSame(7, $this->product->fresh()->stock_qty);
    }

    public function test_tracked_product_in_stock_flag_follows_quantity(): void
    {
        $this->product->update(['stock_qty' => 0, 'in_stock' => true]);

        $this->assertFalse($this->product->fresh()->in_stock);
    }

    protected function placeOrder(int $quantity): Order
    {
        $order = Order::query()->create($this->orderAttributes('LTF-T-'.uniqid()));
        $order->items()->create($this->itemAttributes($quantity));
        app(InventoryService::class)->deductForOrder($order);

        return $order->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function orderAttributes(string $number): array
    {
        return [
            'number' => $number,
            'customer_name' => 'Stock Tester',
            'phone' => '01712345678',
            'district' => 'Gazipur',
            'is_dhaka_metro' => false,
            'address' => 'House 1',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'subtotal_bdt' => $this->product->price_bdt,
            'shipping_bdt' => 0,
            'discount_bdt' => 0,
            'total_bdt' => $this->product->price_bdt,
            'status' => 'processing',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function itemAttributes(int $quantity): array
    {
        return [
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'stitching' => 'unstitched',
            'unit_price_bdt' => $this->product->price_bdt,
            'quantity' => $quantity,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    protected function putInCart(array $lines): void
    {
        $cart = [];
        foreach ($lines as $index => $line) {
            $cart[$this->product->id.'-'.$index] = [
                'product_id' => $this->product->id,
                'name' => $this->product->name,
                'slug' => $this->product->slug,
                'price' => $this->product->price_bdt,
                'image' => $this->product->primary_image,
                'size' => null,
            ] + $line;
        }

        session(['cart' => $cart]);
    }

    /**
     * @return array<string, string>
     */
    protected function checkoutPayload(): array
    {
        return [
            'customer_name' => 'Stock Tester',
            'phone' => '01712345678',
            'district' => 'Gazipur',
            'address' => 'House 1',
        ];
    }
}
