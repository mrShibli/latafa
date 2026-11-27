@extends('layouts.app')

@php
    /** @var \App\Models\Page $page */
@endphp

@push('meta')
    <x-seo.meta
        title="{{ $page->meta_title ?? 'FAQ' }}"
        description="{{ $page->meta_description ?? 'Frequently asked questions about Latapa orders, stitching, and delivery.' }}"
        :canonical="route('faq')"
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
                'name' => $item['q'] ?? '',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['a'] ?? '',
                ],
            ])->values()->all(),
        ];
    @endphp
    <x-seo.jsonld :schema="$schema" />
@endpush

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-20 md:px-10">
        <h1 class="font-display text-5xl tracking-display">{{ $page->title }}</h1>
        <div class="mt-12 space-y-0">
            @foreach (($page->section('items')['items'] ?? []) as $item)
                <x-accordion :title="$item['q'] ?? ''">
                    {{ $item['a'] ?? '' }}
                </x-accordion>
            @endforeach
        </div>
    </section>
@endsection
