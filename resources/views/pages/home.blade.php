@extends('layouts.app')

@push('meta')
    <x-seo.meta
        title="{{ locale_is_bn() ? 'প্রিমিয়াম উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন' : 'Premium women\'s ethnic and festive fashion' }}"
        description="{{ locale_is_bn() ? 'লাতাফা বাংলাদেশে ডিজাইন করা উইমেনস এথনিক ও ফেস্টিভ ওয়্যার। ডিজাইন, ফ্যাব্রিক ও ন্যায্য দামের ভারসাম্য।' : 'Latafa is a Bangladesh-designed women\'s ethnic and festive fashion brand. Design, fabric quality, and fair price in balance.' }}"
        :canonical="route('home')"
        image="/images/lookbook/hero.webp"
    />
@endpush

@push('jsonld')
    <x-seo.jsonld :schema="[
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name' => 'Latafa',
                'url' => url('/'),
                'logo' => url('/images/lookbook/hero.webp'),
                'description' => 'Bangladesh-designed women\'s ethnic and festive fashion.',
            ],
            [
                '@type' => 'WebSite',
                'name' => 'Latafa',
                'url' => url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => url('/search').'?q={search_term_string}',
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ]" />
@endpush

@section('content')
    @php
        /** @var \App\Models\Page|null $page */
        /** @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories */
        /** @var \Illuminate\Support\Collection<int, \App\Models\Product> $products */
        $hero = $page?->section('hero') ?? [];
        $lookbook = $page?->section('lookbook') ?? [];
        $heroImage = $hero['image'] ?? '/images/lookbook/hero.webp';
    @endphp
    <section class="relative h-[90vh] overflow-hidden bg-surface">
        <div
            class="absolute inset-0 scale-105 bg-cover bg-center"
            style="background-image: linear-gradient(180deg, rgba(28,27,26,0.18), rgba(28,27,26,0.35)), url('{{ $heroImage }}');"
            data-parallax
        ></div>

        <div class="relative z-10 flex h-full flex-col items-center justify-center px-5 text-center text-canvas">
            <p class="text-xs uppercase tracking-eyebrow">{{ localized_content($hero, 'eyebrow', locale_is_bn() ? 'উইমেনস ফ্যাশন · বাংলাদেশে ডিজাইন' : 'Women\'s fashion · Designed in Bangladesh') }}</p>
            <h1 class="mt-6 font-display text-6xl tracking-display md:text-8xl">{{ localized_content($hero, 'title', 'LATAFA') }}</h1>
            <p class="mt-5 max-w-md text-sm font-light leading-relaxed text-canvas/85">
                {{ localized_content($hero, 'subtitle', locale_is_bn()
                    ? 'এলিগ্যান্ট এথনিক ও ফেস্টিভ ওয়্যার। ডিজাইন, ফ্যাব্রিক আর দামের ভারসাম্য।'
                    : 'Elegant ethnic and festive wear. Design, fabric, and price held in balance.') }}
            </p>
            @php
                $heroCta = $hero['cta_url'] ?? null;
                if (! $heroCta) {
                    $fallbackCategory = ($categories ?? collect())->first();
                    $heroCta = $fallbackCategory
                        ? route('collections.show', $fallbackCategory)
                        : route('search');
                }
            @endphp
            <a href="{{ $heroCta }}" class="mt-10 inline-flex bg-canvas px-8 py-3 text-xs uppercase tracking-eyebrow text-ink transition-colors duration-500 hover:bg-accent hover:text-canvas" style="border-radius: 2px;">
                {{ localized_content($hero, 'cta_label', __('Explore the Edit')) }}
            </a>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-5 py-14 text-center md:px-10">
        <p class="text-sm leading-relaxed text-muted">
            {{ __('Design, fabric, and fair price in balance. Built around your taste, fit, and expectation.') }}
        </p>
    </section>

    <section class="mx-auto max-w-7xl px-5 pb-20 md:px-10 md:pb-28">
        <div class="mb-12 text-center">
            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Curated Categories') }}</p>
            <h2 class="mt-3 font-display text-4xl tracking-display md:text-5xl">{{ __('Shop by Edit') }}</h2>
        </div>

        @if (($categories ?? collect())->isEmpty())
            <p class="py-12 text-center text-sm text-muted">{{ __('New edits are on the way. Explore search meanwhile.') }}</p>
            <div class="text-center">
                <a href="{{ route('search') }}" class="text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4">{{ __('Search') }}</a>
            </div>
        @else
            <div class="grid grid-cols-2 gap-6 md:grid-cols-4 md:gap-8">
                @foreach ($categories as $category)
                    <a href="{{ route('collections.show', $category) }}" class="group block text-center">
                        <div class="aspect-[2/3] overflow-hidden bg-surface">
                            <img
                                src="/images/lookbook/{{ $category->slug }}.webp"
                                alt="{{ $category->t('name') }}"
                                width="600"
                                height="900"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                                onerror="this.src='/images/lookbook/hero.webp'"
                            >
                        </div>
                        <p class="mt-4 text-xs uppercase tracking-eyebrow">{{ $category->t('name') }}</p>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    @if (($products ?? collect())->isNotEmpty())
        <section class="mx-auto max-w-7xl px-5 pb-20 md:px-10 md:pb-28">
            <div class="mb-12 text-center">
                <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Best Sellers') }}</p>
                <h2 class="mt-3 font-display text-4xl tracking-display md:text-5xl">{{ localized_content($lookbook, 'title', locale_is_bn() ? 'নির্বাচিত পিস' : 'Featured pieces') }}</h2>
            </div>
            @include('partials.product-grid', ['products' => $products])
        </section>
    @endif
@endsection
