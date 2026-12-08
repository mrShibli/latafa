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
    $catalogPageUrl = $product->catalogPageUrl();
    $hasImagePreview = $previewPages !== [];
    $hasCatalogPdf = filled($catalogPageUrl);
    $seoTitle = $product->t('meta_title', $product->t('name'));
    $seoDescription = $product->t(
        'meta_description',
        \Illuminate\Support\Str::limit(strip_tags((string) ($product->t('description', $product->t('subtitle', $product->t('name'))))), 155)
    );
    $seoImage = $product->og_image
        ? ($product->mediaUrl($product->og_image) ?: $product->og_image)
        : $cover;
    $productUrl = localized_route('products.show', $product);
    $canonicalUrl = $product->resolvedCanonical($productUrl);
    $orgName = brand_name();
    $breadcrumbItems = [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Home',
            'item' => localized_route('home'),
        ],
    ];
    if ($product->category) {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => $product->category->t('name'),
            'item' => localized_route('collections.show', $product->category),
        ];
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $product->t('name'),
            'item' => $productUrl,
        ];
    } else {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => $product->t('name'),
            'item' => $productUrl,
        ];
    }
@endphp

@push('meta')
    <x-seo.meta
        :title="$seoTitle"
        :description="$seoDescription"
        :canonical="$canonicalUrl"
        :hreflang-from="$productUrl"
        :image="$seoImage"
        type="product"
        :price="$product->price_bdt"
        :robots="$product->robotsMeta()"
    />
@endpush

@push('jsonld')
    <x-seo.jsonld :schema="[
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Product',
                'name' => $product->t('name'),
                'description' => $product->t('description'),
                'sku' => $product->sku,
                'image' => $previewPages,
                'brand' => [
                    '@type' => 'Brand',
                    'name' => $orgName,
                ],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $productUrl,
                    'priceCurrency' => 'BDT',
                    'price' => $product->price_bdt,
                    'availability' => $product->isUpcoming()
                        ? 'https://schema.org/PreOrder'
                        : ($product->in_stock
                            ? 'https://schema.org/InStock'
                            : 'https://schema.org/OutOfStock'),
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => $breadcrumbItems,
            ],
        ],
    ]" />
@endpush

@section('content')
    <article
        class="mx-auto grid max-w-7xl gap-12 px-5 py-16 md:grid-cols-5 md:gap-16 md:px-10 md:py-24"
        x-data="{
            stitching: @js($product->is_stitched_available && $product->is_unstitched_available !== false ? 'unstitched' : ($product->is_stitched_available ? 'stitched' : 'unstitched')),
            size: @js(($product->enabled_sizes[0] ?? 'M')),
            quantity: 1,
            basePrice: {{ $product->price_bdt }},
            stitchedPrice: {{ $product->stitched_price_bdt ?? $product->price_bdt }},
            stitchedAvailable: {{ $product->is_stitched_available ? 'true' : 'false' }},
            unstitchedAvailable: {{ $product->is_unstitched_available !== false ? 'true' : 'false' }},
            pending: false,
            get price() {
                return this.stitching === 'stitched' ? this.stitchedPrice : this.basePrice;
            },
            cartPayload() {
                return {
                    product_id: {{ $product->id }},
                    name: @js($product->name),
                    sku: @js($product->sku),
                    price: this.price,
                    quantity: Math.max(1, this.quantity || 1),
                    stitching: this.stitchedAvailable ? this.stitching : 'unstitched',
                    size: (!this.stitchedAvailable || this.stitching === 'stitched') ? this.size : null,
                };
            },
            needsSize() {
                return !this.stitchedAvailable || this.stitching === 'stitched';
            },
            async addToBag() {
                if (this.needsSize() && !this.size) {
                    return;
                }
                this.pending = true;
                await $store.cart.add(this.cartPayload());
                this.pending = false;
            },
            async buyNow() {
                if (this.needsSize() && !this.size) {
                    return;
                }
                this.pending = true;
                await $store.cart.buyNow(this.cartPayload());
                this.pending = false;
            },
            format(amount) {
                return 'BDT ' + new Intl.NumberFormat('en-BD').format(amount);
            }
        }"
    >
        <div class="md:col-span-3">
            @if ($hasImagePreview)
                <x-lightbox :images="$previewPages">
                    <div class="space-y-4">
                        @foreach ($previewPages as $index => $image)
                            <button
                                type="button"
                                class="group relative block w-full cursor-zoom-in overflow-hidden bg-surface"
                                @click="show({{ $index }})"
                                aria-label="{{ ($product->t('name') ?: $product->name).' — '.($index + 1) }}"
                            >
                                <img
                                    src="{{ $image }}"
                                    alt="{{ $product->primary_image_alt ?: ($product->name.' catalog page '.($index + 1)) }}"
                                    loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                    decoding="async"
                                    class="block h-auto w-full transition-transform duration-500 ease-out group-hover:scale-[1.01]"
                                >
                                <span
                                    class="pointer-events-none absolute bottom-3 right-3 inline-flex h-8 w-8 items-center justify-center rounded-full bg-canvas/85 text-ink opacity-0 shadow-sm transition-opacity duration-300 group-hover:opacity-100"
                                    aria-hidden="true"
                                >
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <circle cx="11" cy="11" r="6.5"/>
                                        <path d="M16 16l4.5 4.5M11 8.5v5M8.5 11h5" stroke-linecap="round"/>
                                    </svg>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </x-lightbox>
            @elseif (! $hasCatalogPdf)
                <div class="aspect-[2/3] w-full bg-surface"></div>
            @endif

            @if ($hasCatalogPdf)
                <div @class([
                    'mt-6 hairline-t pt-6' => $hasImagePreview,
                    'flex aspect-[2/3] w-full items-center justify-center bg-surface p-8' => ! $hasImagePreview,
                ])>
                    <a
                        href="{{ $catalogPageUrl }}"
                        @class(['btn-primary', 'max-w-xs' => ! $hasImagePreview])
                    >
                        {{ __('View Full Catalog') }}
                    </a>
                </div>
            @endif
        </div>

        <div class="md:col-span-2">
            <div class="md:sticky md:top-28">
                <nav aria-label="Breadcrumb" class="text-xs uppercase tracking-eyebrow text-muted">
                    <a href="{{ route('home') }}" class="hover:text-accent">{{ __('Home') }}</a>
                    @if ($product->category)
                        <span class="mx-2">/</span>
                        <a href="{{ route('collections.show', $product->category) }}" class="hover:text-accent">{{ $product->category->t('name') }}</a>
                    @endif
                </nav>

                <h1 class="mt-6 font-display text-4xl tracking-display md:text-5xl">{{ $product->t('name') }}</h1>
                <p class="mt-3 text-xs text-muted">{{ $product->fabric }}@if($product->subtitle) · {{ $product->subtitle }}@endif</p>
                <p class="mt-5 text-lg font-medium" x-text="format(price)"></p>

                @if ($product->isUpcoming())
                    <p class="mt-4 inline-flex border border-ink/15 px-3 py-1.5 text-[10px] uppercase tracking-eyebrow text-ink">
                        {{ __('Coming soon') }}
                    </p>
                    @if ($product->expected_at)
                        <p class="mt-3 text-sm text-muted">
                            {{ __('Expected') }}:
                            <span class="text-ink">{{ $product->expected_at->timezone(config('app.timezone'))->format('d M Y') }}</span>
                        </p>
                    @endif
                @endif

                @if (! $product->isUpcoming() && $product->is_stitched_available)
                    <div class="mt-10">
                        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Stitching') }}</p>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            @if ($product->is_unstitched_available !== false)
                                <button
                                    type="button"
                                    class="hairline px-4 py-3 text-xs uppercase tracking-eyebrow transition-colors"
                                    :class="stitching === 'unstitched' ? 'bg-ink text-canvas' : 'bg-transparent text-ink'"
                                    @click="stitching = 'unstitched'"
                                >
                                    {{ __('Unstitched') }}
                                </button>
                            @endif
                            <button
                                type="button"
                                class="hairline px-4 py-3 text-xs uppercase tracking-eyebrow transition-colors"
                                :class="stitching === 'stitched' ? 'bg-ink text-canvas' : 'bg-transparent text-ink'"
                                @click="stitching = 'stitched'"
                            >
                                {{ __('Custom Stitched') }}
                            </button>
                        </div>
                        <p class="mt-3 text-xs text-muted" x-show="stitching === 'stitched'" x-cloak>
                            {{ __('Select a size below. Saved account measurements are attached at checkout when you are signed in.') }}
                            <a href="{{ route('size-guide') }}" class="ml-1 underline underline-offset-4 hover:text-accent">{{ __('Size Guide') }}</a>
                        </p>
                    </div>
                @endif

                @if (! $product->isUpcoming())
                    <div class="mt-8" x-show="needsSize()" x-cloak>
                        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Size') }}</p>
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
                        <p class="mt-2 text-xs text-danger" x-show="needsSize() && !size" x-cloak>{{ __('Please select a size.') }}</p>
                    </div>
                @endif

                @if ($product->isUpcoming())
                    <form method="POST" action="{{ route('stock-alerts.store', $product) }}" class="relative mt-10 space-y-4">
                        @csrf
                        <x-honeypot id="stock-alert" />
                        <p class="text-sm text-muted">{{ __('Get notified when this piece launches.') }}</p>
                        <div>
                            <input type="email" name="email" placeholder="{{ __('Email') }}" class="field-box" value="{{ old('email', \Illuminate\Support\Facades\Auth::user()?->email) }}">
                            @error('email') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="tel" name="phone" placeholder="01XXXXXXXXX (optional)" class="field-box" value="{{ old('phone') }}">
                            @error('phone') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        @error('contact') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary">{{ __('Notify me') }}</button>
                    </form>
                @elseif ($product->hasStock())
                    <div class="mt-10 flex items-center gap-4">
                        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Qty') }}</p>
                        <div class="flex items-center gap-3 text-sm">
                            <button type="button" class="text-muted hover:text-accent" aria-label="{{ __('Decrease quantity') }}" @click="quantity = Math.max(1, quantity - 1)">−</button>
                            <span class="min-w-6 text-center" x-text="quantity"></span>
                            <button type="button" class="text-muted hover:text-accent" aria-label="{{ __('Increase quantity') }}" @click="quantity = quantity + 1">+</button>
                        </div>
                    </div>

                    <div class="mt-6 hidden gap-3 md:flex">
                        <button
                            type="button"
                            class="btn-primary flex-1"
                            @click="buyNow()"
                            :disabled="pending || $store.cart.pending"
                        >
                            <span x-text="pending || $store.cart.pending ? @js(__('Please wait…')) : @js(__('Buy Now'))"></span>
                        </button>
                        <button
                            type="button"
                            class="flex-1 border border-ink px-6 py-3 text-xs uppercase tracking-eyebrow text-ink transition-colors hover:bg-ink hover:text-canvas disabled:opacity-40"
                            @click="addToBag()"
                            :disabled="pending || $store.cart.pending"
                        >
                            {{ __('Add to Bag') }}
                        </button>
                    </div>

                    <div class="fixed inset-x-0 bottom-0 z-30 flex gap-2 border-t border-[rgba(28,27,26,0.08)] bg-canvas/95 px-4 py-3 backdrop-blur-md md:hidden">
                        <button
                            type="button"
                            class="btn-primary flex-1"
                            @click="buyNow()"
                            :disabled="pending || $store.cart.pending"
                        >
                            <span x-text="pending || $store.cart.pending ? @js(__('Please wait…')) : @js(__('Buy Now'))"></span>
                        </button>
                        <button
                            type="button"
                            class="flex-1 border border-ink px-4 py-3 text-[10px] uppercase tracking-eyebrow text-ink disabled:opacity-40"
                            @click="addToBag()"
                            :disabled="pending || $store.cart.pending"
                        >
                            {{ __('Add to Bag') }}
                        </button>
                    </div>
                    <div class="h-20 md:hidden" aria-hidden="true"></div>
                @else
                    <form method="POST" action="{{ route('stock-alerts.store', $product) }}" class="relative mt-10 space-y-4">
                        @csrf
                        <x-honeypot id="stock-alert" />
                        <p class="text-sm text-danger">{{ __('Out of stock') }}</p>
                        <div>
                            <input type="email" name="email" placeholder="{{ __('Email for restock alert') }}" class="field-box" value="{{ old('email', \Illuminate\Support\Facades\Auth::user()?->email) }}">
                            @error('email') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="tel" name="phone" placeholder="01XXXXXXXXX (optional)" class="field-box" value="{{ old('phone') }}">
                            @error('phone') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        @error('contact') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary">{{ __('Notify me') }}</button>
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

                <p class="mt-8 text-sm leading-relaxed text-muted">{{ $product->t('description') }}</p>

                <div class="mt-10">
                    <x-accordion title="Fabric & Measurement Details" :open="true">
                        {{ $product->measurements }}
                    </x-accordion>
                    <x-accordion title="Care Instructions">
                        {{ $product->care }}
                    </x-accordion>
                    <x-accordion title="Delivery & Return Policy">
                        Delivery across Bangladesh within 3–7 working days. Custom stitched pieces may require additional atelier time. Returns accepted within 7 days for unused pieces with tags; custom-stitched returns for size or atelier issues within 48 hours of delivery.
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
    if (typeof window.latafaTrack === 'function') {
        window.latafaTrack('ViewContent', {
            content_ids: [@json($product->sku)],
            content_name: @json($product->name),
            content_type: 'product',
            value: {{ (int) $product->price_bdt }},
            currency: 'BDT'
        });
    }
</script>
@endpush
