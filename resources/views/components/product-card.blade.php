@props(['product'])

@php
    /** @var \App\Models\Product $product */
    $cover = $product->coverUrl() ?: $product->primary_image;
    $hover = $product->mediaUrl($product->hover_image) ?: $product->hover_image;
    $displayName = $product->t('name');
@endphp

<article class="group">
    <a href="{{ route('products.show', $product) }}" class="block">
        <div class="relative aspect-[2/3] overflow-hidden bg-surface">
            <img
                src="{{ $cover }}"
                alt="{{ $product->t('primary_image_alt', $displayName) }}"
                width="800"
                height="1200"
                loading="lazy"
                class="absolute inset-0 h-full w-full object-cover transition-transform duration-1000 ease-out group-hover:scale-[1.03]"
            >

            @if ($hover)
                <img
                    src="{{ $hover }}"
                    alt="{{ $displayName }}"
                    width="800"
                    height="1200"
                    loading="lazy"
                    class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-700 ease-out group-hover:opacity-100"
                >
            @endif
        </div>

        <div class="mt-5 space-y-1">
            <h3 class="font-display text-lg text-ink">{{ $displayName }}</h3>
            <p class="text-xs text-muted">{{ $product->fabric }}@if($product->t('subtitle') !== '') · {{ $product->t('subtitle') }}@endif</p>
            <p class="pt-1 text-sm font-medium text-ink">{{ $product->formattedPrice() }}</p>
        </div>
    </a>

    @if ($product->hasStock())
        <button
            type="button"
            class="mt-3 text-xs uppercase tracking-eyebrow text-ink underline decoration-transparent underline-offset-4 transition-all duration-500 hover:text-accent hover:decoration-accent disabled:opacity-40"
            @click.prevent="$store.cart.add({ product_id: {{ $product->id }}, name: @js($displayName), sku: @js($product->sku), price: {{ $product->price_bdt }}, quantity: 1, stitching: @js($product->is_unstitched_available !== false ? 'unstitched' : 'stitched'), size: @js($product->is_unstitched_available === false ? ($product->enabled_sizes[0] ?? 'M') : null) })"
            :disabled="$store.cart.pending"
        >
            + {{ __('Add to Bag') }}
        </button>
    @else
        <p class="mt-3 text-xs uppercase tracking-eyebrow text-muted">{{ __('Currently out of stock.') }}</p>
    @endif
</article>
