<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $unit
 * @property array<int, array<string, mixed>>|null $rows
 * @property bool $is_active
 */
class SizeChart extends Model
{
    use LogsActivity;

    protected $fillable = ['name', 'unit', 'rows', 'is_active'];

    protected function casts(): array
    {
        return [
            'rows' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function activityModule(): string
    {
        return 'catalog';
    }
}
