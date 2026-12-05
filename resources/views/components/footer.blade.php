@props(['categories' => collect()])

@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories */
    /** @var array<string, mixed> $siteSettings */
    $general = $siteSettings ?? \App\Models\Setting::group('general');
    $footer = \App\Support\SiteNavigation::footer();
    $columns = collect($footer['columns'])->where('visible', true)->values();
    $contactLines = \App\Support\SiteNavigation::contactLines();
    $showCollections = $footer['show_collections'] && $categories->isNotEmpty();
    $columnCount = 1 + ($showCollections ? 1 : 0) + max($columns->count(), $contactLines === [] ? 0 : 1);
    $gridClass = match (true) {
        $columnCount <= 2 => 'md:grid-cols-2',
        $columnCount === 3 => 'md:grid-cols-3',
        $columnCount === 4 => 'md:grid-cols-4',
        $columnCount === 5 => 'md:grid-cols-3 lg:grid-cols-5',
        default => 'md:grid-cols-3 lg:grid-cols-6',
    };
@endphp

<footer class="hairline-t mt-28 bg-canvas">
    <div class="mx-auto grid max-w-7xl gap-12 px-5 py-20 md:px-10 {{ $gridClass }}">
        <div>
            <x-brand-mark
                as="p"
                class="font-display text-3xl tracking-display text-ink"
                img-class="h-10 w-auto max-w-[12rem] object-contain object-left"
            />
            <p class="mt-4 max-w-xs text-sm leading-relaxed text-muted">
                {{ localized_content($footer, 'tagline') }}
            </p>
        </div>

        @if ($showCollections)
            <div>
                <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($footer, 'collections_title', __('Collections')) }}</p>
                <ul class="mt-5 space-y-3">
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ localized_route('collections.show', $category) }}" class="text-sm text-ink transition-colors hover:text-accent">
                                {{ $category->t('name') }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @foreach ($columns as $column)
            <div>
                <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($column, 'title') }}</p>
                <ul class="mt-5 space-y-3 text-sm text-ink">
                    @foreach ($column['links'] as $link)
                        <li><a href="{{ $link['url'] }}" class="hover:text-accent">{{ localized_content($link, 'label') }}</a></li>
                    @endforeach

                    @if ($loop->last)
                        @foreach ($contactLines as $line)
                            <li @class(['text-muted', 'pt-2' => $loop->first])>
                                @if ($line['url'])
                                    <a href="{{ $line['url'] }}" class="hover:text-accent" @if (str_starts_with($line['url'], 'http')) target="_blank" rel="noopener" @endif>{{ $line['value'] }}</a>
                                @else
                                    {{ $line['value'] }}
                                @endif
                            </li>
                        @endforeach
                    @endif
                </ul>
            </div>
        @endforeach

        @if ($columns->isEmpty() && $contactLines !== [])
            <div>
                <ul class="space-y-3 text-sm text-muted">
                    @foreach ($contactLines as $line)
                        <li>
                            @if ($line['url'])
                                <a href="{{ $line['url'] }}" class="hover:text-accent">{{ $line['value'] }}</a>
                            @else
                                {{ $line['value'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="hairline-t px-5 py-6 text-center text-xs tracking-eyebrow uppercase text-muted md:px-10">
        {{ localized_content($footer, 'copyright') }}
    </div>
</footer>
