<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Redirect extends Model
{
    use LogsActivity;

    protected $fillable = ['from_path', 'to_path', 'status_code', 'is_active'];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Redirect>  $query
     * @return Builder<Redirect>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function activityModule(): string
    {
        return 'seo';
    }

    public static function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '/';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $parsed = parse_url($path, PHP_URL_PATH) ?: '/';
            $query = parse_url($path, PHP_URL_QUERY);
            $normalized = '/'.ltrim($parsed, '/');
            if ($normalized !== '/') {
                $normalized = rtrim($normalized, '/') ?: '/';
            }

            return $query ? $normalized.'?'.$query : $normalized;
        }

        $normalized = '/'.ltrim($path, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/') ?: '/';
        }

        return $normalized;
    }

    public static function wouldLoop(string $fromPath, string $toPath, ?int $ignoreId = null): bool
    {
        $from = self::normalizePath($fromPath);
        $to = self::normalizePath($toPath);

        if ($from === $to) {
            return true;
        }

        $map = self::query()
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->where('is_active', true)
            ->get(['from_path', 'to_path'])
            ->mapWithKeys(fn (self $row): array => [
                self::normalizePath($row->from_path) => self::normalizePath($row->to_path),
            ])
            ->all();

        $map[$from] = $to;

        $seen = [];
        $current = $from;
        for ($i = 0; $i < 25; $i++) {
            if (! isset($map[$current])) {
                return false;
            }

            if (isset($seen[$current])) {
                return true;
            }

            $seen[$current] = true;
            $current = $map[$current];

            if ($current === $from) {
                return true;
            }
        }

        return true;
    }

    /**
     * @throws ValidationException
     */
    public static function assertValidRule(string $fromPath, string $toPath, ?int $ignoreId = null): void
    {
        $from = self::normalizePath($fromPath);
        $to = self::normalizePath($toPath);

        if ($from === $to) {
            throw ValidationException::withMessages([
                'to_path' => 'Destination cannot be the same as the source path.',
            ]);
        }

        if (self::wouldLoop($from, $to, $ignoreId)) {
            throw ValidationException::withMessages([
                'to_path' => 'This redirect would create a loop or redirect chain cycle.',
            ]);
        }
    }
}
