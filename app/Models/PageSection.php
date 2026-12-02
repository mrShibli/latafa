<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\SectionCatalog;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $page_id
 * @property string $key
 * @property string|null $type
 * @property int $sort_order
 * @property array<string, mixed>|null $content
 * @property bool $is_visible
 */
class PageSection extends Model
{
    use LogsActivity;

    protected $fillable = [
        'page_id', 'key', 'type', 'sort_order', 'content', 'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PageSection $section): void {
            $section->attributes['type'] = $section->type;
        });
    }

    /**
     * Rows saved before section types existed fall back to their key when it names a page-specific section.
     */
    protected function type(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value
            ?? (SectionCatalog::type($this->key) && ! SectionCatalog::isBlock($this->key) ? $this->key : null));
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function activityModule(): string
    {
        return 'content';
    }
}
