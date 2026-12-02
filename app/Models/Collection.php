<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $hero_image
 * @property bool $is_published
 */
class Collection extends Model
{
    use HasLocalizedAttributes;
    use LogsActivity;

    protected $fillable = [
        'name', 'name_bn', 'slug', 'description', 'description_bn', 'hero_image', 'is_published',
        'starts_at', 'ends_at', 'meta_title', 'meta_title_bn', 'meta_description', 'meta_description_bn',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function activityModule(): string
    {
        return 'catalog';
    }
}
