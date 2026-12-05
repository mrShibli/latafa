@extends('layouts.app')

@php
    /** @var \App\Models\Collection $collection */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Product> $products */
    $editUrl = localized_route('edits.show', $collection);
    $canonicalUrl = $collection->resolvedCanonical($editUrl);
@endphp

@push('meta')
    <x-seo.meta
        :title="$collection->t('meta_title', $collection->t('name'))"
        :description="$collection->t('meta_description', $collection->t('description'))"
        :canonical="$canonicalUrl"
        :hreflang-from="$editUrl"
        :image="$collection->hero_image"
        :robots="$collection->robotsMeta()"
    />
@endpush

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-16 md:px-10 md:py-24">
        <p class="text-xs uppercase tracking-eyebrow text-muted">Edit</p>
        <h1 class="mt-4 font-display text-5xl tracking-display">{{ $collection->t('name') }}</h1>
        @if ($collection->t('description') !== '')
            <p class="mt-5 max-w-2xl text-sm text-muted">{{ $collection->t('description') }}</p>
        @endif

        <div class="mt-16">
            @include('partials.product-grid', ['products' => $products])
        </div>
    </section>
@endsection
