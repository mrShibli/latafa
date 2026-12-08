@props(['section'])

@php
    $content = $section->content ?? [];
    $items = collect($content['items'] ?? [])->filter(fn ($item): bool => is_array($item) && filled($item['title'] ?? null))->values();
@endphp

@if ($items->isNotEmpty())
    <section class="mx-auto max-w-7xl px-5 py-14 md:px-10 md:py-20" data-home-section="fabric_strip">
        <x-home.section-header :content="$content" />

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:gap-6 lg:grid-cols-{{ min(6, max(3, $items->count())) }}">
            @foreach ($items as $item)
                @php
                    $image = media_url($item['image'] ?? null) ?? '/images/lookbook/hero.webp';
                    $title = localized_content($item, 'title');
                    $subtitle = localized_content($item, 'subtitle');
                    $alt = localized_content($item, 'alt', $title);
                    $ctaUrl = localized_url($item['cta_url'] ?? null) ?: localized_route('search');
                @endphp
                <a href="{{ $ctaUrl }}" class="group block text-center">
                    <div class="hairline relative aspect-square overflow-hidden bg-surface">
                        <img
                            src="{{ $image }}"
                            alt="{{ $alt }}"
                            loading="lazy"
                            decoding="async"
                            class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                        >
                    </div>
                    <p class="mt-3 font-display text-xl tracking-display text-ink transition-colors group-hover:text-accent">{{ $title }}</p>
                    @if ($subtitle !== '')
                        <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
                    @endif
                </a>
            @endforeach
        </div>
    </section>
@endif
