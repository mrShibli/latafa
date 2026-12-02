<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class NotFoundHit extends Model
{
    protected $fillable = [
        'path',
        'hits',
        'last_referer',
        'last_hit_at',
    ];

    protected function casts(): array
    {
        return [
            'last_hit_at' => 'datetime',
        ];
    }

    public static function record(string $path, ?string $referer = null): void
    {
        try {
            if (! Schema::hasTable('not_found_hits')) {
                return;
            }
        } catch (\Throwable) {
            return;
        }

        $normalized = '/'.ltrim(parse_url($path, PHP_URL_PATH) ?: $path, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/') ?: '/';
        }

        if ($normalized === '/' || str_starts_with($normalized, '/admin') || str_starts_with($normalized, '/livewire')) {
            return;
        }

        $existing = static::query()->where('path', $normalized)->first();
        if ($existing) {
            $existing->update([
                'hits' => $existing->hits + 1,
                'last_referer' => $referer,
                'last_hit_at' => now(),
            ]);

            return;
        }

        static::query()->create([
            'path' => $normalized,
            'hits' => 1,
            'last_referer' => $referer,
            'last_hit_at' => now(),
        ]);
    }
}
