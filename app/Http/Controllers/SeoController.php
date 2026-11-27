<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $robots = Setting::getValue('seo', 'robots', "User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml'));

        return response($robots, 200)->header('Content-Type', 'text/plain');
    }

    public function sitemap(): Response
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0'],
            ['loc' => url('/about'), 'priority' => '0.6'],
            ['loc' => url('/contact'), 'priority' => '0.6'],
            ['loc' => url('/size-guide'), 'priority' => '0.6'],
            ['loc' => url('/faq'), 'priority' => '0.5'],
            ['loc' => url('/search'), 'priority' => '0.4'],
        ];

        foreach (Category::query()->active()->get() as $category) {
            $urls[] = ['loc' => route('collections.show', $category), 'priority' => '0.8'];
        }

        foreach (Product::query()->published()->get() as $product) {
            $urls[] = ['loc' => route('products.show', $product), 'priority' => '0.7'];
        }

        foreach (Collection::query()->where('is_published', true)->get() as $collection) {
            $urls[] = ['loc' => route('edits.show', $collection), 'priority' => '0.7'];
        }

        foreach (Page::query()->where('is_published', true)->where('slug', 'like', 'policy-%')->get() as $page) {
            $urls[] = ['loc' => route('policies.show', str_replace('policy-', '', $page->slug)), 'priority' => '0.4'];
        }

        $xml = view('seo.sitemap', ['urls' => $urls])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function facebookCatalog(): Response
    {
        abort_unless(Setting::getValue('seo', 'catalog_feed_enabled', true), 404);

        $lines = [
            ['id', 'title', 'description', 'availability', 'condition', 'price', 'link', 'image_link', 'brand'],
        ];

        foreach (Product::query()->published()->get() as $product) {
            $lines[] = [
                $product->sku,
                $product->name,
                Str::limit(strip_tags((string) ($product->description ?? $product->subtitle ?? $product->name)), 5000, ''),
                $product->hasStock() ? 'in stock' : 'out of stock',
                'new',
                $product->price_bdt.' BDT',
                route('products.show', $product),
                url($product->primary_image),
                'Latapa',
            ];
        }

        $csv = collect($lines)
            ->map(fn ($row) => collect($row)->map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"')->implode(','))
            ->implode("\n");

        return response($csv, 200)->header('Content-Type', 'text/csv');
    }
}
