<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $page_id
 * @property string $key
 * @property int $sort_order
 * @property array<string, mixed>|null $content
 * @property bool $is_visible
 */
class PageSection extends Model
{
    protected $fillable = [
        'page_id', 'key', 'sort_order', 'content', 'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'is_visible' => 'boolean',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
