<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SitemapBuilder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

#[Signature('seo:audit {--write : Write the Markdown report under seo/reports}')]
#[Description('Run a technical SEO audit of the storefront and optionally write a report')]
class SeoAuditCommand extends Command
{
    /**
     * @var list<array{status: string, area: string, check: string, detail: string}>
     */
    protected array $findings = [];

    public function handle(SitemapBuilder $sitemaps): int
    {
        $this->info('Running Latafa SEO audit…');

        $this->auditRobots();
        $this->auditSitemap($sitemaps);
        $this->auditProducts();
        $this->auditCategories();
        $this->auditPages();
        $this->auditRoutes();
        $this->auditFeed();

        $pass = collect($this->findings)->where('status', 'pass')->count();
        $warn = collect($this->findings)->where('status', 'warn')->count();
        $fail = collect($this->findings)->where('status', 'fail')->count();

        $this->table(
            ['Status', 'Area', 'Check', 'Detail'],
            collect($this->findings)->map(fn (array $row): array => [
                strtoupper($row['status']),
                $row['area'],
                $row['check'],
                Str::limit($row['detail'], 80),
            ])->all()
        );

        $this->line("Pass: {$pass} · Warn: {$warn} · Fail: {$fail}");

        if ($this->option('write')) {
            $path = $this->writeReport($pass, $warn, $fail);
            $this->info('Wrote '.$path);
        }

        return $fail > 0 ? self::FAILURE : self::SUCCESS;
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
    }

    protected function auditProducts(): void
    {
        $products = Product::query()->published()->get();
        $missingTitle = $products->filter(fn (Product $p): bool => blank($p->meta_title))->count();
        $missingDescription = $products->filter(fn (Product $p): bool => blank($p->meta_description))->count();
        $missingAlt = $products->filter(fn (Product $p): bool => blank($p->primary_image_alt))->count();
        $missingImage = $products->filter(fn (Product $p): bool => blank($p->coverPath()))->count();

        $this->add($missingTitle === 0 ? 'pass' : 'warn', 'products', 'Meta titles', "{$missingTitle} of {$products->count()} missing meta_title");
        $this->add($missingDescription === 0 ? 'pass' : 'warn', 'products', 'Meta descriptions', "{$missingDescription} of {$products->count()} missing meta_description");
        $this->add($missingAlt === 0 ? 'pass' : 'warn', 'products', 'Image alt text', "{$missingAlt} of {$products->count()} missing primary_image_alt");
        $this->add($missingImage === 0 ? 'pass' : 'fail', 'products', 'Cover images', "{$missingImage} of {$products->count()} missing cover/primary image");
    }

    protected function auditCategories(): void
    {
        $categories = Category::query()->active()->get();
        $missing = $categories->filter(fn (Category $c): bool => blank($c->meta_title) || blank($c->meta_description))->count();
        $this->add($missing === 0 ? 'pass' : 'warn', 'categories', 'Meta fields', "{$missing} of {$categories->count()} missing title or description");
    }

    protected function auditPages(): void
    {
        $pages = Page::query()->where('is_published', true)->get();
        $missing = $pages->filter(fn (Page $p): bool => blank($p->meta_title) || blank($p->meta_description))->count();
        $this->add($missing === 0 ? 'pass' : 'warn', 'pages', 'Meta fields', "{$missing} of {$pages->count()} missing title or description");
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

    protected function writeReport(int $pass, int $warn, int $fail): string
    {
        $dir = base_path('seo/reports');
        File::ensureDirectoryExists($dir);
        $filename = now()->format('Y-m-d-His').'-audit.md';
        $path = $dir.'/'.$filename;

        $lines = [
            '# SEO audit — '.now()->toDayDateTimeString(),
            '',
            "Pass: **{$pass}** · Warn: **{$warn}** · Fail: **{$fail}**",
            '',
            '| Status | Area | Check | Detail |',
            '| --- | --- | --- | --- |',
        ];

        foreach ($this->findings as $row) {
            $lines[] = '| '.strtoupper($row['status']).' | '.$row['area'].' | '.$row['check'].' | '.str_replace('|', '\\|', $row['detail']).' |';
        }

        $lines[] = '';
        $lines[] = 'Generated by `php artisan seo:audit --write`. See `seo/RUN-SEO-AUDIT.md` for the full procedure.';

        File::put($path, implode("\n", $lines)."\n");

        return $path;
    }
}
