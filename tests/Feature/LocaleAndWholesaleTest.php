<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleAndWholesaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_unprefixed_urls_are_english_and_bn_prefix_is_bangla(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSessionHas('locale', 'en');

        $this->assertSame('en', app()->getLocale());

        $this->get(route('bn.home'))
            ->assertOk()
            ->assertSessionHas('locale', 'bn');

        $this->assertSame('bn', app()->getLocale());
    }

    public function test_legacy_lang_query_redirects_to_prefixed_urls(): void
    {
        $this->get(route('home', ['lang' => 'bn']))
            ->assertRedirect('/bn');

        $this->get(route('bn.home', ['lang' => 'en']))
            ->assertRedirect('/');
    }

    public function test_product_falls_back_to_english_name_when_bn_empty(): void
    {
        $product = Product::query()->published()->first();
        $this->assertNotNull($product);

        $product->update([
            'name' => 'English Only Piece',
            'name_bn' => null,
        ]);

        $this->get(route('bn.products.show', $product))
            ->assertOk()
            ->assertSee('English Only Piece', false);
    }

    public function test_product_shows_bangla_name_when_set(): void
    {
        $product = Product::query()->published()->first();
        $this->assertNotNull($product);

        $product->update([
            'name' => 'English Name',
            'name_bn' => 'বাংলা নাম',
        ]);

        $this->get(route('bn.products.show', $product))
            ->assertOk()
            ->assertSee('বাংলা নাম', false)
            ->assertDontSee('>English Name<', false);
    }

    public function test_wholesale_page_and_footer_link(): void
    {
        Page::query()->updateOrCreate(
            ['slug' => 'wholesale'],
            [
                'title' => 'Wholesale',
                'title_bn' => 'হোলসেল',
                'is_published' => true,
                'meta_title' => 'Wholesale',
            ]
        );

        $this->get(route('wholesale'))
            ->assertOk()
            ->assertSee('wholesale@latafa.com', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="/wholesale"', false);
    }

    public function test_home_uses_latafa_brand_spelling(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        // Old brand/domain spellings must be gone.
        $this->assertStringNotContainsString('Lata'.'pa', $html);
        $this->assertStringNotContainsString('@lata'.'pa.com', $html);
        $this->assertTrue(
            str_contains($html, 'Latafa') || str_contains($html, 'LATAFA'),
            'Expected Latafa or LATAFA brand lockup on home'
        );
    }
}
