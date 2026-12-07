@extends('layouts.app')

@php
    /** @var \App\Models\Product $product */
    $productName = $product->t('name');
    $catalogPdf = $product->catalogPdfUrl();
    $catalogPdfPreview = $product->catalogPdfPreviewUrl();
    $productUrl = localized_route('products.show', $product);
    $catalogPageUrl = localized_route('products.catalog', $product);
    $cover = $product->coverUrl();
    $seoImage = $product->og_image
        ? ($product->mediaUrl($product->og_image) ?: $product->og_image)
        : $cover;
@endphp

@push('meta')
    <x-seo.meta
        :title="$productName.' — '.__('Catalog')"
        :description="$product->t('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($product->t('description', $product->t('subtitle', $productName)))), 155))"
        :canonical="$catalogPageUrl"
        :hreflang-from="$catalogPageUrl"
        :image="$seoImage"
        :robots="$product->robotsMeta()"
    />
@endpush

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12 md:px-10 md:py-16">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <a
                href="{{ $productUrl }}"
                class="inline-flex items-center gap-2 text-xs uppercase tracking-eyebrow text-muted transition-colors hover:text-accent"
            >
                <span aria-hidden="true">&larr;</span>
                <span>{{ $productName }}</span>
            </a>
        </div>

        <x-catalog-pdf-scroller
            :url="$catalogPdfPreview"
            :download-url="$catalogPdfPreview ?: $catalogPdf"
            :label="$productName.' '.__('page')"
            :standalone="true"
        />
    </section>
@endsection
