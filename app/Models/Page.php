<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Concerns\HasLocalizedAttributes;
use App\Support\Concerns\HasSeoAttributes;
use App\Support\Concerns\TouchesSitemap;
use App\Support\SectionCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property bool $is_published
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $og_image
 */
class Page extends Model
{
    use HasLocalizedAttributes;
    use HasSeoAttributes;
    use LogsActivity;
    use TouchesSitemap;

    protected $fillable = [
        'slug', 'title', 'title_bn', 'is_published',
        'meta_title', 'meta_title_bn', 'meta_description', 'meta_description_bn',
        'robots_index', 'robots_follow', 'canonical_url', 'og_image',
    ];

    /**
     * @return list<string>
     */
    protected function sitemapTouchScopes(): array
    {
        return str_starts_with((string) $this->slug, 'policy-')
            ? ['policies']
            : ['pages'];
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
        ];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order');
    }

    public function section(string $key, mixed $default = []): mixed
    {
        $section = $this->sections->firstWhere('key', $key);

        if (! $section || ! $section->is_visible) {
            return $default;
        }

        return $section->content ?? $default;
    }

    public function seoTitle(?string $fallback = null): string
    {
        return $this->t('meta_title', $this->t('title', $fallback ?? ''));
    }

    public function seoDescription(?string $fallback = null): string
    {
        $fromPage = $this->t('meta_description');

        if ($fromPage !== '') {
            return $fromPage;
        }

        return $fallback ?? '';
    }

    /**
     * Visible reusable blocks in page order.
     *
     * @return Collection<int, PageSection>
     */
    public function blocks(): Collection
    {
        return $this->sections
            ->filter(fn (PageSection $section): bool => $section->is_visible && SectionCatalog::isBlock($section->type))
            ->values();
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::query()->with('sections')->where('slug', $slug)->first();
    }

    public function activityModule(): string
    {
        return 'content';
    }
}
