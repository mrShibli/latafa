<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Concerns\HasLocalizedAttributes;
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
    use LogsActivity;

    protected $fillable = [
        'slug', 'title', 'title_bn', 'is_published',
        'meta_title', 'meta_title_bn', 'meta_description', 'meta_description_bn', 'og_image',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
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
