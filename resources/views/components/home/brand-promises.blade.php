@props(['section'])

@php
    $content = $section->content ?? [];
    $items = collect($content['items'] ?? [])->filter(fn ($item): bool => is_array($item) && filled($item['title'] ?? null))->values();
@endphp

@if ($items->isNotEmpty())
    <section class="hairline-t hairline-b bg-surface/65 py-14 md:py-16" data-home-section="brand_promises">
        <div class="mx-auto max-w-7xl px-5 md:px-10">
            <x-home.section-header :content="$content" />

            <div class="grid grid-cols-2 gap-8 lg:grid-cols-{{ min(4, max(2, $items->count())) }} lg:gap-10">
                @foreach ($items as $item)
                    @php
                        $icon = (string) ($item['icon'] ?? 'sparkles');
                        $title = localized_content($item, 'title');
                        $body = localized_content($item, 'body');
                    @endphp
                    <div class="text-center md:text-left">
                        <div class="mx-auto mb-4 flex h-10 w-10 items-center justify-center rounded-full border border-ink/15 text-accent md:mx-0" aria-hidden="true">
                            @switch($icon)
                                @case('truck')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35">
                                        <path d="M3 6h11v10H3zM14 10h4l3 3v3h-7v-6z" stroke-linejoin="round"/>
                                        <circle cx="7.5" cy="18" r="2"/>
                                        <circle cx="17.5" cy="18" r="2"/>
                                    </svg>
                                    @break
                                @case('shield')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35">
                                        <path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z" stroke-linejoin="round"/>
                                        <path d="M9.5 12l1.8 1.8L15 10" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    @break
                                @case('chat')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35">
                                        <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8A2.5 2.5 0 0 1 17.5 16H9l-5 4V5.5z" stroke-linejoin="round"/>
                                    </svg>
                                    @break
                                @default
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35">
                                        <path d="M12 3l1.9 5.2L19 10l-5.1 1.8L12 17l-1.9-5.2L5 10l5.1-1.8L12 3z" stroke-linejoin="round"/>
                                    </svg>
                            @endswitch
                        </div>
                        <h3 class="font-display text-xl tracking-display text-ink">{{ $title }}</h3>
                        @if ($body !== '')
                            <p class="mt-2 text-xs leading-relaxed text-muted md:text-sm">{{ $body }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
