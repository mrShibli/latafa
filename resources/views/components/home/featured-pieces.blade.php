@props(['products' => collect(), 'content' => []])

@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Product> $products */
@endphp

@if ($products->isNotEmpty())
    <section class="mx-auto max-w-7xl px-5 py-14 md:px-10 md:py-20" data-home-section="lookbook">
        <x-home.section-header
            :content="$content"
            :fallback-eyebrow="__('Best Sellers')"
            :fallback-title="locale_is_bn() ? 'নির্বাচিত পিস' : 'Featured pieces'"
        />

        @include('partials.product-grid', ['products' => $products])
    </section>
@endif
