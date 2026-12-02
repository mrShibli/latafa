<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\MetaPixel;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StorefrontSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_honeypot_submission_is_not_stored(): void
    {
        $this->post(route('contact.submit'), [
            'name' => 'Bot',
            'contact' => 'bot@example.com',
            'message' => 'Buy now',
            'website' => 'https://spam.example',
        ])->assertRedirect();

        $this->assertDatabaseMissing('contact_messages', ['name' => 'Bot']);
    }

    public function test_contact_form_is_rate_limited(): void
    {
        $before = ContactMessage::query()->count();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('contact.submit'), [
                'name' => 'Visitor '.$attempt,
                'contact' => 'visitor@example.com',
                'message' => 'Hello',
            ])->assertRedirect();
        }

        $this->post(route('contact.submit'), [
            'name' => 'Visitor 6',
            'contact' => 'visitor@example.com',
            'message' => 'Hello',
        ])->assertTooManyRequests();

        $this->assertSame($before + 5, ContactMessage::query()->count());
    }

    public function test_login_is_rate_limited_per_account(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['login' => 'someone@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors('login');
        }

        $this->post(route('login.store'), ['login' => 'someone@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    public function test_checkout_only_exposes_coupons_marked_public(): void
    {
        Coupon::query()->create(['code' => 'VIPSECRET', 'type' => 'percent', 'value' => 30, 'min_subtotal' => 0, 'is_active' => true]);
        Coupon::query()->create(['code' => 'OPEN5', 'type' => 'percent', 'value' => 5, 'min_subtotal' => 0, 'is_active' => true, 'show_on_checkout' => true]);
        $this->putProductInCart();

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('OPEN5')
            ->assertDontSee('VIPSECRET');
    }

    public function test_private_coupon_can_still_be_checked_by_typing_it(): void
    {
        Coupon::query()->create(['code' => 'VIPSECRET', 'type' => 'fixed', 'value' => 300, 'min_subtotal' => 0, 'is_active' => true]);
        $this->putProductInCart();

        $this->postJson(route('checkout.promo'), ['code' => 'vipsecret'])
            ->assertOk()
            ->assertExactJson(['valid' => true, 'coupon' => ['code' => 'VIPSECRET', 'type' => 'fixed', 'value' => 300, 'min_subtotal' => 0]]);

        $this->postJson(route('checkout.promo'), ['code' => 'NOPE'])
            ->assertOk()
            ->assertExactJson(['valid' => false]);
    }

    public function test_capi_token_is_stored_encrypted_and_still_used(): void
    {
        Setting::setValue('seo', 'pixel_id', '1234567890');
        Setting::setSecret('seo', 'capi_token', 'live-token');
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);

        $this->assertStringStartsWith(Setting::ENCRYPTED_PREFIX, Setting::query()->where('group', 'seo')->where('key', 'capi_token')->value('value'));

        MetaPixel::sendCapi('Search', ['search_string' => 'lawn']);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer live-token'));
    }

    public function test_customer_can_reset_password_by_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->post(route('password.email'), ['email' => 'reset@example.com'])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-secret-pass', $user->fresh()->password));
    }

    public function test_reset_request_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    protected function putProductInCart(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update(['track_inventory' => true, 'stock_qty' => 5]);

        $this->postJson('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertOk();
    }
}
