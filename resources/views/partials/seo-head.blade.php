@php
    $favicon = $siteSettings['favicon'] ?? null;
    if (is_string($favicon) && $favicon !== '') {
        $faviconUrl = str_starts_with($favicon, 'http') || str_starts_with($favicon, '/')
            ? (str_starts_with($favicon, 'http') ? $favicon : url($favicon))
            : asset('storage/'.$favicon);
    } else {
        $faviconUrl = asset('favicon.ico');
    }
@endphp
<link rel="icon" href="{{ $faviconUrl }}" sizes="any">
{!! $seoSettings['head_scripts'] ?? '' !!}
