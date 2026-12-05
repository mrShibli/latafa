<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\SitemapBuilder;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class SeoController extends Controller
{
    public function __construct(private SitemapBuilder $sitemaps) {}

    public static function defaultRobots(): string
    {
        return implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /account',
            'Disallow: /checkout',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /order/',
            'Disallow: /track-order',
            'Sitemap: '.url('/sitemap.xml'),
        ]);
    }

    public function robots(): Response
    {
        $robots = Setting::getValue('seo', 'robots', self::defaultRobots());

        return response($robots, 200)->header('Content-Type', 'text/plain');
    }

    public function sitemap(): Response
    {
        $cached = $this->sitemaps->readCached('sitemap.xml');

        if ($cached !== null) {
            $contentType = str_contains($cached, '<sitemapindex')
                ? 'application/xml'
                : 'application/xml';

            return response($cached, 200)->header('Content-Type', $contentType);
        }

        $xml = $this->sitemaps->renderUrlset($this->sitemaps->collectAllUrls());

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function sitemapChunk(string $file): Response
    {
        $filename = str_ends_with($file, '.xml') ? $file : $file.'.xml';
        $cached = $this->sitemaps->readCached($filename);

        abort_if($cached === null, 404);

        return response($cached, 200)->header('Content-Type', 'application/xml');
    }

    public function facebookCatalog(): Response
    {
        abort_unless(Setting::getValue('seo', 'catalog_feed_enabled', true), 404);

        $limit = $this->sitemaps->options()['feed_description_limit'];

        $lines = [
            ['id', 'title', 'description', 'availability', 'condition', 'price', 'link', 'image_link', 'brand'],
        ];

        foreach (Product::query()->visibleOnStorefront()->get() as $product) {
            $availability = match (true) {
                $product->isUpcoming() => 'preorder',
                $product->hasStock() => 'in stock',
                default => 'out of stock',
            };

            $lines[] = [
                $product->sku,
                $product->name,
                Str::limit(strip_tags((string) ($product->description ?? $product->subtitle ?? $product->name)), $limit, ''),
                $availability,
                'new',
                $product->price_bdt.' BDT',
                route('products.show', $product),
                (static function (?string $path): string {
                    $resolved = media_url($path) ?: '/images/lookbook/hero.webp';

                    return str_starts_with($resolved, 'http') ? $resolved : url($resolved);
                })($product->coverPath() ?: $product->primary_image),
                brand_name(),
            ];
        }

        $csv = collect($lines)
            ->map(fn ($row) => collect($row)->map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"')->implode(','))
            ->implode("\n");

        return response($csv, 200)->header('Content-Type', 'text/csv');
    }
}
