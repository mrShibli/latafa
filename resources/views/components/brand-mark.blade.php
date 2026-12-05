@props([
    'as' => 'a',
    'href' => null,
    'imgClass' => 'h-8 w-auto max-w-[10rem] object-contain object-left md:h-10',
])

@php
    /** @var array<string, mixed> $siteSettings */
    $general = $siteSettings ?? \App\Models\Setting::group('general');
    $brand = trim((string) ($general['brand_name'] ?? 'Latafa'));
    $brand = $brand !== '' ? $brand : 'Latafa';
    $lockup = strcasecmp($brand, 'Latafa') === 0 ? 'LATAFA' : $brand;
    $logoUrl = media_url(is_string($general['logo'] ?? null) ? $general['logo'] : null);
    $tag = in_array($as, ['span', 'p'], true) ? $as : 'a';
    $href = $href ?? localized_route('home');
@endphp

@if ($tag === 'a')
    <a href="{{ $href }}" {{ $attributes }}>
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="{{ $brand }}" class="{{ $imgClass }}">
        @else
            {{ $lockup }}
        @endif
    </a>
@else
    <{{ $tag }} {{ $attributes }}>
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="{{ $brand }}" class="{{ $imgClass }}">
        @else
            {{ $lockup }}
        @endif
    </{{ $tag }}>
@endif
