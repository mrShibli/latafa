<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    protected Product $template;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->template = Product::query()->published()->firstOrFail();
        $this->template->category_id = Category::query()->create(['name' => 'Neutral', 'slug' => 'neutral-test'])->id;
        Product::query()->update(['status' => 'draft']);
    }

    public function test_matches_bangla_name_sku_category_and_tag(): void
    {
        $banglaName = $this->makeProduct('SRCH-001', ['name' => 'Rose Silk', 'name_bn' => 'গোলাপি সিল্ক শাড়ি']);
        $bySku = $this->makeProduct('SRCH-SKU-77', ['name' => 'Plain Voile']);
        $category = Category::query()->create(['name' => 'Gharara Sets', 'slug' => 'gharara-sets', 'name_bn' => 'গারারা']);
        $byCategory = $this->makeProduct('SRCH-002', ['name' => 'Evening Set', 'category_id' => $category->id]);
        $byTag = $this->makeProduct('SRCH-003', ['name' => 'Breeze Kurti']);
        $byTag->tags()->attach(Tag::query()->create(['name' => 'Eid Edit', 'slug' => 'eid-edit']));

        $this->assertSearchFinds('শাড়ি', [$banglaName]);
        $this->assertSearchFinds('srch-sku-77', [$bySku]);
        $this->assertSearchFinds('gharara', [$byCategory]);
        $this->assertSearchFinds('গারারা', [$byCategory]);
        $this->assertSearchFinds('eid edit', [$byTag]);
    }

    public function test_every_word_must_match_and_name_matches_rank_first(): void
    {
        $descriptionOnly = $this->makeProduct('SRCH-010', ['name' => 'Garden Print', 'description' => 'Soft chiffon lawn blend']);
        $nameMatch = $this->makeProduct('SRCH-011', ['name' => 'Chiffon Lawn Dupatta', 'description' => 'Light']);
        $this->makeProduct('SRCH-012', ['name' => 'Chiffon Saree', 'description' => 'Pure silk']);

        $this->assertSearchFinds('chiffon lawn', [$nameMatch, $descriptionOnly], ordered: true);
    }

    public function test_percent_and_underscore_are_matched_literally(): void
    {
        $this->makeProduct('SRCH-020', ['name' => 'Silk 50X Weave']);
        $literal = $this->makeProduct('SRCH-021', ['name' => 'Silk 50% Weave']);

        $this->assertSearchFinds('50%', [$literal]);
        $this->assertSearchFinds('si_k', []);
    }

    public function test_filters_work_without_a_search_word_and_unstitched_means_unstitched_available(): void
    {
        $unstitched = $this->makeProduct('SRCH-030', ['is_unstitched_available' => true, 'is_stitched_available' => false, 'price_bdt' => 2000]);
        $both = $this->makeProduct('SRCH-031', ['is_unstitched_available' => true, 'is_stitched_available' => true, 'price_bdt' => 4000]);
        $stitchedOnly = $this->makeProduct('SRCH-032', ['is_unstitched_available' => false, 'is_stitched_available' => true, 'price_bdt' => 2500]);

        $this->assertSearchFinds('', [$unstitched, $both], ['stitching' => 'unstitched']);
        $this->assertSearchFinds('', [$both, $stitchedOnly], ['stitching' => 'stitched']);
        $this->assertSearchFinds('', [$unstitched, $stitchedOnly], ['price' => '1500-3000']);
    }

    public function test_results_are_paginated_24_per_page_and_not_indexed(): void
    {
        foreach (range(1, 26) as $index) {
            $this->makeProduct(sprintf('SRCH-P%02d', $index), ['name' => "Paged Lawn {$index}"]);
        }

        $firstPage = $this->get(route('search', ['q' => 'paged lawn']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('26 pieces found');
        $this->assertCount(24, $firstPage->viewData('products')->items());

        $secondPage = $this->get(route('search', ['q' => 'paged lawn', 'page' => 2]))->assertOk();
        $this->assertCount(2, $secondPage->viewData('products')->items());
    }

    /**
     * @param  list<Product>  $expected
     * @param  array<string, string>  $filters
     */
    protected function assertSearchFinds(string $q, array $expected, array $filters = [], bool $ordered = false): void
    {
        $found = $this->get(route('search', ['q' => $q] + $filters))
            ->assertOk()
            ->viewData('products');

        $foundIds = collect($found?->items() ?? [])->pluck('id')->all();
        $expectedIds = collect($expected)->pluck('id')->all();

        if (! $ordered) {
            sort($foundIds);
            sort($expectedIds);
        }

        $this->assertSame($expectedIds, $foundIds, "Search for [{$q}] returned the wrong products.");
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeProduct(string $sku, array $attributes = []): Product
    {
        $product = $this->template->replicate(['catalog_pdf']);
        $product->fill($attributes + [
            'name' => 'Search '.$sku,
            'name_bn' => null,
            'subtitle' => null,
            'subtitle_bn' => null,
            'description' => 'Plain description',
            'description_bn' => null,
            'fabric' => 'Cotton',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $product->sku = $sku;
        $product->slug = strtolower($sku);
        $product->save();

        return $product;
    }
}
