<?php

namespace App\Support;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Resolves dynamic product queries and shared visual styles for home page sections.
 */
class HomeSectionResolver
{
    /**
     * Pre-load product collections for every visible product_showcase section on the page.
     *
     * @return array<string, Collection<int, Product>>
     */
    public static function showcasesForPage(?Page $page): array
    {
        if (! $page) {
            return [];
        }

        return $page->sections
            ->filter(fn (PageSection $section): bool => $section->is_visible && $section->type === 'product_showcase')
            ->mapWithKeys(fn (PageSection $section): array => [
                $section->key => self::productsFor($section->content ?? []),
            ])
            ->all();
    }

    /**
     * Resolve matching products for a product_showcase section configuration.
     *
     * @param  array<string, mixed>  $content
     * @return Collection<int, Product>
     */
    public static function productsFor(array $content): Collection
    {
        $source = (string) ($content['source'] ?? 'latest');
        $rawLimit = $content['limit'] ?? 4;
        $limit = is_numeric($rawLimit) ? max(2, min(12, (int) $rawLimit)) : 4;

        $base = Product::query()->with('category');

        $query = match ($source) {
            'on_sale' => $base->published()
                ->whereNotNull('compare_at_bdt')
                ->whereColumn('compare_at_bdt', '>', 'price_bdt'),
            'upcoming' => $base->where('status', 'upcoming'),
            'new' => $base->visibleOnStorefront()->where('is_new', true),
            'bestseller' => $base->visibleOnStorefront()->where('is_bestseller', true),
            'featured' => $base->visibleOnStorefront()->where('is_featured', true),
            'category' => filled($content['category_slug'] ?? null)
                ? $base->visibleOnStorefront()->whereHas('category', fn ($q) => $q->where('slug', $content['category_slug']))
                : null,
            'collection' => filled($content['collection_slug'] ?? null)
                ? $base->visibleOnStorefront()->whereHas('collections', fn ($q) => $q->where('slug', $content['collection_slug'])->where('is_published', true))
                : null,
            default => $base->visibleOnStorefront(),
        };

        if (! $query) {
            return collect();
        }

        return $query
            ->latest('published_at')
            ->latest('id')
            ->take($limit)
            ->get();
    }

    /**
     * Tailwind classes for editorial promo badges across home sections.
     */
    public static function badgeClasses(?string $tone): string
    {
        return match ($tone) {
            'maroon' => 'bg-brand text-white',
            'gold' => 'bg-accent text-canvas',
            'light' => 'bg-canvas/95 text-ink',
            default => 'bg-ink/85 text-canvas',
        };
    }

    /**
     * Inline gradient scrim for legible white text over editorial photography.
     */
    public static function scrimBackground(?string $strength, string $alignment = 'bottom'): string
    {
        $alpha = match ($strength) {
            'soft' => [0.10, 0.45],
            'strong' => [0.35, 0.78],
            default => [0.18, 0.62],
        };

        return match ($alignment) {
            'left' => sprintf('linear-gradient(90deg, rgba(28,27,26,%.2f) 0%%, rgba(28,27,26,%.2f) 55%%, rgba(28,27,26,0.12) 100%%)', $alpha[1], $alpha[0]),
            'right' => sprintf('linear-gradient(270deg, rgba(28,27,26,%.2f) 0%%, rgba(28,27,26,%.2f) 55%%, rgba(28,27,26,0.12) 100%%)', $alpha[1], $alpha[0]),
            'center' => sprintf('linear-gradient(180deg, rgba(28,27,26,%.2f) 0%%, rgba(28,27,26,%.2f) 100%%)', $alpha[0] + 0.14, $alpha[1]),
            default => sprintf('linear-gradient(180deg, rgba(28,27,26,%.2f) 0%%, rgba(28,27,26,%.2f) 55%%, rgba(28,27,26,%.2f) 100%%)', $alpha[0] * 0.4, $alpha[0], $alpha[1]),
        };
    }
}
