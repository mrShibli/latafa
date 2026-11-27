<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $group
 * @property string $key
 * @property mixed $value
 */
class Setting extends Model
{
    protected $fillable = ['group', 'key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function getValue(string $group, string $key, mixed $default = null): mixed
    {
        $all = static::group($group);

        return $all[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public static function group(string $group): array
    {
        return Cache::remember("settings.{$group}", 60, function () use ($group): array {
            $result = [];

            foreach (static::query()->where('group', $group)->cursor() as $row) {
                if (! $row instanceof self) {
                    continue;
                }

                $result[$row->key] = $row->value;
            }

            return $result;
        });
    }

    public static function setValue(string $group, string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $value]
        );

        Cache::forget("settings.{$group}");
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function setMany(string $group, array $values): void
    {
        foreach ($values as $key => $value) {
            static::setValue($group, $key, $value);
        }
    }
}
