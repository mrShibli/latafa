<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\SitemapBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_expose_hreflang_pairs(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('hreflang="en"', $html);
        $this->assertStringContainsString('hreflang="bn"', $html);
        $this->assertStringContainsString('hreflang="x-default"', $html);
        $this->assertStringContainsString('/bn"', $html);
    }

    public function test_bangla_product_url_keeps_slug_and_sets_locale(): void
    {
        $product = Product::query()->published()->first();
        $this->assertNotNull($product);

        $this->get(route('bn.products.show', $product))
            ->assertOk()
            ->assertSessionHas('locale', 'bn')
            ->assertSee('hreflang="en"', false);
    }

    public function test_track_order_is_noindex(): void
    {
        $this->get(route('orders.track'))
            ->assertOk()
            ->assertSee('noindex', false);
    }

    public function test_sitemap_includes_bangla_urls(): void
    {
        $urls = collect(app(SitemapBuilder::class)->collectAllUrls())->pluck('loc');

        $this->assertTrue($urls->contains(fn (string $loc): bool => str_ends_with(parse_url($loc, PHP_URL_PATH) ?: '', '/bn') || str_contains($loc, '/bn/')));
        $this->assertTrue($urls->contains(fn (string $loc): bool => str_contains($loc, '/products/')));
        $this->assertTrue($urls->contains(fn (string $loc): bool => str_contains($loc, '/bn/products/')));
    }
}
