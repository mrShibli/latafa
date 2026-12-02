<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Support\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 */
class Category extends Model
{
    use HasLocalizedAttributes;
    use LogsActivity;

    protected $fillable = [
        'name',
        'name_bn',
        'slug',
        'description',
        'description_bn',
        'image',
        'banner_image',
        'sort_order',
        'is_active',
        'show_in_nav',
        'show_on_home',
        'collection_settings',
        'meta_title',
        'meta_title_bn',
        'meta_description',
        'meta_description_bn',
        'og_image',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_nav' => 'boolean',
            'show_on_home' => 'boolean',
            'collection_settings' => 'array',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function activityModule(): string
    {
        return 'catalog';
    }
}
