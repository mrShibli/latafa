<?php

namespace App\Models;

use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Concerns\LogsActivity;
use App\Services\CatalogPdfService;
use App\Services\InventoryService;
use App\Services\StockAlertNotifier;
use App\Support\Concerns\HasLocalizedAttributes;
use App\Support\Concerns\HasSeoAttributes;
use App\Support\Concerns\TouchesSitemap;
use App\Support\Pricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $category_id
 * @property string $name
 * @property string $slug
 * @property string $sku
 * @property string|null $fabric
 * @property string|null $subtitle
 * @property string|null $description
 * @property string|null $primary_image
 * @property string|null $cover_image
 * @property string|null $primary_image_alt
 * @property string|null $hover_image
 * @property array<int, string>|null $gallery
 * @property array<int, string>|null $catalog_images
 * @property string|null $catalog_pdf
 * @property bool $show_catalog_pdf_preview
 * @property int $price_bdt
 * @property int|null $cost_bdt
 * @property float|null $profit_margin_percent
 * @property int|null $compare_at_bdt
 * @property int|null $stitched_price_bdt
 * @property int $stock_qty
 * @property int|null $low_stock_threshold
 * @property bool $is_stitched_available
 * @property bool $track_inventory
 * @property bool $in_stock
 * @property string $status
 * @property Carbon|null $published_at
 * @property Carbon|null $expected_at
 * @property array<int, string>|null $enabled_sizes
 * @property string|null $measurements
 * @property string|null $care
 * @property-read Category|null $category
 */
class Product extends Model
{
    use HasLocalizedAttributes;
    use HasSeoAttributes;
    use LogsActivity;
    use SoftDeletes;
    use TouchesSitemap;

    /** @var list<string> */
    public const MEDIA_FIELDS = ['cover_image', 'primary_image', 'hover_image', 'og_image', 'catalog_pdf'];

    /** @var list<string> */
    public const MEDIA_LIST_FIELDS = ['gallery', 'catalog_images'];

    protected $fillable = [
        'category_id',
        'fabric_id',
        'size_chart_id',
        'name',
        'name_bn',
        'slug',
        'fabric',
        'subtitle',
        'subtitle_bn',
        'price_bdt',
        'cost_bdt',
        'profit_margin_percent',
        'compare_at_bdt',
        'stitched_price_bdt',
        'sku',
        'status',
        'is_featured',
        'is_bestseller',
        'is_new',
        'is_stitched_available',
        'is_unstitched_available',
        'primary_image',
        'cover_image',
        'primary_image_alt',
        'primary_image_alt_bn',
        'hover_image',
        'gallery',
        'video_url',
        'catalog_pdf',
        'catalog_images',
        'show_catalog_pdf_preview',
        'description',
        'description_bn',
        'care',
        'care_bn',
        'measurements',
        'measurements_bn',
        'in_stock',
        'stock_qty',
        'low_stock_threshold',
        'track_inventory',
        'enabled_sizes',
        'meta_title',
        'meta_title_bn',
        'meta_description',
        'meta_description_bn',
        'robots_index',
        'robots_follow',
        'canonical_url',
        'og_image',
        'published_at',
        'expected_at',
    ];

    /**
     * @return list<string>
     */
    protected function sitemapTouchScopes(): array
    {
        return ['products'];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if ($product->track_inventory) {
                $product->in_stock = (int) $product->stock_qty > 0;
            }
        });

        static::updated(function (Product $product): void {
            $before = $product->uploadedMediaPaths(fn (string $field): mixed => $product->getOriginal($field));
            $after = $product->uploadedMediaPaths(fn (string $field): mixed => $product->getAttribute($field));

            $product->deleteUnusedMedia(array_diff($before, $after));

            if ($product->wasChanged('status')
                && $product->getOriginal('status') === 'upcoming'
                && $product->status === 'published') {
                app(StockAlertNotifier::class)->productBecameAvailable($product);
            }
        });

        static::forceDeleted(function (Product $product): void {
            $product->deleteUnusedMedia($product->uploadedMediaPaths(fn (string $field): mixed => $product->getAttribute($field)));
        });
    }

    /**
     * Uploaded files (not bundled /images/... paths or external URLs) the product points at.
     *
     * @param  callable(string): mixed  $value
     * @return list<string>
     */
    public function uploadedMediaPaths(callable $value): array
    {
        $paths = [];

        foreach ([...self::MEDIA_FIELDS, ...self::MEDIA_LIST_FIELDS] as $field) {
            foreach ((array) ($value($field) ?? []) as $path) {
                if (is_string($path) && $path !== '' && ! str_starts_with($path, '/') && ! str_contains($path, '://')) {
                    $paths[] = $path;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Duplicated products share files, so a file is only removed once no other product uses it.
     *
     * @param  array<int, string>  $paths
     */
    public function deleteUnusedMedia(array $paths): void
    {
        foreach ($paths as $path) {
            $isUsedElsewhere = static::withTrashed()
                ->whereKeyNot($this->getKey())
                ->where(function ($query) use ($path): void {
                    foreach (self::MEDIA_FIELDS as $field) {
                        $query->orWhere($field, $path);
                    }
                    foreach (self::MEDIA_LIST_FIELDS as $field) {
                        $query->orWhereJsonContains($field, $path);
                    }
                })
                ->exists();

            if (! $isUsedElsewhere) {
                Storage::disk('media')->delete($path);
            }
        }
    }

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'catalog_images' => 'array',
            'enabled_sizes' => 'array',
            'is_stitched_available' => 'boolean',
            'is_unstitched_available' => 'boolean',
            'is_featured' => 'boolean',
            'is_bestseller' => 'boolean',
            'is_new' => 'boolean',
            'in_stock' => 'boolean',
            'track_inventory' => 'boolean',
            'show_catalog_pdf_preview' => 'boolean',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
            'price_bdt' => 'integer',
            'cost_bdt' => 'integer',
            'profit_margin_percent' => 'float',
            'compare_at_bdt' => 'integer',
            'stitched_price_bdt' => 'integer',
            'stock_qty' => 'integer',
            'published_at' => 'datetime',
            'expected_at' => 'datetime',
        ];
    }

    public function applyPricingFromMargin(): void
    {
        $selling = Pricing::sellingFromCost($this->cost_bdt, $this->profit_margin_percent);

        if ($selling !== null) {
            $this->price_bdt = $selling;
        }
    }

    public function isUpcoming(): bool
    {
        return $this->status === 'upcoming';
    }

    /**
     * Live catalog items customers can buy (respects published_at schedule).
     */
    public function isLivePublished(): bool
    {
        return $this->status === 'published'
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    public function isPurchasable(): bool
    {
        return $this->isLivePublished() && $this->hasStock();
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    /**
     * Products shown on the storefront: live published + upcoming teasers.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeVisibleOnStorefront(Builder $query): Builder
    {
        return $query->where(function (Builder $outer): void {
            $outer->where(function (Builder $published): void {
                $published->where('status', 'published')
                    ->where(function (Builder $q): void {
                        $q->whereNull('published_at')->orWhere('published_at', '<=', now());
                    });
            })->orWhere('status', 'upcoming');
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function fabricType(): BelongsTo
    {
        return $this->belongsTo(Fabric::class, 'fabric_id');
    }

    public function sizeChart(): BelongsTo
    {
        return $this->belongsTo(SizeChart::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withPivot('sort_order');
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_related', 'product_id', 'related_product_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function formattedPrice(?int $amount = null): string
    {
        $value = $amount ?? $this->price_bdt;

        return 'BDT '.number_format($value);
    }

    /** Cover used in admin list + cards. */
    public function coverPath(): ?string
    {
        return $this->cover_image ?: $this->primary_image;
    }

    public function mediaUrl(?string $path): ?string
    {
        return app(CatalogPdfService::class)->publicUrl($path);
    }

    public function coverUrl(): ?string
    {
        return $this->mediaUrl($this->coverPath());
    }

    /**
     * Scroll preview pages for PDP (same visual style as gallery).
     * Prefers catalog page images; falls back to gallery / cover.
     *
     * @return array<int, string>
     */
    public function catalogPreviewUrls(): array
    {
        $service = app(CatalogPdfService::class);
        $pages = $this->catalog_images ?: [];

        if ($pages === []) {
            $pages = $this->gallery ?: array_filter([$this->coverPath(), $this->hover_image]);
        }

        return collect($pages)
            ->map(fn ($path) => $service->publicUrl((string) $path))
            ->filter()
            ->values()
            ->all();
    }

    public function hasCatalogPdf(): bool
    {
        return filled($this->catalog_pdf);
    }

    public function catalogPageUrl(): ?string
    {
        if (! $this->hasCatalogPdf()) {
            return null;
        }

        return localized_route('products.catalog', $this);
    }

    public function catalogPdfUrl(): ?string
    {
        return $this->mediaUrl($this->catalog_pdf);
    }

    /**
     * Same-origin URL for in-page PDF.js preview (not the raw R2/CDN link).
     * Relative so APP_URL mismatches never break the storefront viewer.
     */
    public function catalogPdfPreviewUrl(): ?string
    {
        if (! $this->hasCatalogPdf()) {
            return null;
        }

        return localized_route('products.catalog-pdf', $this, absolute: false);
    }

    public function shouldShowCatalogPdfPreview(): bool
    {
        return (bool) $this->show_catalog_pdf_preview && filled($this->catalog_pdf);
    }

    public function isLowStock(): bool
    {
        return $this->track_inventory && $this->stock_qty <= $this->low_stock_threshold;
    }

    /**
     * One of: in_stock, low_stock, out_of_stock, untracked.
     */
    public function stockStatus(): string
    {
        return match (true) {
            ! $this->track_inventory => 'untracked',
            $this->stock_qty <= 0 => 'out_of_stock',
            $this->stock_qty <= $this->low_stock_threshold => 'low_stock',
            default => 'in_stock',
        };
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeStockStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'untracked' => $query->where('track_inventory', false),
            'out_of_stock' => $query->where('track_inventory', true)->where('stock_qty', '<=', 0),
            'low_stock' => $query->where('track_inventory', true)->where('stock_qty', '>', 0)->whereColumn('stock_qty', '<=', 'low_stock_threshold'),
            'in_stock' => $query->where('track_inventory', true)->whereColumn('stock_qty', '>', 'low_stock_threshold')->where('stock_qty', '>', 0),
            default => $query,
        };
    }

    public function hasStock(int $qty = 1): bool
    {
        if (! $this->track_inventory) {
            return true;
        }

        return $this->stock_qty >= $qty;
    }

    /**
     * @throws InsufficientStockException
     */
    public function adjustStock(int $delta, string $type, ?string $reason = null): void
    {
        app(InventoryService::class)->adjust(
            $this,
            $delta,
            $reason,
            StockMovementType::tryFrom($type) ?? StockMovementType::Adjustment,
        );
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }
}
