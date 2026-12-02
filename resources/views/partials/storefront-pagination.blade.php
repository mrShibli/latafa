@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */
    /** @var array<int, string|array<int, string>> $elements */
@endphp

@if ($paginator->hasPages())
    <nav class="mt-16 flex items-center justify-between gap-4 text-xs uppercase tracking-eyebrow" aria-label="{{ __('Result pages') }}">
        @if ($paginator->onFirstPage())
            <span class="text-muted/50">{{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="text-accent hover:text-ink">{{ __('Previous') }}</a>
        @endif

        <ol class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-2 text-muted">{{ $element }}</li>
                @else
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex size-9 items-center justify-center border border-ink text-ink">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex size-9 items-center justify-center text-muted hover:text-ink">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ol>

        <span class="text-muted sm:hidden">{{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="text-accent hover:text-ink">{{ __('Next') }}</a>
        @else
            <span class="text-muted/50">{{ __('Next') }}</span>
        @endif
    </nav>
@endif
