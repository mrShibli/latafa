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

    public function test_default_locale_is_bangla_and_switch_persists(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('বাং', false);

        $this->get(route('home', ['lang' => 'en']))
            ->assertOk()
            ->assertSessionHas('locale', 'en');

        $this->assertSame('en', app()->getLocale());

        $this->get(route('home', ['lang' => 'bn']))
            ->assertSessionHas('locale', 'bn');
    }

    public function test_product_falls_back_to_english_name_when_bn_empty(): void
    {
        $product = Product::query()->published()->first();
        $this->assertNotNull($product);

        $product->update([
            'name' => 'English Only Piece',
            'name_bn' => null,
        ]);

        $this->withSession(['locale' => 'bn'])
            ->get(route('products.show', $product))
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

        $this->withSession(['locale' => 'bn'])
            ->get(route('products.show', $product))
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
            ->assertSee(route('wholesale'), false);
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
