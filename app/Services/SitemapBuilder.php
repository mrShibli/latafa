<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class SitemapBuilder
{
    public const SETTING_GROUP = 'sitemap';

    public const STORAGE_DIR = 'sitemaps';

    /** Built-in CMS slugs already covered by the static sitemap group. */
    public const BUILTIN_PAGE_SLUGS = [
        'home',
        'about',
        'contact',
        'faq',
        'wholesale',
        'size-guide',
    ];

    /**
     * @return array{
     *     urls_per_file: int,
     *     include_static: bool,
     *     include_categories: bool,
     *     include_products: bool,
     *     include_collections: bool,
     *     include_policies: bool,
     *     include_pages: bool,
     *     feed_description_limit: int
     * }
     */
    public function options(): array
    {
        $saved = Setting::group(self::SETTING_GROUP);

        return [
            'urls_per_file' => max(1, (int) ($saved['urls_per_file'] ?? 5000)),
            'include_static' => (bool) ($saved['include_static'] ?? true),
            'include_categories' => (bool) ($saved['include_categories'] ?? true),
            'include_products' => (bool) ($saved['include_products'] ?? true),
            'include_collections' => (bool) ($saved['include_collections'] ?? true),
            'include_policies' => (bool) ($saved['include_policies'] ?? true),
            'include_pages' => (bool) ($saved['include_pages'] ?? true),
            'feed_description_limit' => max(100, (int) ($saved['feed_description_limit'] ?? 5000)),
        ];
    }

    /**
     * @return array{
     *     last_generated_at: string|null,
     *     url_count: int,
     *     file_count: int,
     *     mode: string|null,
     *     files: list<string>,
     *     live_url_count: int
     * }
     */
    public function status(): array
    {
        $meta = Setting::group(self::SETTING_GROUP);

        return [
            'last_generated_at' => is_string($meta['last_generated_at'] ?? null) ? $meta['last_generated_at'] : null,
            'url_count' => (int) ($meta['url_count'] ?? 0),
            'file_count' => (int) ($meta['file_count'] ?? 0),
            'mode' => is_string($meta['mode'] ?? null) ? $meta['mode'] : null,
            'files' => is_array($meta['files'] ?? null) ? array_values($meta['files']) : [],
            'live_url_count' => $this->countUrls($this->collectGroupedUrls($this->options())),
        ];
    }

    /**
     * @param  list<string>|null  $scopes  null = all enabled groups; otherwise subset of group keys
     * @return array{url_count: int, file_count: int, mode: string, files: list<string>}
     */
    public function regenerate(?array $scopes = null): array
    {
        $options = $this->options();
        $groups = $this->collectGroupedUrls($options);

        if ($scopes !== null) {
            $allowed = array_fill_keys($scopes, true);
            $groups = array_filter(
                $groups,
                fn (array $urls, string $key): bool => isset($allowed[$key]),
                ARRAY_FILTER_USE_BOTH
            );
        }

        $disk = Storage::disk('local');
        $disk->makeDirectory(self::STORAGE_DIR);

        $isPartial = $scopes !== null;
        $existingFiles = [];

        if ($isPartial) {
            foreach ($this->listCachedFiles() as $file) {
                if ($file === 'sitemap.xml') {
                    continue;
                }

                $keep = true;
                foreach ($scopes as $scope) {
                    if (str_starts_with($file, 'sitemap-'.$scope.'-')) {
                        $keep = false;
                        break;
                    }
                }

                if ($keep) {
                    $existingFiles[] = $file;
                } else {
                    $disk->delete(self::STORAGE_DIR.'/'.$file);
                }
            }
        } else {
            foreach ($this->listCachedFiles() as $file) {
                $disk->delete(self::STORAGE_DIR.'/'.$file);
            }
        }

        $perFile = $options['urls_per_file'];
        $freshUrls = array_merge([], ...array_values($groups));

        // Small full rebuilds stay as one urlset at /sitemap.xml.
        if (! $isPartial && count($freshUrls) <= $perFile) {
            foreach ($this->listCachedFiles() as $file) {
                $disk->delete(self::STORAGE_DIR.'/'.$file);
            }

            $disk->put(self::STORAGE_DIR.'/sitemap.xml', $this->renderUrlset($freshUrls));
            $writtenUrls = count($freshUrls);
            $mode = 'single';
            $files = ['sitemap.xml'];
        } else {
            $chunkFiles = $existingFiles;
            $writtenUrls = $isPartial ? $this->countUrlsInCachedChunks($existingFiles) : 0;

            foreach ($groups as $group => $urls) {
                if ($urls === []) {
                    continue;
                }

                $chunks = array_chunk($urls, $perFile);
                foreach ($chunks as $index => $chunk) {
                    $name = 'sitemap-'.$group.'-'.($index + 1).'.xml';
                    $disk->put(self::STORAGE_DIR.'/'.$name, $this->renderUrlset($chunk));
                    $chunkFiles[] = $name;
                    $writtenUrls += count($chunk);
                }
            }

            $chunkFiles = array_values(array_unique($chunkFiles));
            sort($chunkFiles);

            if ($chunkFiles === []) {
                $disk->put(self::STORAGE_DIR.'/sitemap.xml', $this->renderUrlset([]));
                $mode = 'single';
                $files = ['sitemap.xml'];
                $writtenUrls = 0;
            } else {
                $indexEntries = [];
                foreach ($chunkFiles as $file) {
                    $indexEntries[] = [
                        'loc' => url('/sitemaps/'.$file),
                        'lastmod' => now()->toAtomString(),
                    ];
                }

                // Drop a leftover single-mode sitemap.xml body before writing the index.
                $disk->put(self::STORAGE_DIR.'/sitemap.xml', $this->renderIndex($indexEntries));
                $mode = 'index';
                $files = array_merge(['sitemap.xml'], $chunkFiles);
            }
        }

        $result = [
            'url_count' => $writtenUrls,
            'file_count' => count($files),
            'mode' => $mode,
            'files' => $files,
        ];

        Setting::setMany(self::SETTING_GROUP, [
            'last_generated_at' => now()->toIso8601String(),
            'url_count' => $result['url_count'],
            'file_count' => $result['file_count'],
            'mode' => $result['mode'],
            'files' => $result['files'],
        ]);

        return $result;
    }

    public function readCached(string $filename = 'sitemap.xml'): ?string
    {
        $filename = basename($filename);

        if (! preg_match('/^sitemap(?:-[a-z0-9]+-\d+)?\.xml$/', $filename)) {
            return null;
        }

        $path = self::STORAGE_DIR.'/'.$filename;

        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        $contents = Storage::disk('local')->get($path);

        return is_string($contents) ? $contents : null;
    }

    /**
     * Live build (no disk write) for fallback / preview count.
     *
     * @return list<array{loc: string, priority: string, lastmod: string|null}>
     */
    public function collectAllUrls(?array $options = null): array
    {
        $grouped = $this->collectGroupedUrls($options ?? $this->options());

        return array_merge([], ...array_values($grouped));
    }

    /**
     * @param  array{
     *     include_static?: bool,
     *     include_categories?: bool,
     *     include_products?: bool,
     *     include_collections?: bool,
     *     include_policies?: bool,
     *     include_pages?: bool
     * }  $options
     * @return array<string, list<array{loc: string, priority: string, lastmod: string|null}>>
     */
    public function collectGroupedUrls(array $options): array
    {
        $groups = [
            'static' => [],
            'categories' => [],
            'products' => [],
            'collections' => [],
            'policies' => [],
            'pages' => [],
        ];

        if ($options['include_static'] ?? true) {
            $groups['static'] = $this->localizedEntries([
                ['/', '1.0'],
                ['/about', '0.6'],
                ['/contact', '0.6'],
                ['/size-guide', '0.6'],
                ['/faq', '0.5'],
                ['/wholesale', '0.5'],
            ]);
        }

        if ($options['include_categories'] ?? true) {
            foreach (Category::query()->active()->get() as $category) {
                if (! $category->isIndexable()) {
                    continue;
                }

                $groups['categories'] = array_merge(
                    $groups['categories'],
                    $this->localizedRouteEntries('collections.show', $category, '0.8', $category->updated_at)
                );
            }
        }

        if ($options['include_products'] ?? true) {
            foreach (Product::query()->visibleOnStorefront()->get() as $product) {
                if (! $product->isIndexable()) {
                    continue;
                }

                $groups['products'] = array_merge(
                    $groups['products'],
                    $this->localizedRouteEntries('products.show', $product, '0.7', $product->updated_at)
                );
            }
        }

        if ($options['include_collections'] ?? true) {
            foreach (Collection::query()->where('is_published', true)->get() as $collection) {
                if (! $collection->isIndexable()) {
                    continue;
                }

                $groups['collections'] = array_merge(
                    $groups['collections'],
                    $this->localizedRouteEntries('edits.show', $collection, '0.7', $collection->updated_at)
                );
            }
        }

        if ($options['include_policies'] ?? true) {
            foreach (Page::query()->where('is_published', true)->where('slug', 'like', 'policy-%')->get() as $page) {
                if (! $page->isIndexable()) {
                    continue;
                }

                $slug = str_replace('policy-', '', $page->slug);
                $groups['policies'] = array_merge(
                    $groups['policies'],
                    $this->localizedRouteEntries('policies.show', $slug, '0.4', $page->updated_at)
                );
            }
        }

        if ($options['include_pages'] ?? true) {
            foreach (
                Page::query()
                    ->where('is_published', true)
                    ->where('slug', 'not like', 'policy-%')
                    ->whereNotIn('slug', self::BUILTIN_PAGE_SLUGS)
                    ->get() as $page
            ) {
                if (! $page->isIndexable()) {
                    continue;
                }

                $groups['pages'] = array_merge(
                    $groups['pages'],
                    $this->localizedRouteEntries('pages.show', $page->slug, '0.5', $page->updated_at)
                );
            }
        }

        return $groups;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $paths
     * @return list<array{loc: string, priority: string, lastmod: string|null}>
     */
    protected function localizedEntries(array $paths): array
    {
        $entries = [];
        foreach ($paths as [$path, $priority]) {
            $entries[] = $this->entry(url($path), $priority);
            $bn = $path === '/' ? '/bn' : '/bn'.$path;
            $entries[] = $this->entry(url($bn), $priority);
        }

        return $entries;
    }

    /**
     * @return list<array{loc: string, priority: string, lastmod: string|null}>
     */
    protected function localizedRouteEntries(string $name, mixed $parameters, string $priority, mixed $lastmod = null): array
    {
        return [
            $this->entry(route($name, $parameters), $priority, $lastmod),
            $this->entry(route('bn.'.$name, $parameters), $priority, $lastmod),
        ];
    }

    /**
     * @param  list<array{loc: string, priority: string, lastmod: string|null}>  $urls
     */
    public function renderUrlset(array $urls): string
    {
        return view('seo.sitemap', ['urls' => $urls])->render();
    }

    /**
     * @param  list<array{loc: string, lastmod: string|null}>  $sitemaps
     */
    public function renderIndex(array $sitemaps): string
    {
        return view('seo.sitemap-index', ['sitemaps' => $sitemaps])->render();
    }

    /**
     * @return array{loc: string, priority: string, lastmod: string|null}
     */
    public function entry(string $loc, string $priority, mixed $lastmod = null): array
    {
        $formatted = null;

        if ($lastmod instanceof Carbon) {
            $formatted = $lastmod->toAtomString();
        } elseif (is_string($lastmod) && $lastmod !== '') {
            $formatted = Carbon::parse($lastmod)->toAtomString();
        }

        return [
            'loc' => $loc,
            'priority' => $priority,
            'lastmod' => $formatted,
        ];
    }

    /**
     * @return list<string>
     */
    public function listCachedFiles(): array
    {
        $disk = Storage::disk('local');

        if (! $disk->exists(self::STORAGE_DIR)) {
            return [];
        }

        return collect($disk->files(self::STORAGE_DIR))
            ->map(fn (string $path): string => basename($path))
            ->filter(fn (string $name): bool => str_ends_with($name, '.xml'))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, list<mixed>>  $grouped
     */
    private function countUrls(array $grouped): int
    {
        return array_sum(array_map('count', $grouped));
    }

    /**
     * @param  list<string>  $files
     */
    private function countUrlsInCachedChunks(array $files): int
    {
        $total = 0;

        foreach ($files as $file) {
            $xml = $this->readCached($file);
            if ($xml === null) {
                continue;
            }

            $total += substr_count($xml, '<url>');
        }

        return $total;
    }
}
