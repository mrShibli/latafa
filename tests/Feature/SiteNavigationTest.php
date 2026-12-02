<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSiteNavigation;
use App\Models\User;
use App\Support\SiteNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiteNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_default_footer_matches_the_old_one_with_wholesale_listed_once(): void
    {
        $footer = $this->footerHtml($this->get('/?lang=en')->assertOk()->getContent());

        $this->assertSame(1, substr_count($footer, 'href="/wholesale"'));
        $this->assertStringContainsString('Client Care', $footer);
        $this->assertStringContainsString('href="/policies/privacy"', $footer);
        $this->assertStringContainsString('wholesale@latafa.com', $footer);
        $this->assertStringContainsString('hello@latafa.com', $footer);
        $this->assertStringContainsString('All rights reserved.', $footer);
    }

    public function test_saved_footer_and_header_menu_show_on_the_site(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        $footer = SiteNavigation::footer();
        $footer['columns'][0]['title'] = 'Help desk';
        $footer['columns'][1]['visible'] = false;
        $footer['contact']['show_phone'] = true;
        $footer['tagline_bn'] = 'নতুন ট্যাগলাইন';

        Livewire::test(ManageSiteNavigation::class)
            ->fillForm([
                ...$footer,
                'header' => [['label' => 'Gift cards', 'label_bn' => 'গিফট কার্ড', 'url' => '/pages/gift-cards']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        auth()->logout();

        $html = $this->get('/?lang=en')->assertOk()->getContent();
        $footerHtml = $this->footerHtml($html);
        $this->assertStringContainsString('Help desk', $footerHtml);
        $this->assertStringNotContainsString('href="/policies/privacy"', $footerHtml);
        $this->assertStringContainsString('tel:+8809611900000', $footerHtml);
        $this->assertStringContainsString('href="/pages/gift-cards"', $html);
        $this->assertStringNotContainsString('href="/search" class="text-xs uppercase', $html);

        $this->get('/bn')->assertOk()->assertSee('নতুন ট্যাগলাইন')->assertSee('গিফট কার্ড');
    }

    public function test_links_must_be_site_paths_or_web_addresses(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        Livewire::test(ManageSiteNavigation::class)
            ->fillForm(['header' => [['label' => 'Bad', 'url' => 'javascript:alert(1)']]])
            ->call('save')
            ->assertHasFormErrors();

        $this->assertNotContains('javascript:alert(1)', array_column(SiteNavigation::header(), 'url'));
    }

    protected function footerHtml(string $html): string
    {
        return substr($html, (int) strpos($html, '<footer'));
    }
}
