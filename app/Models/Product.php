<?php

namespace App\Models;

use App\Services\CatalogPdfService;
use App\Support\Concerns\HasLocalizedAttributes;
use App\Support\Pricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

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
 * @property array<int, string>|null $enabled_sizes
 * @property string|null $measurements
 * @property string|null $care
 * @property-read Category|null $category
 */
class Product extends Model
{
    use HasLocalizedAttributes;
    use SoftDeletes;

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
        'og_image',
        'published_at',
    ];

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
            'price_bdt' => 'integer',
            'cost_bdt' => 'integer',
            'profit_margin_percent' => 'float',
            'compare_at_bdt' => 'integer',
            'stitched_price_bdt' => 'integer',
            'stock_qty' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function applyPricingFromMargin(): void
    {
        $selling = Pricing::sellingFromCost($this->cost_bdt, $this->profit_margin_percent);

        if ($selling !== null) {
            $this->price_bdt = $selling;
        }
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

    public function catalogPdfUrl(): ?string
    {
        return $this->mediaUrl($this->catalog_pdf);
    }

    public function isLowStock(): bool
    {
        return $this->track_inventory && $this->stock_qty <= $this->low_stock_threshold;
    }

    public function hasStock(int $qty = 1): bool
    {
        if (! $this->track_inventory) {
            return true;
        }

        return $this->stock_qty >= $qty;
    }

    public function adjustStock(int $delta, string $type, ?string $reason = null, ?int $orderId = null): void
    {
        if (! $this->track_inventory) {
            return;
        }

        $wasOut = $this->stock_qty <= 0;

        $this->stock_qty = max(0, $this->stock_qty + $delta);
        $this->in_stock = $this->stock_qty > 0;
        $this->save();

        StockMovement::query()->create([
            'product_id' => $this->id,
            'delta' => $delta,
            'type' => $type,
            'reason' => $reason,
            'order_id' => $orderId,
            'user_id' => Auth::id(),
        ]);

        if ($wasOut && $this->stock_qty > 0) {
            StockAlert::query()
                ->where('product_id', $this->id)
                ->where('notified', false)
                ->update([
                    'notified' => true,
                    'notified_at' => now(),
                ]);
        }
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }
}
