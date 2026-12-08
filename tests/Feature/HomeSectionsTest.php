<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\RelationManagers\SectionsRelationManager;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Product;
use App\Models\User;
use App\Support\SiteLinks;
use Database\Seeders\HomeSectionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class HomeSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_seeded_home_sections_render_in_english_and_bangla(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-home-section="dual_banner"', escape: false)
            ->assertSee('data-home-section="wide_banner"', escape: false)
            ->assertSee('data-home-section="collection_grid"', escape: false)
            ->assertSee('data-home-section="home_categories"', escape: false)
            ->assertSee('data-home-section="product_showcase"', escape: false)
            ->assertSee('data-home-section="fabric_strip"', escape: false)
            ->assertSee('data-home-section="lookbook"', escape: false)
            ->assertSee('data-home-section="brand_promises"', escape: false)
            ->assertSee('Season End Archive Sale')
            ->assertSee('UP TO 60% OFF')
            ->assertSee('UPCOMING COLLECTION');

        $this->get('/bn')
            ->assertOk()
            ->assertSee('সিজন এন্ড স্পেশাল ডিসকাউন্ট')
            ->assertSee('সর্বোচ্চ ৬০% ছাড়')
            ->assertSee('/bn/edits/eid-festive-edit', escape: false);
    }

    public function test_sections_respect_sort_order_and_visibility_toggle(): void
    {
        $home = Page::findBySlug('home');
        $wideSale = $home->sections()->where('key', 'wide_banner-sale-60')->firstOrFail();
        $dual = $home->sections()->where('key', 'dual_banner-split-1')->firstOrFail();

        $wideSale->update(['sort_order' => 2]);
        $dual->update(['sort_order' => 3]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertLessThan(
            strpos($html, 'Signature Lawn 3-Piece'),
            strpos($html, 'Season End Archive Sale')
        );

        $wideSale->update(['is_visible' => false]);
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Season End Archive Sale');
    }

    public function test_product_showcase_filters_sale_upcoming_category_and_collection(): void
    {
        $home = Page::findBySlug('home');
        $product = Product::query()->published()->firstOrFail();
        $product->update(['compare_at_bdt' => $product->price_bdt + 1500]);

        $upcoming = $product->replicate(['catalog_pdf']);
        $upcoming->fill([
            'name' => 'Velvet Upcoming Piece',
            'slug' => 'velvet-upcoming-piece',
            'sku' => 'LTF-UP-999',
            'status' => 'upcoming',
            'compare_at_bdt' => null,
        ])->save();

        $category = Category::query()->active()->firstOrFail();
        $collection = Collection::query()->where('is_published', true)->firstOrFail();

        $home->sections()->create([
            'key' => 'product_showcase-sale-test',
            'type' => 'product_showcase',
            'sort_order' => 11,
            'is_visible' => true,
            'content' => [
                'title' => 'Flash Sale Items',
                'source' => 'on_sale',
                'limit' => 4,
            ],
        ]);

        $home->sections()->create([
            'key' => 'product_showcase-upcoming-test',
            'type' => 'product_showcase',
            'sort_order' => 12,
            'is_visible' => true,
            'content' => [
                'title' => 'Upcoming Drops',
                'source' => 'upcoming',
                'limit' => 4,
            ],
        ]);

        $home->sections()->create([
            'key' => 'product_showcase-cat-test',
            'type' => 'product_showcase',
            'sort_order' => 13,
            'is_visible' => true,
            'content' => [
                'title' => 'Category Showcase',
                'source' => 'category',
                'category_slug' => $category->slug,
                'limit' => 4,
            ],
        ]);

        $home->sections()->create([
            'key' => 'product_showcase-col-test',
            'type' => 'product_showcase',
            'sort_order' => 14,
            'is_visible' => true,
            'content' => [
                'title' => 'Edit Showcase',
                'source' => 'collection',
                'collection_slug' => $collection->slug,
                'limit' => 4,
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Flash Sale Items')
            ->assertSee('Upcoming Drops')
            ->assertSee('Velvet Upcoming Piece')
            ->assertSee('Category Showcase')
            ->assertSee('Edit Showcase');
    }

    public function test_home_sections_seeder_is_idempotent_and_preserves_custom_hero(): void
    {
        $home = Page::findBySlug('home');
        $hero = $home->sections()->where('key', 'hero')->firstOrFail();
        $heroContent = $hero->content;
        $heroContent['title'] = 'CUSTOM HERO TITLE';
        $hero->update(['content' => $heroContent]);

        $initialCount = PageSection::query()->where('page_id', $home->getKey())->count();

        $this->seed(HomeSectionsSeeder::class);

        $this->assertSame($initialCount, PageSection::query()->where('page_id', $home->getKey())->count());
        $this->assertSame('CUSTOM HERO TITLE', Page::findBySlug('home')->section('hero')['title']);
    }

    public function test_filament_admin_can_save_home_page_with_all_new_sections(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());
        $home = Page::findBySlug('home');

        Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $wideBanner = $home->sections()->where('key', 'wide_banner-sale-60')->firstOrFail();

        Livewire::test(SectionsRelationManager::class, [
            'ownerRecord' => $home,
            'pageClass' => EditPage::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords($home->sections)
            ->callTableAction('edit', $wideBanner, data: [
                'type' => 'wide_banner',
                'is_visible' => true,
                'content' => [
                    'title' => 'Updated Archive Sale',
                ],
            ])
            ->assertHasNoTableActionErrors()
            ->callTableAction('create', data: [
                'type' => 'wide_banner',
                'is_visible' => true,
                'content' => [
                    'image' => [UploadedFile::fake()->image('promo.jpg', 1200, 500)],
                    'badge' => '40% OFF',
                    'badge_tone' => 'maroon',
                    'title' => 'Admin Added Banner',
                    'cta_label' => 'Shop Now',
                    'cta_url' => '/search',
                ],
            ])
            ->assertHasNoTableActionErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('Updated Archive Sale')
            ->assertSee('Admin Added Banner');

        $this->assertArrayHasKey('/products/'.Product::query()->visibleOnStorefront()->firstOrFail()->slug, SiteLinks::options());
    }
}
