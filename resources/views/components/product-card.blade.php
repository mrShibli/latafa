@props(['product'])

@php
    /** @var \App\Models\Product $product */
    $cover = $product->coverUrl() ?: $product->primary_image;
    $hover = $product->mediaUrl($product->hover_image) ?: $product->hover_image;
    $displayName = $product->t('name');
    $stitching = $product->is_unstitched_available !== false ? 'unstitched' : 'stitched';
    $size = $product->is_unstitched_available === false ? ($product->enabled_sizes[0] ?? 'M') : null;
@endphp

<article class="group">
    <a href="{{ localized_route('products.show', $product) }}" class="block">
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

            @if ($product->isUpcoming())
                <span class="absolute left-3 top-3 bg-ink/90 px-2.5 py-1 text-[10px] uppercase tracking-eyebrow text-canvas">
                    {{ __('Coming soon') }}
                </span>
            @endif
        </div>

        <div class="mt-5 space-y-1">
            <h3 class="font-display text-lg text-ink">{{ $displayName }}</h3>
            <p class="text-xs text-muted">{{ $product->fabric }}@if($product->t('subtitle') !== '') · {{ $product->t('subtitle') }}@endif</p>
            <p class="pt-1 text-sm font-medium text-ink">{{ $product->formattedPrice() }}</p>
        </div>
    </a>

    @if ($product->isUpcoming())
        <p class="mt-3 box-border w-full overflow-hidden border border-ink/15 px-3 py-2.5 text-center text-[10px] uppercase leading-none tracking-[0.12em] text-muted">
            <span class="inline-block max-w-full truncate align-middle">{{ __('Coming soon') }}</span>
        </p>
    @elseif ($product->hasStock())
        <button
            type="button"
            class="mt-3 w-full border border-ink px-4 py-2.5 text-xs uppercase tracking-eyebrow text-ink transition-colors hover:bg-ink hover:text-canvas disabled:opacity-40"
            data-add-to-bag
            data-product-id="{{ $product->id }}"
            data-name="{{ $displayName }}"
            data-sku="{{ $product->sku }}"
            data-price="{{ $product->price_bdt }}"
            data-stitching="{{ $stitching }}"
            data-size="{{ $size }}"
            data-image="{{ $cover }}"
        >
            + {{ __('Add to Bag') }}
        </button>
    @else
        <p class="mt-3 box-border w-full overflow-hidden border border-danger/25 px-3 py-2.5 text-center text-[10px] uppercase leading-none tracking-[0.12em] text-danger">
            <span class="inline-block max-w-full truncate align-middle">{{ __('Out of stock') }}</span>
        </p>
    @endif
</article>
