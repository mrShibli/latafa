@props(['section'])

@php
    $content = $section->content ?? [];
    $image = media_url($content['image'] ?? null);
    $mobileImage = media_url($content['image_mobile'] ?? null);
    $widthMode = (string) ($content['width_mode'] ?? 'contained');
    $isFull = $widthMode === 'full';
    $heightClass = match ($content['height'] ?? 'compact') {
        'tall' => 'min-h-[300px] md:min-h-[420px]',
        'medium' => 'min-h-[260px] md:min-h-[340px]',
        default => 'min-h-[220px] md:min-h-[270px]',
    };
    $alignment = (string) ($content['alignment'] ?? 'left');
    $alignWrapper = match ($alignment) {
        'center' => 'items-center text-center mx-auto',
        'right' => 'items-start md:items-end text-left md:text-right md:ml-auto',
        default => 'items-start text-left',
    };
    $scrim = \App\Support\HomeSectionResolver::scrimBackground($content['overlay_strength'] ?? 'medium', $alignment);
    $badge = localized_content($content, 'badge');
    $badgeClass = \App\Support\HomeSectionResolver::badgeClasses($content['badge_tone'] ?? 'maroon');
    $title = localized_content($content, 'title');
    $subtitle = localized_content($content, 'subtitle');
    $ctaLabel = localized_content($content, 'cta_label');
    $ctaUrl = localized_url($content['cta_url'] ?? null);
    $alt = localized_content($content, 'alt', $title ?: brand_name());
@endphp

@if ($image)
    <section
        @class([
            'py-6 md:py-10',
            'mx-auto max-w-7xl px-5 md:px-10' => ! $isFull,
        ])
        data-home-section="wide_banner"
    >
        @php $tag = $ctaUrl !== '' ? 'a' : 'div'; @endphp
        <{{ $tag }}
            @if ($ctaUrl !== '') href="{{ $ctaUrl }}" @endif
            class="group relative flex w-full items-center overflow-hidden bg-ink text-canvas {{ $heightClass }}"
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
                    class="h-full w-full object-cover transition-transform duration-1000 ease-out group-hover:scale-[1.03]"
                >
            </picture>

            <div class="absolute inset-0" style="background: {{ $scrim }};" aria-hidden="true"></div>

            <div @class([
                'relative z-10 w-full',
                'mx-auto max-w-7xl px-6 py-10 md:px-10 md:py-12' => $isFull,
                'px-6 py-10 md:px-14 md:py-12' => ! $isFull,
            ])>
                <div class="flex max-w-xl flex-col {{ $alignWrapper }}">
                    @if ($badge !== '')
                        <span class="mb-3 inline-block px-3 py-1 text-[10px] font-medium uppercase tracking-eyebrow {{ $badgeClass }}">
                            {{ $badge }}
                        </span>
                    @endif

                    @if ($title !== '')
                        <h2 class="font-display text-3xl leading-tight tracking-display text-canvas md:text-5xl">
                            {{ $title }}
                        </h2>
                    @endif

                    @if ($subtitle !== '')
                        <p class="mt-3 text-xs font-light leading-relaxed text-canvas/90 md:text-sm">
                            {{ $subtitle }}
                        </p>
                    @endif

                    @if ($ctaLabel !== '')
                        <span class="mt-6 inline-flex items-center gap-2 bg-canvas px-6 py-2.5 text-[11px] uppercase tracking-eyebrow text-ink transition-colors duration-300 group-hover:bg-accent group-hover:text-canvas" style="border-radius: 2px;">
                            <span>{{ $ctaLabel }}</span>
                            <span aria-hidden="true">→</span>
                        </span>
                    @endif
                </div>
            </div>
        </{{ $tag }}>
    </section>
@endif
