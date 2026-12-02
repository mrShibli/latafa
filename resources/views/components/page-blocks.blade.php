@props(['page' => null])

@php
    /** @var \App\Models\Page|null $page */
    $blocks = $page?->blocks() ?? collect();
@endphp

@foreach ($blocks as $block)
    @php
        $content = $block->content ?? [];
        $image = media_url($content['image'] ?? null);
        $ctaLabel = localized_content($content, 'cta_label');
        $ctaUrl = $content['cta_url'] ?? null;
    @endphp

    @switch($block->type)
        @case('text')
            <section class="mx-auto max-w-3xl px-5 py-16 text-center md:px-10 md:py-20" data-block="text">
                @if (filled($content['eyebrow'] ?? null))
                    <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($content, 'eyebrow') }}</p>
                @endif
                @if (filled($content['title'] ?? null))
                    <h2 class="mt-4 font-display text-4xl tracking-display">{{ localized_content($content, 'title') }}</h2>
                @endif
                @if (filled($content['body'] ?? null))
                    <p class="mt-6 text-sm leading-relaxed text-muted">{!! nl2br(e(localized_content($content, 'body'))) !!}</p>
                @endif
            </section>
            @break

        @case('image_text')
            <section class="mx-auto grid max-w-7xl items-center gap-10 px-5 py-16 md:grid-cols-2 md:px-10 md:py-20" data-block="image_text">
                @if ($image)
                    <div @class(['aspect-[4/5] overflow-hidden bg-surface', 'md:order-2' => ($content['image_side'] ?? 'left') === 'right'])>
                        <img src="{{ $image }}" alt="{{ localized_content($content, 'title') }}" class="h-full w-full object-cover" width="800" height="1000" loading="lazy">
                    </div>
                @endif
                <div>
                    @if (filled($content['eyebrow'] ?? null))
                        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($content, 'eyebrow') }}</p>
                    @endif
                    <h2 class="mt-4 font-display text-4xl tracking-display">{{ localized_content($content, 'title') }}</h2>
                    @if (filled($content['body'] ?? null))
                        <p class="mt-6 text-sm leading-relaxed text-muted">{!! nl2br(e(localized_content($content, 'body'))) !!}</p>
                    @endif
                    @if ($ctaLabel !== '' && $ctaUrl)
                        <a href="{{ $ctaUrl }}" class="btn-primary mt-8 inline-flex w-auto px-10">{{ $ctaLabel }}</a>
                    @endif
                </div>
            </section>
            @break

        @case('banner')
            <section class="relative isolate overflow-hidden bg-ink text-white" data-block="banner">
                @if ($image)
                    <img src="{{ $image }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-70" width="1600" height="700" loading="lazy">
                @endif
                <div class="mx-auto max-w-5xl px-5 py-24 text-center md:px-10 md:py-32">
                    <h2 class="font-display text-4xl tracking-display md:text-6xl">{{ localized_content($content, 'title') }}</h2>
                    @if (filled($content['subtitle'] ?? null))
                        <p class="mt-4 text-sm uppercase tracking-eyebrow">{{ localized_content($content, 'subtitle') }}</p>
                    @endif
                    @if ($ctaLabel !== '' && $ctaUrl)
                        <a href="{{ $ctaUrl }}" class="mt-10 inline-flex border border-white px-10 py-3 text-xs uppercase tracking-eyebrow hover:bg-white hover:text-ink">{{ $ctaLabel }}</a>
                    @endif
                </div>
            </section>
            @break

        @case('faq_list')
            <section class="mx-auto max-w-3xl px-5 py-16 md:px-10 md:py-20" data-block="faq_list">
                @if (filled($content['title'] ?? null))
                    <h2 class="font-display text-4xl tracking-display">{{ localized_content($content, 'title') }}</h2>
                @endif
                <div class="mt-8 divide-y divide-[rgba(28,27,26,0.08)] border-y border-[rgba(28,27,26,0.08)]">
                    @foreach (($content['items'] ?? []) as $item)
                        <details class="group py-5">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-medium">
                                {{ localized($item['q'] ?? '', $item['q_bn'] ?? null) }}
                                <span class="text-muted transition group-open:rotate-45" aria-hidden="true">+</span>
                            </summary>
                            <p class="mt-3 text-sm leading-relaxed text-muted">{!! nl2br(e(localized($item['a'] ?? '', $item['a_bn'] ?? null))) !!}</p>
                        </details>
                    @endforeach
                </div>
            </section>
            @break

        @case('call_to_action')
            <section class="mx-auto max-w-5xl px-5 py-16 md:px-10" data-block="call_to_action">
                <div class="border border-[rgba(28,27,26,0.08)] bg-surface px-6 py-14 text-center md:px-16">
                    <h2 class="font-display text-4xl tracking-display">{{ localized_content($content, 'title') }}</h2>
                    @if (filled($content['body'] ?? null))
                        <p class="mx-auto mt-5 max-w-xl text-sm leading-relaxed text-muted">{!! nl2br(e(localized_content($content, 'body'))) !!}</p>
                    @endif
                    @if ($ctaLabel !== '' && $ctaUrl)
                        <a href="{{ $ctaUrl }}" class="btn-primary mt-8 inline-flex w-auto px-10">{{ $ctaLabel }}</a>
                    @endif
                </div>
            </section>
            @break
    @endswitch
@endforeach
