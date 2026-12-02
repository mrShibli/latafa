<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Manual paper checklist (browser):
 * - PDP Buy Now → checkout → place COD → success → track with phone
 * - Add to Bag → drawer qty → Bag icon → checkout
 * - Empty Bag icon → empty drawer + shop link
 * - OOS product: no Add CTA; stitched size required
 * - BN locale: Bag / Checkout / Buy Now strings
 */
class StorefrontCartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cart_add_happy_path_returns_public_image(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update([
            'track_inventory' => true,
            'stock_qty' => 5,
            'status' => 'published',
        ]);

        $response = $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ]);

        $response->assertOk()
            ->assertJsonPath('items.0.product_id', $product->id)
            ->assertJsonPath('items.0.quantity', 1);

        $image = $response->json('items.0.image');
        $this->assertNotEmpty($image);
    }

    public function test_cart_rejects_out_of_stock(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update([
            'track_inventory' => true,
            'stock_qty' => 0,
            'status' => 'published',
        ]);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertStatus(422);
    }

    public function test_cart_rejects_draft_product(): void
    {
        $product = Product::query()->firstOrFail();
        $product->update(['status' => 'draft']);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertStatus(422);
    }

    public function test_cart_caps_merged_quantity_at_ten(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update([
            'track_inventory' => true,
            'stock_qty' => 50,
            'status' => 'published',
        ]);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 10,
            'stitching' => 'unstitched',
        ])->assertOk();

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertStatus(422);
    }

    public function test_cart_requires_size_for_stitched(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update([
            'is_stitched_available' => true,
            'track_inventory' => true,
            'stock_qty' => 5,
            'enabled_sizes' => ['S', 'M'],
            'status' => 'published',
        ]);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'stitched',
        ])->assertStatus(422);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'stitched',
            'size' => 'M',
        ])->assertOk();
    }

    public function test_empty_checkout_redirects_home_with_status(): void
    {
        $this->get(route('checkout.show'))
            ->assertRedirect(route('home'));

        $this->followingRedirects()
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Your bag is empty', false);
    }

    public function test_checkout_prefills_authenticated_user(): void
    {
        $user = User::factory()->create([
            'name' => 'Prefill User',
            'email' => 'prefill-'.uniqid().'@example.com',
            'phone' => '018'.random_int(10000000, 99999999),
        ]);

        $product = Product::query()->published()->firstOrFail();
        $product->update(['track_inventory' => true, 'stock_qty' => 5, 'status' => 'published']);

        $this->actingAs($user)->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertOk();

        $this->actingAs($user)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Prefill User', false)
            ->assertSee($user->phone, false)
            ->assertSee($user->email, false);
    }

    public function test_invalid_promo_returns_validation_error(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update(['track_inventory' => true, 'stock_qty' => 5, 'status' => 'published']);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertOk();

        $this->from(route('checkout.show'))
            ->post(route('checkout.store'), [
                'customer_name' => 'Promo Tester',
                'phone' => '01712345678',
                'district' => 'Dhaka Metro - Gulshan / Banani / Baridhara',
                'address' => 'House 1, Road 2',
                'promo_code' => 'NOTREAL',
            ])
            ->assertSessionHasErrors('promo_code');
    }

    public function test_checkout_places_order_without_payment_method(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update(['track_inventory' => true, 'stock_qty' => 5, 'status' => 'published', 'price_bdt' => 2000]);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertOk();

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'No Pay User',
            'phone' => '01712345679',
            'district' => 'Dhaka Metro - Gulshan / Banani / Baridhara',
            'address' => 'House 1, Road 2',
        ]);

        $order = Order::query()->where('phone', '01712345679')->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $response->assertRedirect(route('orders.success', $order));
    }

    public function test_cod_blocked_user_cannot_place_order(): void
    {
        $user = User::factory()->create([
            'cod_blocked' => true,
            'phone' => '018'.random_int(10000000, 99999999),
        ]);

        $product = Product::query()->published()->firstOrFail();
        $product->update(['track_inventory' => true, 'stock_qty' => 5, 'status' => 'published']);

        $this->actingAs($user)->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertOk();

        $this->actingAs($user)
            ->from(route('checkout.show'))
            ->post(route('checkout.store'), [
                'customer_name' => $user->name,
                'phone' => $user->phone,
                'district' => 'Dhaka Metro - Gulshan / Banani / Baridhara',
                'address' => 'House 1, Road 2',
            ])
            ->assertSessionHasErrors('cart');
    }

    public function test_order_success_requires_session_token(): void
    {
        $order = Order::query()->create([
            'number' => 'LTF-TEST-SEC',
            'customer_name' => 'Secure User',
            'phone' => '01712345678',
            'district' => 'Dhaka Metro - Gulshan / Banani / Baridhara',
            'is_dhaka_metro' => true,
            'address' => 'House 1',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'subtotal_bdt' => 1000,
            'shipping_bdt' => 80,
            'discount_bdt' => 0,
            'total_bdt' => 1080,
            'status' => 'processing',
        ]);

        $this->get(route('orders.success', $order))
            ->assertRedirect(route('orders.track', ['number' => $order->number]));

        $this->get(route('orders.track', ['number' => $order->number]))
            ->assertOk()
            ->assertDontSee($order->phone);

        session()->put('order_placed_'.$order->number, true);

        $this->get(route('orders.success', $order))
            ->assertOk()
            ->assertSee($order->number, false);
    }

    public function test_track_order_with_number_and_phone(): void
    {
        $order = Order::query()->create([
            'number' => 'LTF-TRACK-1',
            'customer_name' => 'Track User',
            'phone' => '01799998888',
            'district' => 'Gazipur',
            'is_dhaka_metro' => false,
            'address' => 'House 9',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'subtotal_bdt' => 2000,
            'shipping_bdt' => 150,
            'discount_bdt' => 0,
            'total_bdt' => 2150,
            'status' => 'shipped',
            'handed_to_courier_at' => now(),
        ]);

        $this->get(route('orders.track', ['number' => $order->number, 'phone' => $order->phone]))
            ->assertOk()
            ->assertSee($order->number, false)
            ->assertSee('01799998888', false);

        $this->post(route('orders.track.submit'), [
            'number' => $order->number,
            'phone' => $order->phone,
        ])->assertOk()->assertSee('Handed to courier', false);
    }

    public function test_product_and_checkout_pages_load(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update(['track_inventory' => true, 'stock_qty' => 3, 'status' => 'published']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Buy Now', false)
            ->assertSee('Add to Bag', false);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertOk();

        $this->get(route('checkout.show'))->assertOk();
    }
}
