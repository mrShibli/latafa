@props([
    'url',
    'downloadUrl' => null,
    'label' => null,
    'standalone' => false,
])

@php
    $label = $label ?: __('Catalog page');
    $downloadUrl = $downloadUrl ?: $url;
@endphp

<div
    {{ $attributes->class($standalone ? '' : 'mt-6 hairline-t pt-6') }}
    x-data="catalogPdfScroller({ url: @js($url), label: @js($label) })"
    x-init="init()"
>
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Catalog') }}</p>
        <a
            href="{{ $downloadUrl }}"
            target="_blank"
            rel="noopener"
            class="text-xs uppercase tracking-eyebrow text-ink underline-offset-4 hover:underline"
        >
            {{ __('Open / download PDF') }}
        </a>
    </div>

    <div
        x-show="status === 'loading'"
        x-cloak
        class="flex aspect-[2/3] w-full items-center justify-center bg-surface text-xs uppercase tracking-eyebrow text-muted"
        role="status"
    >
        {{ __('Loading catalog…') }}
    </div>

    <div
        x-show="status === 'error'"
        x-cloak
        class="bg-surface px-5 py-10 text-sm text-muted"
        role="alert"
    >
        <p x-text="errorMessage"></p>
        <a href="{{ $downloadUrl }}" target="_blank" rel="noopener" class="mt-3 inline-block underline underline-offset-4">
            {{ __('Open / download PDF') }}
        </a>
    </div>

    {{-- Stacked pages: website page scrolls; each canvas is just another section --}}
    <div
        x-ref="scroller"
        x-show="status === 'ready'"
        class="space-y-4"
        role="list"
        aria-label="{{ __('Catalog pages') }}"
    >
        <template x-for="page in pages" :key="page.num">
            <div
                class="relative w-full overflow-hidden bg-surface"
                :class="page.rendered ? '' : 'aspect-[2/3]'"
                role="listitem"
                :data-page="page.num"
                :aria-busy="(!page.rendered && !page.failed).toString()"
                :aria-label="label + ' ' + page.num"
            >
                <div
                    class="pointer-events-none absolute inset-0 flex items-center justify-center text-xs uppercase tracking-eyebrow text-muted"
                    x-show="!page.rendered && !page.failed"
                    x-cloak
                >
                    <span x-text="'{{ __('Page') }} ' + page.num"></span>
                </div>
                <div
                    class="absolute inset-0 flex items-center justify-center px-5 text-sm text-muted"
                    x-show="page.failed"
                    x-cloak
                >
                    {{ __('Page could not load') }}
                </div>
                <canvas class="block w-full bg-surface"></canvas>
            </div>
        </template>
    </div>
</div>
