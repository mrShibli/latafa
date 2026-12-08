@props([
    'content' => [],
    'fallbackEyebrow' => '',
    'fallbackTitle' => '',
    'fallbackSubtitle' => '',
    'align' => 'center',
])

@php
    $eyebrow = localized_content($content, 'eyebrow', $fallbackEyebrow);
    $title = localized_content($content, 'title', $fallbackTitle);
    $subtitle = localized_content($content, 'subtitle', $fallbackSubtitle);
    $ctaLabel = localized_content($content, 'cta_label');
    $ctaUrl = localized_url($content['cta_url'] ?? null);
    $isCentered = $align === 'center';
@endphp

@if ($eyebrow !== '' || $title !== '' || $subtitle !== '' || ($ctaLabel !== '' && $ctaUrl !== ''))
    <div @class([
        'mb-10 md:mb-12',
        'text-center' => $isCentered,
        'flex flex-col gap-4 md:flex-row md:items-end md:justify-between' => ! $isCentered,
    ])>
        <div @class(['mx-auto max-w-2xl' => $isCentered, 'max-w-2xl' => ! $isCentered])>
            @if ($eyebrow !== '')
                <p class="text-xs uppercase tracking-eyebrow text-muted">{{ $eyebrow }}</p>
            @endif
            @if ($title !== '')
                <h2 class="mt-3 font-display text-3xl tracking-display text-ink md:text-5xl">{{ $title }}</h2>
            @endif
            @if ($subtitle !== '')
                <p class="mt-3 text-sm leading-relaxed text-muted">{{ $subtitle }}</p>
            @endif
        </div>

        @if ($ctaLabel !== '' && $ctaUrl !== '')
            <div @class(['mt-5' => $isCentered, 'shrink-0' => ! $isCentered])>
                <a
                    href="{{ $ctaUrl }}"
                    class="inline-flex items-center gap-2 border-b border-ink/30 pb-1 text-xs uppercase tracking-eyebrow text-ink transition-colors hover:border-accent hover:text-accent"
                >
                    <span>{{ $ctaLabel }}</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        @endif
    </div>
@endif
