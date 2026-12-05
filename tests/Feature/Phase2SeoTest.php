<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Setting;
use App\Services\SitemapBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_bangla_product_uses_self_referencing_canonical(): void
    {
        $product = Product::query()->published()->first();
        $this->assertNotNull($product);

        $bnUrl = route('bn.products.show', $product);

        $this->get($bnUrl)
            ->assertOk()
            ->assertSee('rel="canonical" href="'.$bnUrl.'"', false)
            ->assertSee('hreflang="en"', false)
            ->assertSee('hreflang="bn"', false);
    }

    public function test_noindex_product_is_excluded_from_sitemap_and_sends_robots(): void
    {
        $product = Product::query()->published()->first();
        $this->assertNotNull($product);

        $product->update([
            'robots_index' => false,
            'robots_follow' => true,
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('name="robots" content="noindex,follow"', false);

        $urls = collect(app(SitemapBuilder::class)->collectAllUrls())->pluck('loc');
        $this->assertFalse($urls->contains(route('products.show', $product)));
        $this->assertFalse($urls->contains(route('bn.products.show', $product)));
    }

    public function test_canonical_override_is_respected(): void
    {
        $product = Product::query()->published()->first();
        $this->assertNotNull($product);

        $override = 'https://example.com/canonical-override';
        $product->update(['canonical_url' => $override]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('rel="canonical" href="'.$override.'"', false);
    }

    public function test_custom_cms_pages_appear_in_sitemap_pages_group(): void
    {
        $page = Page::query()->create([
            'slug' => 'eid-edit-landing',
            'title' => 'Eid Edit',
            'is_published' => true,
            'meta_title' => 'Eid Edit',
            'meta_description' => 'Seasonal landing',
            'robots_index' => true,
            'robots_follow' => true,
        ]);

        $grouped = app(SitemapBuilder::class)->collectGroupedUrls(
            app(SitemapBuilder::class)->options()
        );

        $locs = collect($grouped['pages'] ?? [])->pluck('loc');
        $this->assertTrue($locs->contains(route('pages.show', $page->slug)));
        $this->assertTrue($locs->contains(route('bn.pages.show', $page->slug)));
    }

    public function test_inactive_redirects_are_ignored(): void
    {
        Redirect::query()->updateOrCreate(
            ['from_path' => '/legacy-inactive'],
            ['to_path' => '/about', 'status_code' => 301, 'is_active' => false]
        );

        $this->get('/legacy-inactive')->assertNotFound();
    }

    public function test_active_redirect_still_works(): void
    {
        Redirect::query()->updateOrCreate(
            ['from_path' => '/legacy-active'],
            ['to_path' => '/about', 'status_code' => 301, 'is_active' => true]
        );

        $this->get('/legacy-active')->assertRedirect('/about');
    }

    public function test_redirect_loop_detection(): void
    {
        Redirect::query()->create([
            'from_path' => '/a',
            'to_path' => '/b',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $this->assertTrue(Redirect::wouldLoop('/b', '/a'));
        $this->assertFalse(Redirect::wouldLoop('/c', '/about'));
        $this->assertTrue(Redirect::wouldLoop('/same', '/same'));
    }

    public function test_home_jsonld_uses_brand_settings(): void
    {
        Setting::setMany('seo', [
            'organization_name' => 'Latafa Org',
            'default_meta_description' => 'Org description for schema.',
        ]);
        Setting::setValue('general', 'brand_name', 'Latafa Brand');

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('Latafa Org', $html);
        $this->assertStringContainsString('Org description for schema.', $html);
    }

    public function test_seo_audit_persists_summary(): void
    {
        $this->artisan('seo:audit', ['--write' => true])->assertSuccessful();

        $seo = Setting::group('seo');
        $this->assertNotEmpty($seo['last_audit_at'] ?? null);
        $this->assertIsArray($seo['last_audit_findings'] ?? null);
        $this->assertGreaterThan(0, (int) ($seo['last_audit_pass'] ?? 0));
    }
}
