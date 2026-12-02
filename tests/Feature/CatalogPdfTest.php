<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\CatalogPdfService;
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
