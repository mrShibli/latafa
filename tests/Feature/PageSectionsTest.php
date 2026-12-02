<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\User;
use App\Services\PageSectionTransfer;
use App\Support\SectionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PageSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_saving_a_page_keeps_existing_section_content(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());
        $home = Page::findBySlug('home');
        $before = $home->section('hero');

        Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $hero = Page::findBySlug('home')->sections->firstWhere('key', 'hero');
        $this->assertSame('hero', $hero->type);
        $this->assertSame('/images/lookbook/hero.webp', $hero->content['images'][0]['image']);
        $this->assertSame($before['title'], $hero->content['title']);
        $this->assertSame($before['subtitle_bn'], $hero->content['subtitle_bn']);
    }

    public function test_json_errors_point_to_the_line_and_unknown_fields_are_rejected(): void
    {
        $broken = "{\n  \"title\": \"Hello\",\n}";
        $this->assertStringStartsWith('Line 2', SectionCatalog::parseJson($broken)['error']);

        $missingComma = "{\n  \"title\": \"Hello\"\n  \"body\": \"World\"\n}";
        $this->assertStringStartsWith('Line 3', SectionCatalog::parseJson($missingComma)['error']);

        $this->assertNotEmpty(SectionCatalog::validate('text', ['headline' => 'Oops']));
        $this->assertNotEmpty(SectionCatalog::validate('faq_list', ['items' => 'not a list']));
        $this->assertSame([], SectionCatalog::validate('faq_list', SectionCatalog::type('faq_list')['example']));
    }

    public function test_every_catalogue_example_passes_its_own_check(): void
    {
        foreach (SectionCatalog::types() as $type => $definition) {
            $this->assertSame([], SectionCatalog::validate($type, $definition['example']), "Example for {$type} is invalid");
        }
    }

    public function test_invalid_import_saves_nothing(): void
    {
        $about = Page::findBySlug('about');
        $before = $about->sections()->count();

        $result = app(PageSectionTransfer::class)->import($about, json_encode(['sections' => [
            ['type' => 'text', 'content' => ['title' => 'Good']],
            ['type' => 'hero', 'content' => ['title' => 'Not allowed on About']],
        ]]), replaceAll: true);

        $this->assertNotEmpty($result['errors']);
        $this->assertSame($before, $about->sections()->count());
    }

    public function test_export_then_import_round_trips_and_blocks_render(): void
    {
        $about = Page::findBySlug('about');
        $transfer = app(PageSectionTransfer::class);
        $exported = $transfer->export($about);
        $exported['sections'][] = ['type' => 'call_to_action', 'content' => ['title' => 'Visit the studio', 'cta_label' => 'Book', 'cta_url' => '/contact']];

        $result = $transfer->import($about, json_encode($exported), replaceAll: true);

        $this->assertSame([], $result['errors']);
        $this->assertSame(count($exported['sections']), $about->sections()->count());
        $this->get('/about')->assertOk()->assertSee('Visit the studio')->assertSee('data-block="call_to_action"', escape: false);
    }

    public function test_custom_pages_are_public_at_pages_slug(): void
    {
        $page = Page::query()->create(['slug' => 'our-story', 'title' => 'Our story', 'is_published' => true]);
        $page->sections()->create(['key' => 'text-abc123', 'type' => 'text', 'sort_order' => 1, 'is_visible' => true, 'content' => ['title' => 'Started in Dhaka']]);

        $this->get('/pages/our-story')->assertOk()->assertSee('Our story')->assertSee('Started in Dhaka');

        $page->update(['is_published' => false]);
        $this->get('/pages/our-story')->assertNotFound();
        $this->get('/pages/about')->assertRedirect('/about');
    }
}
