@php
    $favicon = $siteSettings['favicon'] ?? null;
    if (is_string($favicon) && $favicon !== '') {
        $faviconUrl = media_url($favicon);
        $faviconUrl = str_starts_with($faviconUrl, 'http') ? $faviconUrl : url($faviconUrl);
    } else {
        $faviconUrl = asset('favicon.ico');
    }
@endphp
<link rel="icon" href="{{ $faviconUrl }}" sizes="any">
<link rel="apple-touch-icon" href="{{ $faviconUrl }}">
{!! $seoSettings['head_scripts'] ?? '' !!}
