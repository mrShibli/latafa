@extends('layouts.app')

@php
    /** @var \App\Models\Product $product */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Product> $related */
    /** @var bool $inWishlist */
    $previewPages = $product->catalogPreviewUrls();
    if ($previewPages === []) {
        $previewPages = collect($product->gallery ?: array_filter([$product->coverPath(), $product->hover_image]))
            ->map(fn ($src) => $product->mediaUrl($src))
            ->filter()
            ->values()
            ->all();
    }
    $cover = $product->coverUrl();
    $catalogPdf = $product->catalogPdfUrl();
@endphp

@push('meta')
    <x-seo.meta
        :title="$product->name"
        :description="\Illuminate\Support\Str::limit(strip_tags($product->description), 155)"
        :canonical="route('products.show', $product)"
        :image="$cover"
        type="product"
        :price="$product->price_bdt"
    />
@endpush

@push('jsonld')
    <x-seo.jsonld :schema="[
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => $product->description,
        'sku' => $product->sku,
        'image' => $previewPages,
        'brand' => [
            '@type' => 'Brand',
            'name' => 'Latapa',
        ],
        'offers' => [
            '@type' => 'Offer',
            'url' => route('products.show', $product),
            'priceCurrency' => 'BDT',
            'price' => $product->price_bdt,
            'availability' => $product->in_stock
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
        ],
    ]" />
@endpush

@section('content')
    <article
        class="mx-auto grid max-w-7xl gap-12 px-5 py-16 md:grid-cols-5 md:gap-16 md:px-10 md:py-24"
        x-data="{
            stitching: '{{ $product->is_stitched_available ? 'unstitched' : 'stitched' }}',
            size: 'M',
            basePrice: {{ $product->price_bdt }},
            stitchedPrice: {{ $product->stitched_price_bdt ?? $product->price_bdt }},
            stitchedAvailable: {{ $product->is_stitched_available ? 'true' : 'false' }},
            get price() {
                return this.stitching === 'stitched' ? this.stitchedPrice : this.basePrice;
            },
            format(amount) {
                return 'BDT ' + new Intl.NumberFormat('en-BD').format(amount);
            }
        }"
    >
        <div class="md:col-span-3">
            {{-- Same vertical scroll preview style as before — catalog pages as images, not an iframe PDF embed --}}
            <x-lightbox :images="$previewPages">
                <div class="space-y-4">
                    @foreach ($previewPages as $index => $image)
                        <button
                            type="button"
                            class="block w-full overflow-hidden bg-surface"
                            @click="show({{ $index }})"
                        >
                            <img
                                src="{{ $image }}"
                                alt="{{ $product->primary_image_alt ?: ($product->name.' catalog page '.($index + 1)) }}"
                                width="1200"
                                height="1800"
                                loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                class="aspect-[2/3] w-full object-cover"
                            >
                        </button>
                    @endforeach
                </div>
            </x-lightbox>

            @if ($catalogPdf)
                <div class="mt-6 flex items-center justify-between gap-4 hairline-t pt-6">
                    <p class="text-xs uppercase tracking-eyebrow text-muted">Catalog packet (PDF)</p>
                    <a
                        href="{{ $catalogPdf }}"
                        target="_blank"
                        rel="noopener"
                        class="text-xs uppercase tracking-eyebrow text-ink underline underline-offset-4 hover:text-accent"
                    >
                        Open / download PDF
                    </a>
                </div>
            @endif
        </div>

        <div class="md:col-span-2">
            <div class="md:sticky md:top-28">
                <nav aria-label="Breadcrumb" class="text-xs uppercase tracking-eyebrow text-muted">
                    <a href="{{ route('home') }}" class="hover:text-accent">Home</a>
                    <span class="mx-2">/</span>
                    <a href="{{ route('collections.show', $product->category) }}" class="hover:text-accent">{{ $product->category->name }}</a>
                </nav>

                <h1 class="mt-6 font-display text-4xl tracking-display md:text-5xl">{{ $product->name }}</h1>
                <p class="mt-3 text-xs text-muted">{{ $product->fabric }}@if($product->subtitle) · {{ $product->subtitle }}@endif</p>
                <p class="mt-5 text-lg font-medium" x-text="format(price)"></p>

                @if ($product->is_stitched_available)
                    <div class="mt-10">
                        <p class="text-xs uppercase tracking-eyebrow text-muted">Stitching</p>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                class="hairline px-4 py-3 text-xs uppercase tracking-eyebrow transition-colors"
                                :class="stitching === 'unstitched' ? 'bg-ink text-canvas' : 'bg-transparent text-ink'"
                                @click="stitching = 'unstitched'"
                            >
                                Unstitched
                            </button>
                            <button
                                type="button"
                                class="hairline px-4 py-3 text-xs uppercase tracking-eyebrow transition-colors"
                                :class="stitching === 'stitched' ? 'bg-ink text-canvas' : 'bg-transparent text-ink'"
                                @click="stitching = 'stitched'"
                            >
                                Custom Stitched
                            </button>
                        </div>
                    </div>
                @endif

                <div class="mt-8" x-show="!stitchedAvailable || stitching === 'stitched'">
                    <p class="text-xs uppercase tracking-eyebrow text-muted">Size</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach (($product->enabled_sizes ?: ['XS', 'S', 'M', 'L', 'XL']) as $size)
                            <button
                                type="button"
                                class="hairline min-w-12 px-3 py-2 text-xs transition-colors"
                                :class="size === '{{ $size }}' ? 'bg-ink text-canvas' : 'hover:text-accent'"
                                @click="size = '{{ $size }}'"
                            >
                                {{ $size }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($product->hasStock())
                    <button
                        type="button"
                        class="btn-primary mt-10"
                        @click="$store.cart.add({
                            product_id: {{ $product->id }},
                            name: @js($product->name),
                            sku: @js($product->sku),
                            price: price,
                            quantity: 1,
                            stitching: stitchedAvailable ? stitching : 'unstitched',
                            size: (!stitchedAvailable || stitching === 'stitched') ? size : null
                        })"
                    >
                        Add to Bag
                    </button>
                @else
                    <form method="POST" action="{{ route('stock-alerts.store', $product) }}" class="mt-10 space-y-4">
                        @csrf
                        <p class="text-sm text-accent">Currently out of stock.</p>
                        <input type="email" name="email" placeholder="Email for restock alert" class="field-box" value="{{ old('email', \Illuminate\Support\Facades\Auth::user()?->email) }}">
                        <input type="tel" name="phone" placeholder="01XXXXXXXXX (optional)" class="field-box" value="{{ old('phone') }}">
                        <button type="submit" class="btn-primary">Notify me</button>
                    </form>
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-4">
                    @auth
                        <form method="POST" action="{{ route('wishlist.toggle', $product) }}">
                            @csrf
                            <button type="submit" class="text-xs uppercase tracking-eyebrow {{ !empty($inWishlist) ? 'text-accent' : 'text-muted hover:text-accent' }}">
                                {{ !empty($inWishlist) ? 'Saved to Wishlist' : 'Save to Wishlist' }}
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="text-xs uppercase tracking-eyebrow text-muted hover:text-accent">Login to wishlist</a>
                    @endauth
                    <a href="{{ route('size-guide') }}" class="text-xs uppercase tracking-eyebrow text-muted underline underline-offset-4 hover:text-accent">
                        Size Guide & Custom Stitching
                    </a>
                </div>

                <p class="mt-8 text-sm leading-relaxed text-muted">{{ $product->description }}</p>

                <div class="mt-10">
                    <x-accordion title="Fabric & Measurement Details" :open="true">
                        {{ $product->measurements }}
                    </x-accordion>
                    <x-accordion title="Care Instructions">
                        {{ $product->care }}
                    </x-accordion>
                    <x-accordion title="Delivery & Return Policy">
                        Delivery across Bangladesh within 3–7 working days. Custom stitched pieces may require additional atelier time. Returns accepted for unstitched pieces within 7 days in original condition.
                    </x-accordion>
                </div>
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="mx-auto max-w-7xl px-5 pb-28 md:px-10">
            <h2 class="mb-12 font-display text-3xl tracking-display">More from this edit</h2>
            @include('partials.product-grid', ['products' => $related])
        </section>
    @endif
@endsection

@push('scripts')
<script>
    if (typeof window.latapaTrack === 'function') {
        window.latapaTrack('ViewContent', {
            content_ids: [@json($product->sku)],
            content_name: @json($product->name),
            content_type: 'product',
            value: {{ (int) $product->price_bdt }},
            currency: 'BDT'
        });
    }
</script>
@endpush
