@props(['product'])

@php
    /** @var \App\Models\Product $product */
    $cover = $product->coverUrl() ?: $product->primary_image;
    $hover = $product->mediaUrl($product->hover_image) ?: $product->hover_image;
@endphp

<article class="group">
    <a href="{{ route('products.show', $product) }}" class="block">
        <div class="relative aspect-[2/3] overflow-hidden bg-surface">
            <img
                src="{{ $cover }}"
                alt="{{ $product->primary_image_alt ?: ($product->name.' — cover') }}"
                width="800"
                height="1200"
                loading="lazy"
                class="absolute inset-0 h-full w-full object-cover transition-transform duration-1000 ease-out group-hover:scale-[1.03]"
            >

            @if ($hover)
                <img
                    src="{{ $hover }}"
                    alt="{{ $product->name }} — detail view"
                    width="800"
                    height="1200"
                    loading="lazy"
                    class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-700 ease-out group-hover:opacity-100"
                >
            @endif
        </div>

        <div class="mt-5 space-y-1">
            <h3 class="font-display text-lg text-ink">{{ $product->name }}</h3>
            <p class="text-xs text-muted">{{ $product->fabric }}@if($product->subtitle) · {{ $product->subtitle }}@endif</p>
            <p class="pt-1 text-sm font-medium text-ink">{{ $product->formattedPrice() }}</p>
        </div>
    </a>

    <button
        type="button"
        class="mt-3 text-xs uppercase tracking-eyebrow text-ink underline decoration-transparent underline-offset-4 transition-all duration-500 hover:text-accent hover:decoration-accent"
        @click.prevent="$store.cart.add({ product_id: {{ $product->id }}, name: @js($product->name), sku: @js($product->sku), price: {{ $product->price_bdt }}, quantity: 1, stitching: 'unstitched' })"
    >
        + Add
    </button>
</article>
