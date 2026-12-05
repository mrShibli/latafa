@extends('layouts.app')

@php
    /** @var \App\Models\Page $page */
    $pageUrl = localized_route('pages.show', $page->slug);
    $canonicalUrl = $page->resolvedCanonical($pageUrl);
@endphp

@push('meta')
    <x-seo.meta
        :title="$page->t('meta_title', $page->t('title'))"
        :description="$page->t('meta_description', '')"
        :image="$page->og_image ? media_url($page->og_image) : null"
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
