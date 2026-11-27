@props(['products'])

@if ($products->isEmpty())
    <p class="py-20 text-center text-sm text-muted">No pieces match these filters. Clear filters to view the full edit.</p>
@else
    <div class="grid grid-cols-2 gap-x-6 gap-y-12 lg:grid-cols-4">
        @foreach ($products as $product)
            <x-product-card :product="$product" />
        @endforeach
    </div>
@endif
