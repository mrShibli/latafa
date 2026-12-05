<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProductSearch
{
    public const PER_PAGE = 24;

    public const MAX_TERMS = 6;

    public const PRICE_RANGES = [
        '1500-3000' => [1500, 3000],
        '3000-6000' => [3000, 6000],
        '6000+' => [6000, null],
    ];

    /**
     * Columns on products that every search word is matched against.
     */
    protected const PRODUCT_COLUMNS = ['name', 'name_bn', 'sku', 'fabric', 'subtitle', 'subtitle_bn', 'description', 'description_bn'];

    /**
     * @param  array{price?: string, fabric?: string, stitching?: string}  $filters
     */
    public function paginate(string $q, array $filters, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        return $this->query($q, $filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array{price?: string, fabric?: string, stitching?: string}  $filters
     * @return Builder<Product>
     */
    public function query(string $q, array $filters = []): Builder
    {
        $query = Product::query()->visibleOnStorefront()->with('category');
        $terms = self::terms($q);

        foreach ($terms as $term) {
            $pattern = '%'.self::escapeLike($term).'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                foreach (self::PRODUCT_COLUMNS as $column) {
                    $builder->orWhere($column, 'like', $pattern);
                }
                $builder
                    ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $pattern)->orWhere('name_bn', 'like', $pattern))
                    ->orWhereHas('tags', fn (Builder $tag) => $tag->where('name', 'like', $pattern));
            });
        }

        $this->applyFilters($query, $filters);

        if ($terms !== []) {
            $this->orderByRelevance($query, trim($q));
        }

        return $query->latest('published_at')->latest('id');
    }

    /**
     * @param  array{price?: string, fabric?: string, stitching?: string}  $filters
     */
    public static function hasFilters(array $filters): bool
    {
        return collect($filters)->filter(fn (?string $value): bool => filled($value))->isNotEmpty();
    }

    /**
     * @return list<string>
     */
    public static function terms(string $q): array
    {
        return collect(preg_split('/\s+/u', trim($q)) ?: [])
            ->filter(fn (string $term): bool => mb_strlen($term) >= 2)
            ->unique()
            ->take(self::MAX_TERMS)
            ->values()
            ->all();
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * @param  Builder<Product>  $query
     * @param  array{price?: string, fabric?: string, stitching?: string}  $filters
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset(self::PRICE_RANGES[$filters['price'] ?? ''])) {
            [$min, $max] = self::PRICE_RANGES[$filters['price']];
            $query->where('price_bdt', '>=', $min)->when($max !== null, fn (Builder $inner) => $inner->where('price_bdt', '<=', $max));
        }

        if (filled($filters['fabric'] ?? null)) {
            $query->where('fabric', $filters['fabric']);
        }

        match ($filters['stitching'] ?? '') {
            'stitched' => $query->where('is_stitched_available', true),
            'unstitched' => $query->where('is_unstitched_available', true),
            default => null,
        };
    }

    /**
     * Exact SKU first, then names that start with the phrase, then names containing it, then everything else.
     *
     * @param  Builder<Product>  $query
     */
    protected function orderByRelevance(Builder $query, string $phrase): void
    {
        $escaped = self::escapeLike($phrase);

        $query->orderByRaw(
            'case
                when sku = ? then 0
                when name like ? or name_bn like ? then 1
                when name like ? or name_bn like ? then 2
                when subtitle like ? or fabric like ? or subtitle_bn like ? then 3
                else 4
            end',
            [
                Str::upper($phrase),
                $escaped.'%', $escaped.'%',
                '%'.$escaped.'%', '%'.$escaped.'%',
                '%'.$escaped.'%', '%'.$escaped.'%', '%'.$escaped.'%',
            ],
        );
    }
}
