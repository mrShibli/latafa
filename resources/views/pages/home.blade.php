@extends('layouts.app')

@push('meta')
    <x-seo.meta
        title="Quiet Luxury Pakistani Ethnic Wear"
        description="LATAPA — luxury Pakistani ethnic wear and pret. Editorial lawn, chiffon, ready-to-wear, and festive edits crafted with quiet atelier restraint."
        :canonical="route('home')"
        image="/images/products/noor-garden-front.webp"
    />
@endpush

@push('jsonld')
    <x-seo.jsonld :schema="[
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name' => 'Latapa',
                'url' => url('/'),
                'logo' => url('/images/products/noor-garden-front.webp'),
                'description' => 'Luxury Pakistani ethnic wear and pret e-commerce atelier.',
            ],
            [
                '@type' => 'WebSite',
                'name' => 'Latapa',
                'url' => url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => url('/collections/unstitched-lawn'),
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
            <p class="text-xs uppercase tracking-eyebrow">{{ $hero['eyebrow'] ?? 'Pakistani Atelier · Est. Quiet Luxury' }}</p>
            <h1 class="mt-6 font-display text-6xl tracking-display md:text-8xl">{{ $hero['title'] ?? 'LATAPA' }}</h1>
            <p class="mt-5 max-w-md text-sm font-light leading-relaxed text-canvas/85">
                {{ $hero['subtitle'] ?? 'Editorial ethnic wear and pret—warm, tactile, and made for considered dressing.' }}
            </p>
            <a href="{{ $hero['cta_url'] ?? route('collections.show', 'festive-edit') }}" class="mt-10 inline-flex bg-canvas px-8 py-3 text-xs uppercase tracking-eyebrow text-ink transition-colors duration-500 hover:bg-accent hover:text-canvas" style="border-radius: 2px;">
                {{ $hero['cta_label'] ?? 'Explore the Edit' }}
            </a>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-20 md:px-10 md:py-28">
        <div class="mb-12 text-center">
            <p class="text-xs uppercase tracking-eyebrow text-muted">Curated Categories</p>
            <h2 class="mt-3 font-display text-4xl tracking-display md:text-5xl">Shop by Edit</h2>
        </div>

        <div class="grid grid-cols-2 gap-6 md:grid-cols-4 md:gap-8">
            @foreach ($categories as $category)
                <a href="{{ route('collections.show', $category) }}" class="group block text-center">
                    <div class="aspect-[2/3] overflow-hidden bg-surface">
                        <img
                            src="/images/lookbook/{{ $category->slug }}.webp"
                            alt="{{ $category->name }} collection"
                            width="600"
                            height="900"
                            loading="lazy"
                            class="h-full w-full object-cover transition-transform duration-1000 group-hover:scale-[1.03]"
                        >
                    </div>
                    <p class="mt-5 font-display text-xl text-ink transition-colors group-hover:text-accent">{{ $category->name }}</p>
                </a>
            @endforeach
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 pb-20 md:px-10 md:pb-28">
        <div class="mb-12 flex items-end justify-between gap-6">
            <div>
                <p class="text-xs uppercase tracking-eyebrow text-muted">New Arrivals</p>
                <h2 class="mt-3 font-display text-4xl tracking-display">Featured Pieces</h2>
            </div>
        </div>

        @include('partials.product-grid', ['products' => $products])
    </section>

    <section class="bg-surface py-20 md:py-28">
        <div class="mx-auto max-w-7xl px-5 md:px-10">
            <div class="mb-12 text-center">
                <p class="text-xs uppercase tracking-eyebrow text-muted">Fabric Motion</p>
                <h2 class="mt-3 font-display text-4xl tracking-display">{{ $lookbook['title'] ?? 'Lookbook' }}</h2>
                <p class="mx-auto mt-4 max-w-lg text-sm text-muted">{{ $lookbook['subtitle'] ?? 'Muted vertical studies of drape, texture, and light.' }}</p>
            </div>

            <div class="mx-auto grid max-w-4xl grid-cols-2 gap-6 md:grid-cols-3">
                @foreach (['lookbook-1', 'lookbook-2', 'lookbook-3'] as $index => $clip)
                    <div class="aspect-[2/3] overflow-hidden bg-canvas">
                        <img
                            src="/images/lookbook/{{ $clip }}.webp"
                            alt="Latapa fabric lookbook study {{ $index + 1 }}"
                            width="800"
                            height="1200"
                            loading="lazy"
                            class="h-full w-full origin-center object-cover will-change-transform"
                            style="animation: latapaKenBurns {{ 18 + ($index * 4) }}s ease-in-out infinite alternate;"
                        >
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-parallax]').forEach((el) => {
        window.addEventListener('scroll', () => {
            const offset = window.scrollY * 0.15;
            el.style.transform = `scale(1.05) translate3d(0, ${offset}px, 0)`;
        }, { passive: true });
    });
</script>
@endpush
