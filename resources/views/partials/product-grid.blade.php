@props(['products'])

@if ($products->isEmpty())
    <p class="py-20 text-center text-sm text-muted">
        {{ request()->hasAny(['fabric', 'color', 'min', 'max', 'sort', 'q'])
            ? __('No pieces match these filters. Clear filters to view the full edit.')
            : __('No pieces in this edit yet. Please check back soon.') }}
    </p>
@else
    <div class="grid grid-cols-2 gap-x-6 gap-y-12 lg:grid-cols-4">
        @foreach ($products as $product)
            <x-product-card :product="$product" />
        @endforeach
    </div>
@endif
