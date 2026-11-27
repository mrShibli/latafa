@props([
    'title',
    'description',
    'canonical' => null,
    'image' => null,
    'type' => 'website',
    'price' => null,
    'currency' => 'BDT',
])

@php
    $pageTitle = $title.' | Latapa';
    $canonicalUrl = $canonical ?? url()->current();
    $ogImage = $image ? url($image) : url('/images/products/noor-garden-front.webp');
@endphp

<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonicalUrl }}">

<meta property="og:site_name" content="Latapa">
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
