<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
    protected $fillable = [
        'slug', 'title', 'is_published', 'meta_title', 'meta_description', 'og_image',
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

    public static function findBySlug(string $slug): ?self
    {
        return static::query()->with('sections')->where('slug', $slug)->first();
    }
}
