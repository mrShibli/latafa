<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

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

if (! function_exists('localized_route')) {
    function localized_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        $bnName = str_starts_with($name, 'bn.') ? $name : 'bn.'.$name;

        if (app()->getLocale() === 'bn' && Route::has($bnName)) {
            return route($bnName, $parameters, $absolute);
        }

        $enName = str_starts_with($name, 'bn.') ? substr($name, 3) : $name;

        return route($enName, $parameters, $absolute);
    }
}

if (! function_exists('switch_locale_url')) {
    function switch_locale_url(string $locale): string
    {
        $locale = in_array($locale, ['bn', 'en'], true) ? $locale : 'bn';
        $path = trim(request()->path(), '/');
        $isBnPath = $path === 'bn' || str_starts_with($path, 'bn/');
        $query = request()->except('lang');

        if ($locale === 'bn') {
            $target = $isBnPath ? '/'.$path : '/bn'.($path === '' ? '' : '/'.$path);
        } else {
            $stripped = $isBnPath ? (preg_replace('#^bn(/|$)#', '', $path) ?? '') : $path;
            $target = '/'.ltrim($stripped, '/');
            if ($target !== '/') {
                $target = rtrim($target, '/') ?: '/';
            }
        }

        return url($target).($query === [] ? '' : '?'.http_build_query($query));
    }
}

if (! function_exists('hreflang_urls')) {
    /**
     * @return array{en: string, bn: string}
     */
    function hreflang_urls(?string $enUrl = null): array
    {
        $current = $enUrl ?? url()->current();
        $path = parse_url($current, PHP_URL_PATH) ?: '/';
        $path = '/'.ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/') ?: '/';
        }

        $isBn = $path === '/bn' || str_starts_with($path, '/bn/');
        $enPath = $isBn ? (preg_replace('#^/bn(/|$)#', '/', $path) ?: '/') : $path;
        if ($enPath !== '/') {
            $enPath = rtrim($enPath, '/') ?: '/';
        }
        $bnPath = $enPath === '/' ? '/bn' : '/bn'.$enPath;

        return [
            'en' => url($enPath),
            'bn' => url($bnPath),
        ];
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

if (! function_exists('media_url')) {
    /**
     * Public URL for an uploaded file path or a bundled site path (/images/...).
     */
    function media_url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('media')->url($path);
    }
}

if (! function_exists('media_setting_path')) {
    /**
     * Normalize Filament FileUpload state (string or UUID-keyed array) to a storage path.
     */
    function media_setting_path(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = collect($value)->flatten()->first(fn ($item) => is_string($item) && $item !== '');
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
