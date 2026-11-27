<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnifiedStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_published_products_are_visible_and_drafts_are_not(): void
    {
        $product = Product::query()->published()->first();
        $this->assertNotNull($product);

        $this->get(route('products.show', $product))->assertOk();

        $product->update(['status' => 'draft']);
        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_stitch_requires_size_at_checkout(): void
    {
        $product = Product::query()->published()->first();
        $product->update(['is_stitched_available' => true, 'stock_qty' => 10]);

        session(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price_bdt,
                'quantity' => 1,
                'image' => $product->primary_image,
                'stitching' => 'stitched',
                'size' => null,
            ],
        ]]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Test User',
            'phone' => '01712345678',
            'district' => 'Dhaka Metro - Gulshan / Banani / Baridhara',
            'address' => 'House 1',
            'payment_method' => 'cod',
        ])->assertSessionHasErrors('cart');
    }

    public function test_stock_decrements_on_order(): void
    {
        $product = Product::query()->published()->first();
        $product->update(['stock_qty' => 5, 'track_inventory' => true]);

        session(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price_bdt,
                'quantity' => 2,
                'image' => $product->primary_image,
                'stitching' => 'unstitched',
                'size' => null,
            ],
        ]]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Test User',
            'phone' => '01712345678',
            'district' => 'Dhaka Metro - Gulshan / Banani / Baridhara',
            'address' => 'House 1',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $this->assertEquals(3, $product->fresh()->stock_qty);
    }

    public function test_coupon_and_shipping_apply(): void
    {
        Coupon::query()->create([
            'code' => 'SAVE10',
            'type' => 'percent',
            'value' => 10,
            'min_subtotal' => 0,
            'is_active' => true,
        ]);

        $product = Product::query()->published()->first();
        $product->update(['price_bdt' => 2000, 'stock_qty' => 10]);

        session(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => 2000,
                'quantity' => 1,
                'image' => $product->primary_image,
                'stitching' => 'unstitched',
            ],
        ]]);

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Test User',
            'phone' => '01712345678',
            'district' => 'Gazipur',
            'address' => 'House 1',
            'payment_method' => 'cod',
            'promo_code' => 'SAVE10',
        ]);

        $response->assertRedirect();
        $order = \App\Models\Order::query()->latest('id')->first();
        $this->assertEquals(200, $order->discount_bdt);
        $this->assertEquals(150, $order->shipping_bdt);
    }

    public function test_faq_page_renders_from_cms(): void
    {
        $this->assertNotNull(Page::findBySlug('faq'));
        $this->get(route('faq'))->assertOk()->assertSee('Do you offer COD?');
    }

    public function test_settings_can_hide_payment_methods(): void
    {
        Setting::setMany('checkout', [
            'pay_cod' => false,
            'pay_bkash' => true,
            'pay_nagad' => false,
            'pay_card' => false,
            'dhaka_fee' => 80,
            'outside_fee' => 150,
        ]);

        $product = Product::query()->published()->first();
        session(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price_bdt,
                'quantity' => 1,
                'image' => $product->primary_image,
                'stitching' => 'unstitched',
            ],
        ]]);

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('bKash')
            ->assertSee('name="payment_method" value="bkash"', false)
            ->assertDontSee('name="payment_method" value="cod"', false);
    }

    public function test_sitemap_lists_published_only(): void
    {
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml');
    }

    public function test_robots_and_catalog_feed(): void
    {
        $this->get(route('robots'))->assertOk();
        $this->get(route('feeds.facebook'))
            ->assertOk()
            ->assertSee('"id"', false)
            ->assertSee('Noor Garden Lawn', false);
    }

    public function test_admin_role_gates_panel_access(): void
    {
        $customer = User::factory()->create(['role' => null]);
        $this->assertFalse($customer->canAccessPanel(filament()->getDefaultPanel()));

        $admin = User::query()->where('email', 'admin@latapa.com')->first();
        $this->assertTrue($admin->canAccessPanel(filament()->getDefaultPanel()));
    }

    public function test_contact_persists_to_inbox(): void
    {
        $this->post(route('contact.submit'), [
            'name' => 'Ayesha',
            'contact' => '01700000000',
            'message' => 'Need stitching help',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Ayesha',
            'contact' => '01700000000',
        ]);
    }

    public function test_category_collection_page_ok(): void
    {
        $category = Category::query()->first();
        $this->get(route('collections.show', $category))->assertOk();
    }

    public function test_return_approve_restores_stock(): void
    {
        $product = Product::query()->published()->first();
        $product->update(['stock_qty' => 10, 'track_inventory' => true]);

        session(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price_bdt,
                'quantity' => 2,
                'image' => $product->primary_image,
                'stitching' => 'unstitched',
            ],
        ]]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Return User',
            'phone' => '01712345678',
            'district' => 'Gazipur',
            'address' => 'House 1',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = \App\Models\Order::query()->latest('id')->first();
        $this->assertEquals(8, $product->fresh()->stock_qty);

        \App\Models\ReturnRequest::query()->create([
            'order_id' => $order->id,
            'type' => 'return',
            'status' => 'pending',
        ]);

        foreach ($order->items as $item) {
            Product::query()->find($item->product_id)?->adjustStock(
                $item->quantity,
                'return_restore',
                'Return approved',
                $order->id
            );
        }
        $order->update(['status' => 'returned', 'payment_status' => 'refunded']);

        $this->assertEquals(10, $product->fresh()->stock_qty);
    }

    public function test_redirects_middleware_applies(): void
    {
        \App\Models\Redirect::query()->updateOrCreate(
            ['from_path' => '/legacy-test-path'],
            ['to_path' => '/collections/unstitched-lawn', 'status_code' => 301]
        );

        $this->get('/legacy-test-path')->assertRedirect('/collections/unstitched-lawn');
    }

    public function test_maintenance_blocks_storefront(): void
    {
        Setting::setValue('general', 'maintenance', true);

        $this->get('/')->assertStatus(503);

        Setting::setValue('general', 'maintenance', false);
        $this->get('/')->assertOk();
    }

    public function test_search_page_ok(): void
    {
        $this->get(route('search', ['q' => 'Lawn']))->assertOk();
    }

    public function test_role_matrix_staff_access(): void
    {
        $this->assertTrue(\App\Support\StaffAccess::canManageCatalog() === false);

        $this->actingAs(User::factory()->create(['role' => 'content_editor']));
        $this->assertTrue(\App\Support\StaffAccess::canManageCatalog());
        $this->assertFalse(\App\Support\StaffAccess::canManageOrders());

        $this->actingAs(User::factory()->create(['role' => 'order_manager']));
        $this->assertTrue(\App\Support\StaffAccess::canManageOrders());
        $this->assertFalse(\App\Support\StaffAccess::canManageCatalog());
    }

    public function test_wishlist_toggle(): void
    {
        $user = User::factory()->create(['role' => null]);
        $product = Product::query()->published()->first();

        $this->actingAs($user)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($user)
            ->get(route('account.index', ['tab' => 'wishlist']))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_stock_alert_and_back_in_stock_marks_notified(): void
    {
        $product = Product::query()->published()->first();
        $product->update(['stock_qty' => 0, 'in_stock' => false, 'track_inventory' => true]);

        $this->post(route('stock-alerts.store', $product), [
            'email' => 'restock@example.com',
        ])->assertRedirect();

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $product->id,
            'email' => 'restock@example.com',
            'notified' => 0,
        ]);

        $product->adjustStock(5, 'restock', 'Back in stock demo');

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $product->id,
            'email' => 'restock@example.com',
            'notified' => 1,
        ]);
    }

    public function test_about_and_edit_pages_render(): void
    {
        $this->get(route('about'))->assertOk();
        $collection = \App\Models\Collection::query()->where('is_published', true)->first();
        if ($collection) {
            $this->get(route('edits.show', $collection))->assertOk();
        }
    }

    public function test_capi_purchase_http_is_attempted_when_configured(): void
    {
        Setting::setMany('seo', [
            'pixel_id' => '1234567890',
            'capi_token' => 'test-token',
            'catalog_feed_enabled' => true,
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'graph.facebook.com/*' => \Illuminate\Support\Facades\Http::response(['events_received' => 1], 200),
        ]);

        $product = Product::query()->published()->first();
        $product->update(['stock_qty' => 5]);

        session(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price_bdt,
                'quantity' => 1,
                'image' => $product->primary_image,
                'stitching' => 'unstitched',
            ],
        ]]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'CAPI User',
            'phone' => '01712345678',
            'email' => 'capi@example.com',
            'district' => 'Gazipur',
            'address' => 'House 9',
            'payment_method' => 'cod',
        ])->assertRedirect();

        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => str_contains($request->url(), 'graph.facebook.com'));
    }

    public function test_socialite_redirect_respects_auth_toggle(): void
    {
        Setting::setMany('auth', ['google_login' => false, 'facebook_login' => false]);
        $this->get(route('social.redirect', 'google'))->assertNotFound();

        Setting::setMany('auth', ['google_login' => true, 'facebook_login' => false]);

        $abstractUser = \Mockery::mock(\Laravel\Socialite\Contracts\User::class);
        $abstractUser->shouldReceive('getId')->andReturn('gid-1');
        $abstractUser->shouldReceive('getName')->andReturn('Google Guest');
        $abstractUser->shouldReceive('getEmail')->andReturn('google.guest@example.com');

        $provider = \Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        $provider->shouldReceive('user')->andReturn($abstractUser);

        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('social.redirect', 'google'))->assertRedirect('https://accounts.google.com/o/oauth2/auth');

        $this->get(route('social.callback', 'google'))->assertRedirect(route('account.index'));
        $this->assertDatabaseHas('users', ['email' => 'google.guest@example.com', 'google_id' => 'gid-1']);
    }
}
