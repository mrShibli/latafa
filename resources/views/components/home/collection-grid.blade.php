@props(['section'])

@php
    $content = $section->content ?? [];
    $items = collect($content['items'] ?? [])->filter(fn ($item): bool => is_array($item) && filled($item['image'] ?? null))->values();
    $layout = (string) ($content['layout'] ?? 'editorial_3');
@endphp

@if ($items->isNotEmpty())
    <section class="mx-auto max-w-7xl px-5 py-14 md:px-10 md:py-20" data-home-section="collection_grid">
        <x-home.section-header :content="$content" />

        @if ($layout === 'editorial_3' && $items->count() >= 3)
            @php
                $lead = $items->first();
                $secondary = $items->slice(1, 2);
                $overflow = $items->slice(3);
            @endphp
            <div class="grid grid-cols-1 gap-5 md:grid-cols-12 md:gap-6">
                <div class="md:col-span-7">
                    <x-home.promo-card
                        :item="$lead"
                        aspect-class="aspect-[4/5] md:aspect-auto md:h-full md:min-h-[540px]"
                        title-class="text-3xl md:text-5xl"
                    />
                </div>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 md:col-span-5 md:grid-cols-1 md:gap-6">
                    @foreach ($secondary as $item)
                        <x-home.promo-card
                            :item="$item"
                            aspect-class="aspect-[4/3] md:aspect-[16/10]"
                            title-class="text-2xl md:text-3xl"
                        />
                    @endforeach
                </div>
            </div>

            @if ($overflow->isNotEmpty())
                <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 md:gap-8">
                    @foreach ($overflow as $item)
                        <x-home.promo-card :item="$item" aspect-class="aspect-[3/4]" title-class="text-2xl md:text-3xl" />
                    @endforeach
                </div>
            @endif
        @else
            @php
                $gridClasses = match ($layout) {
                    'grid_2' => 'grid-cols-1 sm:grid-cols-2 gap-6 md:gap-8',
                    'grid_4' => 'grid-cols-2 lg:grid-cols-4 gap-4 md:gap-8',
                    default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8',
                };
                $titleClass = $layout === 'grid_4' ? 'text-xl md:text-2xl' : 'text-2xl md:text-3xl';
            @endphp
            <div class="grid {{ $gridClasses }}">
                @foreach ($items as $item)
                    <x-home.promo-card :item="$item" aspect-class="aspect-[3/4]" :title-class="$titleClass" />
                @endforeach
            </div>
        @endif
    </section>
@endif
