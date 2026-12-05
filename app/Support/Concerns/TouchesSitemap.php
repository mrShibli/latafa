<?php

namespace App\Support\Concerns;

use App\Services\SitemapBuilder;

trait TouchesSitemap
{
    /**
     * @return list<string>
     */
    abstract protected function sitemapTouchScopes(): array;

    protected static function bootTouchesSitemap(): void
    {
        $touch = function (self $model): void {
            if (app()->runningInConsole()) {
                return;
            }

            $scopes = $model->sitemapTouchScopes();
            if ($scopes === []) {
                return;
            }

            try {
                app(SitemapBuilder::class)->regenerate($scopes);
            } catch (\Throwable) {
                // Sitemap rebuild must never break admin saves.
            }
        };

        static::saved($touch);
        static::deleted($touch);
    }
}
