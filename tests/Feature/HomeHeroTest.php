<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\HeroSlides;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_one_image_is_shown_still_with_priority_loading(): void
    {
        $this->setHero(['images' => [['image' => '/images/lookbook/hero.webp']], 'crossfade' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('fetchpriority="high"', escape: false)
            ->assertDontSee('heroFader', escape: false)
            ->assertDontSee('data-parallax', escape: false);
    }

    public function test_several_images_crossfade_and_load_the_rest_later(): void
    {
        $this->setHero([
            'images' => [
                ['image' => '/images/lookbook/hero.webp', 'alt' => 'First'],
                ['image' => '/images/lookbook/festive-edit.webp', 'image_mobile' => '/images/lookbook/lookbook-1.webp'],
            ],
            'crossfade' => true,
            'interval' => 8,
            'fade' => 2,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('heroFader({ interval: 8, fade: 2 })', escape: false)
            ->assertSee('data-src="/images/lookbook/festive-edit.webp"', escape: false)
            ->assertSee('data-srcset="/images/lookbook/lookbook-1.webp"', escape: false)
            ->assertSee('alt="First"', escape: false);
    }

    public function test_crossfade_off_shows_only_the_first_image(): void
    {
        $this->setHero([
            'images' => [['image' => '/images/lookbook/hero.webp'], ['image' => '/images/hero/second-slide.webp']],
            'crossfade' => false,
        ]);

        $this->get('/')->assertOk()->assertDontSee('second-slide.webp', escape: false)->assertDontSee('heroFader', escape: false);
    }

    public function test_older_single_image_content_and_out_of_range_timings_are_handled(): void
    {
        $slides = HeroSlides::from(['image' => '/images/lookbook/lookbook-1.webp', 'interval' => 1, 'fade' => 99]);

        $this->assertSame('/images/lookbook/lookbook-1.webp', $slides['slides'][0]['src']);
        $this->assertFalse($slides['crossfade']);
        $this->assertSame(3.0, $slides['interval']);
        $this->assertSame(3.0, $slides['fade']);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected function setHero(array $content): void
    {
        Page::findBySlug('home')->sections()->where('key', 'hero')->update(['content' => json_encode($content)]);
    }
}
