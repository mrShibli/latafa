@extends('layouts.app')

@php
    /** @var \App\Models\Page $page */
@endphp

@php
    $faqUrl = localized_route('faq');
@endphp

@push('meta')
    <x-seo.meta
        :title="page_seo_title($page, locale_is_bn() ? 'প্রশ্নোত্তর' : 'FAQ')"
        :description="page_seo_description($page, locale_is_bn() ? 'লাতাফা অর্ডার, স্টিচিং ও ডেলিভারি নিয়ে প্রায় জিজ্ঞাসিত প্রশ্ন।' : 'Frequently asked questions about Latafa orders, stitching, and delivery.')"
        :canonical="$page->resolvedCanonical($faqUrl)"
        :hreflang-from="$faqUrl"
        :image="media_url($page->og_image)"
        :robots="$page->robotsMeta()"
    />
@endpush

@push('jsonld')
    @php
        $items = $page->section('items')['items'] ?? [];
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($items)->map(fn ($item) => [
                '@type' => 'Question',
                'name' => localized($item['q'] ?? '', $item['q_bn'] ?? null),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => localized($item['a'] ?? '', $item['a_bn'] ?? null),
                ],
            ])->values()->all(),
        ];
    @endphp
    <x-seo.jsonld :schema="$schema" />
@endpush

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-20 md:px-10">
        <h1 class="font-display text-5xl tracking-display">{{ $page->t('title') }}</h1>
        <div class="mt-12 space-y-0">
            @forelse (($page->section('items')['items'] ?? []) as $item)
                <x-accordion :title="localized($item['q'] ?? '', $item['q_bn'] ?? null)">
                    {{ localized($item['a'] ?? '', $item['a_bn'] ?? null) }}
                </x-accordion>
            @empty
                <p class="text-sm text-muted">{{ __('FAQ content is being updated. Please contact concierge for help.') }}</p>
                <a href="{{ route('contact') }}" class="mt-4 inline-flex text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4">{{ __('Contact') }}</a>
            @endforelse
        </div>
    </section>
@endsection
