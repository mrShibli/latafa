<?php

use App\Models\Setting;

if (! function_exists('localized')) {
    /**
     * Prefer Bangla when locale is bn and BN value is filled; otherwise English.
     */
    function localized(?string $en, ?string $bn = null): string
    {
        $en = $en ?? '';
        $bn = $bn !== null ? trim($bn) : '';

        if (app()->getLocale() === 'bn' && $bn !== '') {
            return $bn;
        }

        return $en;
    }
}

if (! function_exists('locale_is_bn')) {
    function locale_is_bn(): bool
    {
        return app()->getLocale() === 'bn';
    }
}

if (! function_exists('switch_locale_url')) {
    function switch_locale_url(string $locale): string
    {
        $locale = in_array($locale, ['bn', 'en'], true) ? $locale : 'bn';

        return url()->current().'?'.http_build_query(array_merge(request()->except('lang'), ['lang' => $locale]));
    }
}

if (! function_exists('localized_content')) {
    /**
     * @param  array<string, mixed>  $content
     */
    function localized_content(array $content, string $key, string $default = ''): string
    {
        $en = (string) ($content[$key] ?? $default);
        $bn = isset($content[$key.'_bn']) ? (string) $content[$key.'_bn'] : '';

        return localized($en, $bn);
    }
}

if (! function_exists('brand_name')) {
    function brand_name(): string
    {
        return (string) (Setting::getValue('general', 'brand_name', 'Latafa'));
    }
}
