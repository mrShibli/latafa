@extends('layouts.app')

@php
    /** @var \App\Models\Page|null $page */
    $homeUrl = localized_route('home');
    $brand = brand_name();
    $seo = \App\Models\Setting::group('seo');
    $general = \App\Models\Setting::group('general');
    $orgName = trim((string) ($seo['organization_name'] ?? '')) ?: $brand;
    $orgLogoPath = $seo['organization_logo'] ?? ($general['logo'] ?? null);
    $orgLogo = media_url(is_string($orgLogoPath) ? $orgLogoPath : null) ?: '/images/lookbook/hero.webp';
    $orgLogoUrl = str_starts_with((string) $orgLogo, 'http') ? $orgLogo : url($orgLogo);
    $homeTitleFallback = locale_is_bn()
        ? 'প্রিমিয়াম উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন'
        : 'Premium ethnic and festive fashion for women';
    $homeDescriptionFallback = locale_is_bn()
        ? 'লাতাফা বাংলাদেশে ডিজাইন করা উইমেনস এথনিক ও ফেস্টিভ ওয়্যার। ডিজাইন, ফ্যাব্রিক ও ন্যায্য দামের ভারসাম্য।'
        : 'Latafa is a Bangladesh-designed ethnic and festive fashion brand for women. Design, fabric quality, and fair price in balance.';
    $orgDescription = page_seo_description($page, $homeDescriptionFallback);
    $sameAs = array_values(array_filter([
        $general['instagram'] ?? null,
        $general['facebook'] ?? null,
    ]));
@endphp

@push('meta')
    <x-seo.meta
        :title="page_seo_title($page, $homeTitleFallback)"
        :description="page_seo_description($page, $homeDescriptionFallback)"
        :canonical="$page?->resolvedCanonical($homeUrl) ?? $homeUrl"
        :hreflang-from="$homeUrl"
        :image="media_url($page?->og_image) ?? media_url((($page?->section('hero') ?: [])['images'][0]['image'] ?? null)) ?? '/images/lookbook/hero.webp'"
        :robots="$page?->robotsMeta() ?? 'index,follow'"
    />
@endpush

@php
    $organizationSchema = array_filter([
        '@type' => 'Organization',
        'name' => $orgName,
        'url' => url('/'),
        'logo' => $orgLogoUrl,
        'description' => $orgDescription,
        'sameAs' => $sameAs !== [] ? $sameAs : null,
    ], fn ($value) => $value !== null);
@endphp

@push('jsonld')
    <x-seo.jsonld :schema="[
        '@context' => 'https://schema.org',
        '@graph' => [
            $organizationSchema,
            [
                '@type' => 'WebSite',
                'name' => $brand,
                'url' => url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => localized_route('search').'?q={search_term_string}',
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
        $heroSlides = \App\Support\HeroSlides::from($hero);
    @endphp
    <section class="relative h-[90vh] overflow-hidden bg-surface">
        <div
            class="absolute inset-0"
            @if ($heroSlides['crossfade'])
                x-data="heroFader({ interval: {{ $heroSlides['interval'] }}, fade: {{ $heroSlides['fade'] }} })"
            @endif
        >
            @foreach ($heroSlides['crossfade'] ? $heroSlides['slides'] : array_slice($heroSlides['slides'], 0, 1) as $index => $slide)
                <picture
                    class="absolute inset-0 transition-opacity ease-in-out"
                    style="opacity: {{ $index === 0 ? 1 : 0 }};"
                    data-hero-slide
                    @if ($index > 0) aria-hidden="true" @endif
                >
                    @if ($slide['mobile'])
                        <source media="(max-width: 767px)" {{ $index === 0 ? 'srcset' : 'data-srcset' }}="{{ $slide['mobile'] }}">
                    @endif
                    <img
                        @if ($index === 0)
                            src="{{ $slide['src'] }}"
                            fetchpriority="high"
                            loading="eager"
                        @else
                            data-src="{{ $slide['src'] }}"
                        @endif
                        alt="{{ $index === 0 ? $slide['alt'] : '' }}"
                        class="h-full w-full object-cover"
                        width="2000"
                        height="1200"
                        decoding="async"
                    >
                </picture>
            @endforeach
            <div class="absolute inset-0" style="background: linear-gradient(180deg, rgba(28,27,26,0.18), rgba(28,27,26,0.35));" aria-hidden="true"></div>
        </div>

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
                                src="{{ media_url($category->image) ?? '/images/lookbook/'.$category->slug.'.webp' }}"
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
