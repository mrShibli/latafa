<?php

namespace App\Support;

/**
 * Turns the home hero section into the slides the storefront renders.
 */
class HeroSlides
{
    public const DEFAULT_IMAGE = '/images/lookbook/hero.webp';

    public const DEFAULT_INTERVAL = 6.0;

    public const DEFAULT_FADE = 1.2;

    /**
     * @param  array<string, mixed>  $hero
     * @return array{slides: list<array{src: string, mobile: ?string, alt: string}>, crossfade: bool, interval: float, fade: float}
     */
    public static function from(array $hero): array
    {
        $hero = self::normalise($hero);

        $slides = collect($hero['images'] ?? [])
            ->filter(fn (mixed $row): bool => is_array($row) && filled($row['image'] ?? null))
            ->map(fn (array $row): array => [
                'src' => (string) media_url($row['image']),
                'mobile' => media_url($row['image_mobile'] ?? null),
                'alt' => localized_content($row, 'alt', 'Latafa'),
            ])
            ->values()
            ->all();

        if ($slides === []) {
            $slides = [['src' => self::DEFAULT_IMAGE, 'mobile' => null, 'alt' => 'Latafa']];
        }

        return [
            'slides' => $slides,
            'crossfade' => count($slides) > 1 && (bool) ($hero['crossfade'] ?? false),
            'interval' => self::clamp($hero['interval'] ?? null, self::DEFAULT_INTERVAL, 3, 20),
            'fade' => self::clamp($hero['fade'] ?? null, self::DEFAULT_FADE, 0.4, 3),
        ];
    }

    /**
     * Older hero content had one "image" field; it becomes the first slide.
     *
     * @param  array<string, mixed>  $hero
     * @return array<string, mixed>
     */
    public static function normalise(array $hero): array
    {
        if (filled($hero['image'] ?? null) && empty($hero['images'])) {
            $hero['images'] = [['image' => $hero['image']]];
        }

        unset($hero['image']);

        return $hero;
    }

    protected static function clamp(mixed $value, float $default, float $min, float $max): float
    {
        return is_numeric($value) ? max($min, min($max, (float) $value)) : $default;
    }
}
