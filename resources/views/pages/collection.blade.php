@extends('layouts.app')

@php
    /** @var \App\Models\Category $category */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Product> $products */
    $collectionTitle = $category->t('meta_title', $category->t('name'));
    $collectionDescription = $category->t('meta_description', $category->t('description', $category->t('name').' | Latafa'));
    $collectionImage = $category->og_image
        ?: ($category->banner_image ?: ($category->image ?: '/images/lookbook/'.$category->slug.'.webp'));
@endphp

@push('meta')
    <x-seo.meta
        :title="$collectionTitle"
        :description="$collectionDescription"
        :canonical="route('collections.show', $category)"
        :image="$collectionImage"
    />
@endpush

@push('jsonld')
    <x-seo.jsonld :schema="[
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $category->t('name').' | Latafa',
        'description' => $category->t('description'),
        'url' => route('collections.show', $category),
        'isPartOf' => [
            '@type' => 'WebSite',
            'name' => 'Latafa',
            'url' => url('/'),
        ],
        'breadcrumb' => [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => route('home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $category->t('name'),
                    'item' => route('collections.show', $category),
                ],
            ],
        ],
    ]" />
@endpush

@section('content')
    <section class="mx-auto max-w-7xl px-5 pb-10 pt-16 md:px-10 md:pt-24">
        <nav aria-label="Breadcrumb" class="text-xs uppercase tracking-eyebrow text-muted">
            <a href="{{ route('home') }}" class="transition-colors hover:text-accent">{{ __('Home') }}</a>
            <span class="mx-2">/</span>
            <span class="text-ink">{{ $category->t('name') }}</span>
        </nav>

        <div class="mt-10 flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
            <div class="max-w-2xl">
                <h1 class="font-display text-5xl tracking-display md:text-6xl">{{ $category->t('name') }}</h1>
                <p class="mt-5 text-sm leading-relaxed text-muted">{{ $category->t('description') }}</p>
            </div>

            <x-filter-drawer :action="route('collections.show', $category)" :fabrics="$fabrics" :filters="$filters" />
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 pb-28 md:px-10">
        @include('partials.product-grid', ['products' => $products])
    </section>
@endsection
