<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class SeoAuditor
{
    /**
     * @var list<array{status: string, area: string, check: string, detail: string}>
     */
    protected array $findings = [];

    /**
     * @return list<array{status: string, area: string, check: string, detail: string}>
     */
    public function run(SitemapBuilder $sitemaps): array
    {
        $this->findings = [];

        $this->auditRobots();
        $this->auditSitemap($sitemaps);
        $this->auditProducts();
        $this->auditCategories();
        $this->auditPages();
        $this->auditCollections();
        $this->auditDuplicates();
        $this->auditRedirects();
        $this->auditRoutes();
        $this->auditFeed();

        return $this->findings;
    }

    /**
     * @param  list<array{status: string, area: string, check: string, detail: string}>  $findings
     * @return array{pass: int, warn: int, fail: int, findings: list<array{status: string, area: string, check: string, detail: string}>}
     */
    public function summarize(array $findings): array
    {
        return [
            'pass' => collect($findings)->where('status', 'pass')->count(),
            'warn' => collect($findings)->where('status', 'warn')->count(),
            'fail' => collect($findings)->where('status', 'fail')->count(),
            'findings' => $findings,
        ];
    }

    protected function auditRobots(): void
    {
        $robots = (string) Setting::getValue('seo', 'robots', '');
        $this->add(
            filled($robots) ? 'pass' : 'fail',
            'robots',
            'robots.txt configured',
            filled($robots) ? 'Custom robots.txt is stored in settings.' : 'robots.txt setting is empty.'
        );
        $this->add(
            str_contains($robots, 'Sitemap:') ? 'pass' : 'warn',
            'robots',
            'Sitemap directive',
            str_contains($robots, 'Sitemap:') ? 'Sitemap URL present.' : 'Add an absolute Sitemap: line.'
        );
    }

    protected function auditSitemap(SitemapBuilder $sitemaps): void
    {
        $status = $sitemaps->status();
        $this->add(
            ($status['live_url_count'] ?? 0) > 0 ? 'pass' : 'fail',
            'sitemap',
            'Live URL count',
            'Live URLs: '.(string) ($status['live_url_count'] ?? 0)
        );
        $this->add(
            filled($status['last_generated_at'] ?? null) ? 'pass' : 'warn',
            'sitemap',
            'Cached generation',
            $status['last_generated_at'] ?? 'Never regenerated — live fallback is used until you regenerate.'
        );

        $sample = collect($sitemaps->collectAllUrls())->pluck('loc');
        $hasBn = $sample->contains(fn (string $loc): bool => str_contains($loc, '/bn'));
        $this->add(
            $hasBn ? 'pass' : 'warn',
            'sitemap',
            'Bangla URLs',
            $hasBn ? 'Sitemap includes /bn paths.' : 'No /bn URLs found in the sitemap collection.'
        );

        $noindexInSitemap = 0;
        foreach (Product::query()->published()->where('robots_index', false)->get() as $product) {
            $en = route('products.show', $product);
            $bn = route('bn.products.show', $product);
            if ($sample->contains($en) || $sample->contains($bn)) {
                $noindexInSitemap++;
            }
        }
        $this->add(
            $noindexInSitemap === 0 ? 'pass' : 'fail',
            'sitemap',
            'Noindex exclusion',
            $noindexInSitemap === 0
                ? 'Noindex products are excluded from the sitemap.'
                : "{$noindexInSitemap} noindex product URL(s) still appear in the sitemap."
        );
    }

    protected function auditProducts(): void
    {
        $products = Product::query()->published()->get();
        $missingTitle = $products->filter(fn (Product $p): bool => blank($p->meta_title))->count();
        $missingDescription = $products->filter(fn (Product $p): bool => blank($p->meta_description))->count();
        $missingTitleBn = $products->filter(fn (Product $p): bool => blank($p->meta_title_bn))->count();
        $missingDescriptionBn = $products->filter(fn (Product $p): bool => blank($p->meta_description_bn))->count();
        $missingAlt = $products->filter(fn (Product $p): bool => blank($p->primary_image_alt))->count();
        $missingImage = $products->filter(fn (Product $p): bool => blank($p->coverPath()))->count();

        $this->add($missingTitle === 0 ? 'pass' : 'warn', 'products', 'Meta titles (EN)', "{$missingTitle} of {$products->count()} missing meta_title");
        $this->add($missingDescription === 0 ? 'pass' : 'warn', 'products', 'Meta descriptions (EN)', "{$missingDescription} of {$products->count()} missing meta_description");
        $this->add($missingTitleBn === 0 ? 'pass' : 'warn', 'products', 'Meta titles (BN)', "{$missingTitleBn} of {$products->count()} missing meta_title_bn");
        $this->add($missingDescriptionBn === 0 ? 'pass' : 'warn', 'products', 'Meta descriptions (BN)', "{$missingDescriptionBn} of {$products->count()} missing meta_description_bn");
        $this->add($missingAlt === 0 ? 'pass' : 'warn', 'products', 'Image alt text', "{$missingAlt} of {$products->count()} missing primary_image_alt");
        $this->add($missingImage === 0 ? 'pass' : 'fail', 'products', 'Cover images', "{$missingImage} of {$products->count()} missing cover/primary image");
    }

    protected function auditCategories(): void
    {
        $categories = Category::query()->active()->get();
        $missing = $categories->filter(fn (Category $c): bool => blank($c->meta_title) || blank($c->meta_description))->count();
        $missingBn = $categories->filter(fn (Category $c): bool => blank($c->meta_title_bn) || blank($c->meta_description_bn))->count();
        $this->add($missing === 0 ? 'pass' : 'warn', 'categories', 'Meta fields (EN)', "{$missing} of {$categories->count()} missing title or description");
        $this->add($missingBn === 0 ? 'pass' : 'warn', 'categories', 'Meta fields (BN)', "{$missingBn} of {$categories->count()} missing BN title or description");
    }

    protected function auditPages(): void
    {
        $pages = Page::query()->where('is_published', true)->get();
        $missing = $pages->filter(fn (Page $p): bool => blank($p->meta_title) || blank($p->meta_description))->count();
        $missingBn = $pages->filter(fn (Page $p): bool => blank($p->meta_title_bn) || blank($p->meta_description_bn))->count();
        $this->add($missing === 0 ? 'pass' : 'warn', 'pages', 'Meta fields (EN)', "{$missing} of {$pages->count()} missing title or description");
        $this->add($missingBn === 0 ? 'pass' : 'warn', 'pages', 'Meta fields (BN)', "{$missingBn} of {$pages->count()} missing BN title or description");
    }

    protected function auditCollections(): void
    {
        $collections = Collection::query()->where('is_published', true)->get();
        $missing = $collections->filter(fn (Collection $c): bool => blank($c->meta_title) || blank($c->meta_description))->count();
        $this->add(
            $collections->isEmpty() || $missing === 0 ? 'pass' : 'warn',
            'collections',
            'Meta fields (EN)',
            $collections->isEmpty()
                ? 'No published collections.'
                : "{$missing} of {$collections->count()} missing title or description"
        );
    }

    protected function auditDuplicates(): void
    {
        $titles = Product::query()
            ->published()
            ->whereNotNull('meta_title')
            ->where('meta_title', '!=', '')
            ->pluck('meta_title');

        $duplicates = $titles
            ->map(fn (string $title): string => Str::lower(trim($title)))
            ->countBy()
            ->filter(fn (int $count): bool => $count > 1)
            ->count();

        $this->add(
            $duplicates === 0 ? 'pass' : 'warn',
            'products',
            'Duplicate meta titles (EN)',
            $duplicates === 0
                ? 'No duplicate product meta titles.'
                : "{$duplicates} duplicate meta title value(s) across published products."
        );
    }

    protected function auditRedirects(): void
    {
        $redirects = Redirect::query()->get();
        $inactive = $redirects->where('is_active', false)->count();
        $loops = 0;

        foreach ($redirects->where('is_active', true) as $redirect) {
            if (Redirect::wouldLoop($redirect->from_path, $redirect->to_path, $redirect->getKey())) {
                $loops++;
            }
        }

        $this->add(
            $loops === 0 ? 'pass' : 'fail',
            'redirects',
            'Loop detection',
            $loops === 0
                ? 'No active redirect loops detected.'
                : "{$loops} active redirect(s) participate in a loop."
        );
        $this->add(
            'pass',
            'redirects',
            'Inactive redirects',
            "{$inactive} inactive redirect(s) stored (ignored by middleware)."
        );
    }

    protected function auditRoutes(): void
    {
        foreach (['home', 'bn.home', 'search', 'bn.search', 'products.show', 'bn.products.show'] as $name) {
            $this->add(
                Route::has($name) ? 'pass' : 'fail',
                'routes',
                $name,
                Route::has($name) ? 'Registered.' : 'Missing route.'
            );
        }
    }

    protected function auditFeed(): void
    {
        $enabled = (bool) Setting::getValue('seo', 'catalog_feed_enabled', true);
        $this->add($enabled ? 'pass' : 'warn', 'feed', 'Facebook catalog feed', $enabled ? 'Enabled at /feeds/facebook-catalog.csv' : 'Disabled in settings.');

        if (! $enabled) {
            return;
        }

        try {
            $response = Http::timeout(5)->get(url('/feeds/facebook-catalog.csv'));
            $this->add(
                $response->successful() ? 'pass' : 'fail',
                'feed',
                'Feed HTTP status',
                'HTTP '.$response->status()
            );
        } catch (\Throwable $e) {
            $this->add('warn', 'feed', 'Feed HTTP status', 'Could not fetch feed locally: '.$e->getMessage());
        }
    }

    protected function add(string $status, string $area, string $check, string $detail): void
    {
        $this->findings[] = compact('status', 'area', 'check', 'detail');
    }
}
