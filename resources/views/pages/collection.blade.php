@extends('layouts.app')

@php
    /** @var \App\Models\Category $category */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Product> $products */
    $collectionTitle = $category->t('meta_title', $category->t('name'));
    $collectionDescription = $category->t('meta_description', $category->t('description', $category->t('name').' | '.brand_name()));
    $collectionImage = $category->og_image
        ?: ($category->banner_image ?: ($category->image ?: '/images/lookbook/'.$category->slug.'.webp'));
    $categoryUrl = localized_route('collections.show', $category);
    $canonicalUrl = $category->resolvedCanonical($categoryUrl);
    $brand = brand_name();
@endphp

@push('meta')
    <x-seo.meta
        :title="$collectionTitle"
        :description="$collectionDescription"
        :canonical="$canonicalUrl"
        :hreflang-from="$categoryUrl"
        :image="$collectionImage"
        :robots="$category->robotsMeta()"
    />
@endpush

@push('jsonld')
    <x-seo.jsonld :schema="[
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $category->t('name').' | '.$brand,
        'description' => $category->t('description'),
        'url' => $categoryUrl,
        'isPartOf' => [
            '@type' => 'WebSite',
            'name' => $brand,
            'url' => url('/'),
        ],
        'breadcrumb' => [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => localized_route('home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $category->t('name'),
                    'item' => $categoryUrl,
                ],
            ],
        ],
    ]" />
@endpush

@section('content')
    <section class="mx-auto max-w-7xl px-5 pb-10 pt-16 md:px-10 md:pt-24">
        <nav aria-label="Breadcrumb" class="text-xs uppercase tracking-eyebrow text-muted">
            <a href="{{ localized_route('home') }}" class="transition-colors hover:text-accent">{{ __('Home') }}</a>
            <span class="mx-2">/</span>
            <span class="text-ink">{{ $category->t('name') }}</span>
        </nav>

        <div class="mt-10 flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
            <div class="max-w-2xl">
                <h1 class="font-display text-5xl tracking-display md:text-6xl">{{ $category->t('name') }}</h1>
                <p class="mt-5 text-sm leading-relaxed text-muted">{{ $category->t('description') }}</p>
            </div>

            <x-filter-drawer :action="localized_route('collections.show', $category)" :fabrics="$fabrics" :filters="$filters" />
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 pb-28 md:px-10">
        @include('partials.product-grid', ['products' => $products])
    </section>
@endsection
