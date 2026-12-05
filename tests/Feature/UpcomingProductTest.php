<?php

namespace Tests\Feature;

use App\Mail\TemplatedMail;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockAlert;
use App\Services\StockAlertNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UpcomingProductTest extends TestCase
{
    use RefreshDatabase;

    protected Product $template;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        StockAlert::query()->delete();
        $this->template = Product::query()->published()->firstOrFail();
    }

    public function test_upcoming_product_is_visible_but_not_purchasable(): void
    {
        $product = $this->makeUpcoming();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Coming soon', false)
            ->assertSee('Get notified when this piece launches.', false)
            ->assertSee('Notify me', false)
            ->assertDontSee('Buy Now', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($product->name, false);

        $this->postJson(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'stitching' => 'unstitched',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('product_id');
    }

    public function test_notify_me_on_upcoming_creates_waiting_alert(): void
    {
        $product = $this->makeUpcoming();

        $this->post(route('stock-alerts.store', $product), [
            'email' => 'wait@example.com',
            'phone' => '01712345678',
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $alert = StockAlert::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame(StockAlert::STATUS_WAITING, $alert->status);
        $this->assertSame('wait@example.com', $alert->email);
    }

    public function test_publishing_upcoming_product_notifies_waiting_alerts(): void
    {
        Mail::fake();
        Setting::setValue('stock_alerts', 'mode', StockAlertNotifier::MODE_AUTOMATIC);

        $product = $this->makeUpcoming(['track_inventory' => true, 'stock_qty' => 5]);

        $this->post(route('stock-alerts.store', $product), [
            'email' => 'launch@example.com',
            'name' => 'Nusrat',
        ])->assertSessionHasNoErrors();

        $product->update(['status' => 'published', 'published_at' => now()]);

        Mail::assertQueued(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('launch@example.com'));
        $this->assertSame(StockAlert::STATUS_DONE, StockAlert::query()->where('email', 'launch@example.com')->value('status'));
    }

    public function test_draft_and_archived_upcoming_are_not_confused_with_visibility(): void
    {
        $draft = $this->makeUpcoming(['status' => 'draft', 'slug' => 'draft-piece', 'sku' => 'DRF-1']);
        $archived = $this->makeUpcoming(['status' => 'archived', 'slug' => 'arch-piece', 'sku' => 'ARC-1']);

        $this->get(route('products.show', $draft))->assertNotFound();
        $this->get(route('products.show', $archived))->assertNotFound();

        $this->assertFalse(
            Product::query()->visibleOnStorefront()->whereKey([$draft->id, $archived->id])->exists()
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeUpcoming(array $attributes = []): Product
    {
        $product = $this->template->replicate(['catalog_pdf']);
        $product->fill($attributes + [
            'name' => 'Upcoming Teaser',
            'status' => 'upcoming',
            'expected_at' => now()->addWeeks(2),
            'published_at' => null,
            'track_inventory' => true,
            'stock_qty' => 0,
        ]);
        $product->sku = $attributes['sku'] ?? 'UPC-'.uniqid();
        $product->slug = $attributes['slug'] ?? 'upcoming-'.uniqid();
        $product->save();

        return $product->fresh();
    }
}
