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
        /** @var array<string, \Illuminate\Support\Collection<int, \App\Models\Product>> $showcaseProducts */
        $sections = $page?->sections ?? collect();
        $heroSection = $sections->firstWhere('key', 'hero');
        $showHero = ! $heroSection || $heroSection->is_visible;
        $hero = $heroSection?->is_visible ? ($heroSection->content ?? []) : [];
        $heroSlides = \App\Support\HeroSlides::from($hero);
        $hasCategoriesSection = $sections->contains(fn ($section): bool => $section->type === 'home_categories' || $section->key === 'home_categories');
        $hasLookbookSection = $sections->contains(fn ($section): bool => $section->type === 'lookbook' || $section->key === 'lookbook');
        $orderedSections = $sections->filter(fn ($section): bool => $section->is_visible && $section->key !== 'hero' && $section->type !== 'hero')->values();
    @endphp

    @if ($showHero)
        <section class="relative h-[82vh] min-h-[520px] overflow-hidden bg-surface md:h-[90vh]">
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
                <div class="absolute inset-0" style="background: linear-gradient(180deg, rgba(28,27,26,0.18), rgba(28,27,26,0.38));" aria-hidden="true"></div>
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
                    $heroCta = localized_url($hero['cta_url'] ?? null);
                    if ($heroCta === '') {
                        $fallbackCategory = ($categories ?? collect())->first();
                        $heroCta = $fallbackCategory
                            ? localized_route('collections.show', $fallbackCategory)
                            : localized_route('search');
                    }
                @endphp
                <a href="{{ $heroCta }}" class="mt-10 inline-flex bg-canvas px-8 py-3 text-xs uppercase tracking-eyebrow text-ink transition-colors duration-500 hover:bg-accent hover:text-canvas" style="border-radius: 2px;">
                    {{ localized_content($hero, 'cta_label', __('Explore the Edit')) }}
                </a>
            </div>
        </section>
    @endif

    @foreach ($orderedSections as $section)
        @switch($section->type)
            @case('dual_banner')
                <x-home.dual-banner :section="$section" />
                @break

            @case('wide_banner')
                <x-home.wide-banner :section="$section" />
                @break

            @case('collection_grid')
                <x-home.collection-grid :section="$section" />
                @break

            @case('product_showcase')
                <x-home.product-showcase
                    :section="$section"
                    :products="$showcaseProducts[$section->key] ?? collect()"
                />
                @break

            @case('fabric_strip')
                <x-home.fabric-strip :section="$section" />
                @break

            @case('brand_promises')
                <x-home.brand-promises :section="$section" />
                @break

            @case('home_categories')
                <x-home.categories :categories="$categories ?? collect()" :content="$section->content ?? []" />
                @break

            @case('lookbook')
                @if (! $hasCategoriesSection)
                    <x-home.categories :categories="$categories ?? collect()" />
                @endif
                <x-home.featured-pieces :products="$products ?? collect()" :content="$section->content ?? []" />
                @break

            @default
                <x-page-block :block="$section" />
        @endswitch
    @endforeach

    @if (! $hasCategoriesSection && ! $orderedSections->contains(fn ($section): bool => $section->type === 'lookbook'))
        <x-home.categories :categories="$categories ?? collect()" />
    @endif

    @if (! $hasLookbookSection)
        <x-home.featured-pieces :products="$products ?? collect()" />
    @endif
@endsection
