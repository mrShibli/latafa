@props([
    'title',
    'description',
    'canonical' => null,
    'image' => null,
    'type' => 'website',
    'price' => null,
    'currency' => 'BDT',
    'robots' => 'index,follow',
])

@php
    /** @var array<string, mixed> $siteSettings */
    /** @var array<string, mixed> $seoSettings */
    $siteSettings = $siteSettings ?? [];
    $seoSettings = $seoSettings ?? [];

    $brand = trim((string) ($siteSettings['brand_name'] ?? 'Latafa'));
    $brandLabel = $brand !== '' ? $brand : 'Latafa';
    $titleText = trim((string) $title);
    $suffix = ' | '.$brandLabel;
    $pageTitle = \Illuminate\Support\Str::endsWith(\Illuminate\Support\Str::lower($titleText), \Illuminate\Support\Str::lower($brandLabel))
        ? $titleText
        : $titleText.$suffix;

    $canonicalUrl = $canonical ?? url()->current();

    $defaultOg = $seoSettings['default_og'] ?? null;
    if (is_string($defaultOg) && $defaultOg !== '' && ! str_starts_with($defaultOg, '/') && ! str_starts_with($defaultOg, 'http')) {
        $defaultOg = '/storage/'.$defaultOg;
    }

    $ogImageSource = $image ?: ($defaultOg ?: '/images/lookbook/hero.webp');
    $ogImage = str_starts_with((string) $ogImageSource, 'http')
        ? $ogImageSource
        : url($ogImageSource);

    $googleVerification = trim((string) ($seoSettings['google_site_verification'] ?? ''));
    $bingVerification = trim((string) ($seoSettings['bing_site_verification'] ?? ''));
@endphp

<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonicalUrl }}">

@if ($googleVerification !== '')
    <meta name="google-site-verification" content="{{ $googleVerification }}">
@endif
@if ($bingVerification !== '')
    <meta name="msvalidate.01" content="{{ $bingVerification }}">
@endif

<meta property="og:site_name" content="{{ $brandLabel }}">
<meta property="og:locale" content="en_BD">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:image" content="{{ $ogImage }}">
@if ($price)
    <meta property="og:price:amount" content="{{ $price }}">
    <meta property="og:price:currency" content="{{ $currency }}">
@endif

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $ogImage }}">
