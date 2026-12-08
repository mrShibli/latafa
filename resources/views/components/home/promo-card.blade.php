@props([
    'item' => [],
    'aspectClass' => 'aspect-[4/5]',
    'titleClass' => 'text-2xl md:text-4xl',
    'defaultPosition' => 'bottom_left',
])

@php
    $image = media_url($item['image'] ?? null);
    $mobileImage = media_url($item['image_mobile'] ?? null);
    $title = localized_content($item, 'title');
    $subtitle = localized_content($item, 'subtitle');
    $badge = localized_content($item, 'badge');
    $badgeClass = \App\Support\HomeSectionResolver::badgeClasses($item['badge_tone'] ?? 'dark');
    $ctaLabel = localized_content($item, 'cta_label');
    $ctaUrl = localized_url($item['cta_url'] ?? null);
    $alt = localized_content($item, 'alt', $title ?: brand_name());
    $position = (string) ($item['text_position'] ?? $defaultPosition);

    $alignClasses = match ($position) {
        'center' => 'items-center justify-center text-center',
        'bottom_center' => 'items-center justify-end text-center',
        default => 'items-start justify-end text-left',
    };

    $scrim = \App\Support\HomeSectionResolver::scrimBackground(
        'medium',
        $position === 'center' ? 'center' : 'bottom'
    );
@endphp

@if ($image)
    @php $tag = $ctaUrl !== '' ? 'a' : 'div'; @endphp
    <{{ $tag }}
        @if ($ctaUrl !== '') href="{{ $ctaUrl }}" @endif
        class="group relative block w-full overflow-hidden bg-surface {{ $aspectClass }}"
    >
        <picture class="absolute inset-0 block h-full w-full">
            @if ($mobileImage)
                <source media="(max-width: 767px)" srcset="{{ $mobileImage }}">
            @endif
            <img
                src="{{ $image }}"
                alt="{{ $alt }}"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition-transform duration-1000 ease-out group-hover:scale-[1.04]"
            >
        </picture>

        <div class="absolute inset-0 transition-opacity duration-500 group-hover:opacity-90" style="background: {{ $scrim }};" aria-hidden="true"></div>

        <div class="relative z-10 flex h-full w-full flex-col p-6 text-canvas md:p-9 {{ $alignClasses }}">
            @if ($badge !== '')
                <span class="mb-3 inline-block px-3 py-1 text-[10px] font-medium uppercase tracking-eyebrow {{ $badgeClass }}">
                    {{ $badge }}
                </span>
            @endif

            @if ($title !== '')
                <h3 class="font-display leading-tight tracking-display text-canvas {{ $titleClass }}">
                    {{ $title }}
                </h3>
            @endif

            @if ($subtitle !== '')
                <p class="mt-2 max-w-md text-xs font-light leading-relaxed text-canvas/90 md:text-sm">
                    {{ $subtitle }}
                </p>
            @endif

            @if ($ctaLabel !== '')
                <span class="mt-4 inline-flex items-center gap-2 border-b border-canvas/75 pb-1 text-[11px] uppercase tracking-eyebrow text-canvas transition-colors group-hover:border-canvas">
                    <span>{{ $ctaLabel }}</span>
                    <span aria-hidden="true" class="transition-transform duration-300 group-hover:translate-x-1">→</span>
                </span>
            @endif
        </div>
    </{{ $tag }}>
@endif
