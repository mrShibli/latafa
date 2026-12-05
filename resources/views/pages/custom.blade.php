@extends('layouts.app')

@php
    /** @var \App\Models\Page $page */
    $pageUrl = localized_route('pages.show', $page->slug);
    $canonicalUrl = $page->resolvedCanonical($pageUrl);
@endphp

@push('meta')
    <x-seo.meta
        :title="page_seo_title($page)"
        :description="page_seo_description($page)"
        :image="media_url($page->og_image)"
        :canonical="$canonicalUrl"
        :hreflang-from="$pageUrl"
        :robots="$page->robotsMeta()"
    />
@endpush

@section('content')
    <section class="mx-auto max-w-3xl px-5 pt-20 text-center md:px-10 md:pt-28">
        <h1 class="font-display text-5xl tracking-display md:text-6xl">{{ $page->t('title') }}</h1>
    </section>

    <x-page-blocks :page="$page" />
@endsection
