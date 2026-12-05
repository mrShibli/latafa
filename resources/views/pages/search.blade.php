@extends('layouts.app')

@php
    /** @var string $q */
    /** @var bool $isSearching */
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator|null $products */
    /** @var array<int, string> $fabrics */
@endphp

@push('meta')
    <x-seo.meta
        :title="$q !== '' ? (locale_is_bn() ? 'সার্চ: '.$q : 'Search: '.$q) : (locale_is_bn() ? 'সার্চ' : 'Search')"
        :description="seo_default_description(locale_is_bn() ? 'লাতাফার এথনিক ও ফেস্টিভ কালেকশন সার্চ করুন।' : 'Search Latafa ethnic and festive collections.')"
        :canonical="localized_route('search', array_filter(['q' => $q]))"
        :hreflang-from="localized_route('search')"
        robots="noindex,follow"
    />
@endpush

@section('content')
    <section class="hairline-b px-5 py-16 md:px-10">
        <div class="mx-auto max-w-7xl">
            <h1 class="font-display text-4xl tracking-display md:text-5xl">
                {{ $q !== '' ? __('Results for').' “'.$q.'”' : __('Search') }}
            </h1>
            <form method="GET" action="{{ route('search') }}" class="mt-8 max-w-3xl">
                <label for="q" class="label-quiet">{{ __('Search Latafa') }}</label>
                <div class="flex items-end gap-4">
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $q }}"
                        autofocus
                        placeholder="{{ __('Chiffon, lawn, SKU, শাড়ি…') }}"
                        class="w-full border-0 border-b border-ink/15 bg-transparent py-4 font-display text-3xl tracking-display text-ink outline-none placeholder:text-muted/50 focus:border-accent md:text-4xl"
                    >
                    <button type="submit" class="shrink-0 pb-4 text-xs uppercase tracking-eyebrow text-accent">
                        {{ __('Search') }}
                    </button>
                </div>
            </form>

            <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
                <p class="text-sm text-muted">
                    @if (! $isSearching)
                        {{ __('Search by name, fabric, SKU or category, in English or Bangla.') }}
                    @else
                        {{ trans_choice(':count piece found|:count pieces found', $products->total(), ['count' => $products->total()]) }}
                        @if ($q !== '')
                            {{ __('for') }} <span class="font-display text-xl text-ink">“{{ $q }}”</span>
                        @endif
                    @endif
                </p>

                <x-filter-drawer
                    :action="route('search')"
                    :fabrics="$fabrics"
                    :filters="$filters"
                    :preserve="array_filter(['q' => $q])"
                />
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-16 md:px-10 md:py-20">
        @if ($isSearching && $products->isNotEmpty())
            @include('partials.product-grid', ['products' => $products])
            {{ $products->onEachSide(1)->links('partials.storefront-pagination') }}
        @elseif ($isSearching)
            <div class="text-center">
                <p class="font-display text-3xl tracking-display">{{ $q !== '' ? __('No pieces matched').' “'.$q.'”' : __('No pieces match these filters') }}</p>
                <p class="mx-auto mt-4 max-w-md text-sm text-muted">
                    Try another fabric, silhouette, or browse our best sellers below.
                </p>
            </div>
            <div class="mt-16">
                <h2 class="mb-10 text-center text-xs uppercase tracking-eyebrow text-muted">Best Sellers</h2>
                @include('partials.product-grid', ['products' => $bestSellers])
            </div>
        @else
            <div>
                <h2 class="mb-10 text-xs uppercase tracking-eyebrow text-muted">Curated for you</h2>
                @include('partials.product-grid', ['products' => $bestSellers])
            </div>
        @endif
    </section>
@endsection

@push('scripts')
@if (! empty($q) && $products)
<script>
    if (typeof window.latafaTrack === 'function') {
        window.latafaTrack('Search', {
            search_string: @json($q),
            content_ids: @json($products->getCollection()->pluck('sku')->take(10)->values())
        }@if(!empty($searchEventId)), @json($searchEventId)@endif);
    }
</script>
@endif
@endpush
