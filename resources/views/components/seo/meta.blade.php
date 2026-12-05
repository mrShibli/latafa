@props([
    'title',
    'description' => null,
    'canonical' => null,
    'hreflangFrom' => null,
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
    // Decode once so title="{{ ... }}" (double-escaped props) still render as real apostrophes.
    $titleText = trim(html_entity_decode((string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $suffix = ' | '.$brandLabel;
    $pageTitle = \Illuminate\Support\Str::endsWith(\Illuminate\Support\Str::lower($titleText), \Illuminate\Support\Str::lower($brandLabel))
        ? $titleText
        : $titleText.$suffix;

    $canonicalUrl = $canonical ?? url()->current();
    $descriptionText = trim(html_entity_decode((string) ($description ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($descriptionText === '') {
        $descriptionText = trim(html_entity_decode((string) ($seoSettings['default_meta_description'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    $defaultOg = $seoSettings['default_og'] ?? null;

    $ogImageSource = media_url(is_string($image) ? $image : null)
        ?: (media_url(is_string($defaultOg) ? $defaultOg : null) ?: '/images/lookbook/hero.webp');
    $ogImage = str_starts_with((string) $ogImageSource, 'http')
        ? $ogImageSource
        : url($ogImageSource);

    $googleVerification = trim((string) ($seoSettings['google_site_verification'] ?? ''));
    $bingVerification = trim((string) ($seoSettings['bing_site_verification'] ?? ''));
    $hreflang = hreflang_urls($hreflangFrom ?: $canonicalUrl);
    $ogLocale = locale_is_bn() ? 'bn_BD' : 'en_BD';
    $ogLocaleAlt = locale_is_bn() ? 'en_BD' : 'bn_BD';
@endphp

<title>{{ $pageTitle }}</title>
@if ($descriptionText !== '')
    <meta name="description" content="{{ $descriptionText }}">
@endif
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonicalUrl }}">
<link rel="alternate" hreflang="en" href="{{ $hreflang['en'] }}">
<link rel="alternate" hreflang="bn" href="{{ $hreflang['bn'] }}">
<link rel="alternate" hreflang="x-default" href="{{ $hreflang['en'] }}">

@if ($googleVerification !== '')
    <meta name="google-site-verification" content="{{ $googleVerification }}">
@endif
@if ($bingVerification !== '')
    <meta name="msvalidate.01" content="{{ $bingVerification }}">
@endif

<meta property="og:site_name" content="{{ $brandLabel }}">
<meta property="og:locale" content="{{ $ogLocale }}">
<meta property="og:locale:alternate" content="{{ $ogLocaleAlt }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $pageTitle }}">
@if ($descriptionText !== '')
    <meta property="og:description" content="{{ $descriptionText }}">
@endif
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:image" content="{{ $ogImage }}">
@if ($price)
    <meta property="og:price:amount" content="{{ $price }}">
    <meta property="og:price:currency" content="{{ $currency }}">
@endif

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
@if ($descriptionText !== '')
    <meta name="twitter:description" content="{{ $descriptionText }}">
@endif
<meta name="twitter:image" content="{{ $ogImage }}">
