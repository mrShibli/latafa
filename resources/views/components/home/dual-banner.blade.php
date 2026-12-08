@props(['section'])

@php
    $content = $section->content ?? [];
    $cards = collect($content['cards'] ?? [])->filter(fn ($card): bool => is_array($card) && filled($card['image'] ?? null))->values();
    $layout = (string) ($content['layout'] ?? 'full_bleed');
    $isFullBleed = $layout === 'full_bleed';
    $aspectClass = match ($content['aspect'] ?? 'portrait') {
        'square' => 'aspect-[4/5] md:aspect-square',
        'landscape' => 'aspect-[4/3]',
        default => 'aspect-[4/5]',
    };
@endphp

@if ($cards->isNotEmpty())
    <section
        @class([
            'py-10 md:py-16',
            'mx-auto max-w-7xl px-5 md:px-10' => ! $isFullBleed,
        ])
        data-home-section="dual_banner"
    >
        @if (filled($content['eyebrow'] ?? null) || filled($content['title'] ?? null))
            <div @class(['mx-auto max-w-7xl px-5 md:px-10' => $isFullBleed])>
                <x-home.section-header :content="$content" />
            </div>
        @endif

        <div @class([
            'grid grid-cols-1 md:grid-cols-2',
            'gap-1 md:gap-1' => $isFullBleed,
            'gap-5 md:gap-8' => ! $isFullBleed,
        ])>
            @foreach ($cards as $card)
                <x-home.promo-card :item="$card" :aspect-class="$aspectClass" title-class="text-3xl md:text-4xl" />
            @endforeach
        </div>
    </section>
@endif
