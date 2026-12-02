<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $name
 * @property int $value
 */
class Sequence extends Model
{
    protected $fillable = ['name', 'value'];

    protected function casts(): array
    {
        return ['value' => 'integer'];
    }

    /**
     * Atomically increments the named counter; the row lock serialises concurrent callers.
     */
    public static function next(string $name, int $startAfter = 0): int
    {
        return DB::transaction(function () use ($name, $startAfter): int {
            $sequence = static::query()->where('name', $name)->lockForUpdate()->first();

            if (! $sequence) {
                static::query()->insertOrIgnore([
                    'name' => $name,
                    'value' => $startAfter,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $sequence = static::query()->where('name', $name)->lockForUpdate()->firstOrFail();
            }

            $sequence->value = max($sequence->value, $startAfter) + 1;
            $sequence->save();

            return $sequence->value;
        });
    }
}
