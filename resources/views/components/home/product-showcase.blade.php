@props(['section', 'products' => collect()])

@php
    $content = $section->content ?? [];
    $mobileLayout = (string) ($content['mobile_layout'] ?? 'scroll');
@endphp

@if ($products->isNotEmpty())
    <section class="mx-auto max-w-7xl px-5 py-14 md:px-10 md:py-20" data-home-section="product_showcase">
        <x-home.section-header :content="$content" align="between" />

        @if ($mobileLayout === 'scroll')
            <div class="-mx-5 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-2 md:mx-0 md:grid md:grid-cols-4 md:gap-x-6 md:gap-y-12 md:overflow-visible md:px-0 md:pb-0">
                @foreach ($products as $product)
                    <div class="w-[68vw] shrink-0 snap-start sm:w-[44vw] md:w-auto">
                        <x-product-card :product="$product" />
                    </div>
                @endforeach
            </div>
        @else
            <div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4 lg:gap-y-12">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        @endif
    </section>
@endif
