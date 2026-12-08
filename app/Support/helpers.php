<?php

use App\Models\Page;
use App\Models\Setting;
use App\Support\MediaStorage;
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

if (! function_exists('seo_default_title')) {
    function seo_default_title(?string $fallback = null): string
    {
        $fromSettings = localized(
            (string) Setting::getValue('seo', 'default_meta_title', ''),
            (string) Setting::getValue('seo', 'default_meta_title_bn', '')
        );

        if ($fromSettings !== '') {
            return $fromSettings;
        }

        return $fallback ?? brand_name();
    }
}

if (! function_exists('seo_default_description')) {
    function seo_default_description(?string $fallback = null): string
    {
        $fromSettings = localized(
            (string) Setting::getValue('seo', 'default_meta_description', ''),
            (string) Setting::getValue('seo', 'default_meta_description_bn', '')
        );

        if ($fromSettings !== '') {
            return $fromSettings;
        }

        return $fallback ?? '';
    }
}

if (! function_exists('page_seo_title')) {
    function page_seo_title(?Page $page = null, ?string $fallback = null): string
    {
        if ($page) {
            $title = $page->seoTitle($fallback);

            if ($title !== '') {
                return $title;
            }
        }

        return seo_default_title($fallback);
    }
}

if (! function_exists('page_seo_description')) {
    function page_seo_description(?Page $page = null, ?string $fallback = null): string
    {
        if ($page) {
            $description = $page->seoDescription();

            if ($description !== '') {
                return $description;
            }
        }

        return seo_default_description($fallback);
    }
}

if (! function_exists('brand_logo_data_uri')) {
    /**
     * DomPDF-safe logo as a data URI (remote/R2 files are copied locally first).
     */
    function brand_logo_data_uri(): ?string
    {
        $path = media_setting_path(Setting::getValue('general', 'logo'));
        if (! is_string($path) || $path === '') {
            return null;
        }

        $temporary = null;

        try {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return null;
            }

            if (str_starts_with($path, '/')) {
                $absolute = public_path(ltrim($path, '/'));
            } else {
                $copy = MediaStorage::localCopy($path);
                if ($copy === null) {
                    return null;
                }
                $absolute = $copy['path'];
                $temporary = $copy['temporary'] ? $copy['path'] : null;
            }

            if (! is_file($absolute)) {
                return null;
            }

            $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
                default => null,
            };

            if ($mime === null) {
                return null;
            }

            // DomPDF is unreliable with webp/png alpha — prefer JPEG when GD is available.
            if (in_array($ext, ['webp', 'png', 'gif'], true) && function_exists('imagecreatefromstring')) {
                $raw = @file_get_contents($absolute);
                $img = is_string($raw) ? @imagecreatefromstring($raw) : false;
                if ($img) {
                    $canvas = imagecreatetruecolor(imagesx($img), imagesy($img));
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    imagefilledrectangle($canvas, 0, 0, imagesx($img), imagesy($img), $white);
                    imagecopy($canvas, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
                    ob_start();
                    imagejpeg($canvas, null, 90);
                    $jpeg = ob_get_clean();
                    imagedestroy($img);
                    imagedestroy($canvas);
                    if (is_string($jpeg) && $jpeg !== '') {
                        return 'data:image/jpeg;base64,'.base64_encode($jpeg);
                    }
                }
            }

            $contents = @file_get_contents($absolute);

            return is_string($contents) && $contents !== ''
                ? 'data:'.$mime.';base64,'.base64_encode($contents)
                : null;
        } finally {
            if ($temporary !== null) {
                @unlink($temporary);
            }
        }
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

if (! function_exists('localized_url')) {
    /**
     * Keep relative storefront URLs locale-aware when the visitor is browsing /bn.
     */
    function localized_url(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, '#') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:')) {
            return $url;
        }

        if (! str_starts_with($url, '/')) {
            return $url;
        }

        if (app()->getLocale() !== 'bn') {
            return $url;
        }

        if ($url === '/bn' || str_starts_with($url, '/bn/') || str_starts_with($url, '/bn?')) {
            return $url;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $prefixes = ['/collections', '/edits', '/products', '/search', '/size-guide', '/about', '/contact', '/faq', '/wholesale', '/policies', '/pages'];
        $isLocalizedPath = $path === '/' || collect($prefixes)->contains(fn (string $prefix): bool => $path === $prefix || str_starts_with($path, $prefix.'/'));

        return $isLocalizedPath ? ($url === '/' ? '/bn' : '/bn'.$url) : $url;
    }
}
