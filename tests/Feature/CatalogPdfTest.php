<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\CatalogPdfService;
use App\Support\ImageUploadPresets;
use Filament\Forms\Components\FileUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_rebuilding_with_unchanged_images_reuses_the_same_file(): void
    {
        $product = $this->productWithPage('pages/one.jpg');
        $service = app(CatalogPdfService::class);

        $first = $service->buildFromImages($product, ['pages/one.jpg']);
        $product->update(['catalog_pdf' => $first]);
        $filesAfterFirstBuild = $this->catalogFilesFor($product);
        $second = $service->buildFromImages($product->fresh(), ['pages/one.jpg']);

        $this->assertSame($first, $second);
        $this->assertSame($filesAfterFirstBuild, $this->catalogFilesFor($product));
    }

    public function test_rebuilding_with_new_images_replaces_the_previous_file(): void
    {
        $product = $this->productWithPage('pages/one.jpg');
        Storage::disk('public')->put('pages/two.jpg', UploadedFile::fake()->image('two.jpg', 40, 40)->getContent());
        $service = app(CatalogPdfService::class);

        $first = $service->buildFromImages($product, ['pages/one.jpg']);
        $product->update(['catalog_pdf' => $first]);
        $second = $service->buildFromImages($product->fresh(), ['pages/one.jpg', 'pages/two.jpg']);

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_prune_command_deletes_only_unreferenced_pdfs(): void
    {
        $product = Product::query()->firstOrFail();
        $product->update(['catalog_pdf' => 'catalogs/kept.pdf']);
        Storage::disk('public')->put('catalogs/kept.pdf', 'pdf');
        Storage::disk('public')->put('catalogs/orphan.pdf', 'pdf');

        $this->artisan('catalogs:prune', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('public')->assertExists('catalogs/orphan.pdf');

        $this->artisan('catalogs:prune')->assertSuccessful();

        Storage::disk('public')->assertMissing('catalogs/orphan.pdf');
        Storage::disk('public')->assertExists('catalogs/kept.pdf');
    }

    public function test_product_detail_shows_view_full_catalog_button_instead_of_inline_preview_when_pdf_exists(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update(['catalog_pdf' => 'catalogs/lookbook.pdf']);

        $catalogPageUrl = route('products.catalog', $product);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('View Full Catalog', false)
            ->assertSee('href="'.$catalogPageUrl.'"', false)
            ->assertDontSee('catalogPdfScroller(', false)
            ->assertDontSee('Loading catalog…', false);

        $bnCatalogPageUrl = route('bn.products.catalog', $product);

        $this->get(route('bn.products.show', $product))
            ->assertOk()
            ->assertSee('View Full Catalog', false)
            ->assertSee('href="'.$bnCatalogPageUrl.'"', false)
            ->assertDontSee('catalogPdfScroller(', false);
    }

    public function test_product_detail_hides_view_full_catalog_button_when_no_pdf_is_uploaded(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update(['catalog_pdf' => null]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('View Full Catalog', false)
            ->assertDontSee(route('products.catalog', $product), false)
            ->assertDontSee('catalogPdfScroller(', false);

        $this->get(route('products.catalog', $product))->assertNotFound();
    }

    public function test_product_detail_gallery_images_render_without_forced_aspect_crop(): void
    {
        $product = Product::query()->published()->firstOrFail();

        $response = $this->get(route('products.show', $product))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('class="block h-auto w-full', $html);
        $this->assertStringNotContainsString('class="aspect-[2/3] w-full object-cover"', $html);

        $catalogUpload = ImageUploadPresets::catalogPage(FileUpload::make('catalog_images')->multiple());
        $galleryUpload = ImageUploadPresets::productPortrait(FileUpload::make('gallery')->multiple());

        $this->assertNull($catalogUpload->getImageAspectRatio());
        $this->assertNull($catalogUpload->getImageResizeMode());
        $this->assertNull($galleryUpload->getImageAspectRatio());
        $this->assertNull($galleryUpload->getImageResizeMode());
    }

    public function test_dedicated_catalog_page_renders_only_pdf_preview_for_published_product(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update(['catalog_pdf' => 'catalogs/lookbook.pdf']);

        $this->get(route('products.catalog', $product))
            ->assertOk()
            ->assertSee('catalogPdfScroller(', false)
            ->assertSee($product->catalogPdfPreviewUrl(), false)
            ->assertSee('Open / download PDF', false)
            ->assertSee('href="'.route('products.show', $product).'"', false)
            ->assertDontSee('Add to Bag', false)
            ->assertDontSee('Buy Now', false);

        $this->get(route('bn.products.catalog', $product))
            ->assertOk()
            ->assertSessionHas('locale', 'bn')
            ->assertSee('catalogPdfScroller(', false)
            ->assertSee(route('bn.products.catalog-pdf', $product, false), false);
    }

    public function test_dedicated_catalog_page_returns_404_for_draft_or_future_product(): void
    {
        $product = Product::query()->published()->firstOrFail();
        $product->update([
            'catalog_pdf' => 'catalogs/lookbook.pdf',
            'status' => 'draft',
        ]);

        $this->get(route('products.catalog', $product))->assertNotFound();

        $product->update([
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('products.catalog', $product))->assertNotFound();
    }

    protected function productWithPage(string $path): Product
    {
        Storage::disk('public')->put($path, UploadedFile::fake()->image('page.jpg', 40, 40)->getContent());

        $product = Product::query()->firstOrFail();
        $product->update(['catalog_pdf' => null]);

        return $product->fresh();
    }

    /**
     * @return list<string>
     */
    protected function catalogFilesFor(Product $product): array
    {
        $prefix = 'catalogs/'.app(CatalogPdfService::class)->generatedPrefix($product);

        return array_values(array_filter(
            Storage::disk('public')->files('catalogs'),
            fn (string $file): bool => str_starts_with($file, $prefix),
        ));
    }
}
