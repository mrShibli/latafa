@props([
    'action',
    'fabrics' => collect(),
    'filters' => ['price' => '', 'fabric' => '', 'stitching' => ''],
    'preserve' => [],
])

<div x-data="{ open: false }">
    <button
        type="button"
        class="text-xs uppercase tracking-eyebrow text-ink underline decoration-transparent underline-offset-4 transition-all hover:text-accent hover:decoration-accent"
        @click="open = true"
    >
        Filter
    </button>

    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50"
        role="dialog"
        aria-modal="true"
        aria-label="Filter collection"
    >
        <div
            class="absolute inset-0 bg-black/20 backdrop-blur-sm"
            x-show="open"
            x-transition.opacity.duration.300ms
            @click="open = false"
        ></div>

        <aside
            class="absolute inset-y-0 right-0 flex w-full max-w-sm flex-col bg-surface"
            x-show="open"
            x-transition:enter="transition ease-out duration-500"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            @keydown.escape.window="open = false"
        >
            <div class="flex items-center justify-between px-6 py-6 hairline-b">
                <h2 class="font-display text-2xl">Filter</h2>
                <button type="button" class="text-xs uppercase tracking-eyebrow text-muted hover:text-accent" @click="open = false">Close</button>
            </div>

            <form method="GET" action="{{ $action }}" class="flex flex-1 flex-col overflow-y-auto px-6 py-8" data-lenis-prevent>
                @foreach ($preserve as $key => $value)
                    @if ($value !== '' && $value !== null)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach

                <fieldset class="space-y-4">
                    <legend class="text-xs uppercase tracking-eyebrow text-muted">Price Tier</legend>
                    @foreach ([
                        '1500-3000' => 'BDT 1,500–3,000',
                        '3000-6000' => 'BDT 3,000–6,000',
                        '6000+' => 'BDT 6,000+',
                    ] as $value => $label)
                        <label class="flex items-center gap-3 text-sm text-ink">
                            <input type="radio" name="price" value="{{ $value }}" @checked(($filters['price'] ?? '') === $value) class="accent-accent">
                            {{ $label }}
                        </label>
                    @endforeach
                </fieldset>

                <fieldset class="mt-10 space-y-4">
                    <legend class="text-xs uppercase tracking-eyebrow text-muted">Fabric</legend>
                    @foreach ($fabrics as $fabric)
                        <label class="flex items-center gap-3 text-sm text-ink">
                            <input type="radio" name="fabric" value="{{ $fabric }}" @checked(($filters['fabric'] ?? '') === $fabric) class="accent-accent">
                            {{ $fabric }}
                        </label>
                    @endforeach
                </fieldset>

                <fieldset class="mt-10 space-y-4">
                    <legend class="text-xs uppercase tracking-eyebrow text-muted">Stitching Status</legend>
                    <label class="flex items-center gap-3 text-sm text-ink">
                        <input type="radio" name="stitching" value="unstitched" @checked(($filters['stitching'] ?? '') === 'unstitched') class="accent-accent">
                        Unstitched
                    </label>
                    <label class="flex items-center gap-3 text-sm text-ink">
                        <input type="radio" name="stitching" value="stitched" @checked(($filters['stitching'] ?? '') === 'stitched') class="accent-accent">
                        Custom Stitched Available
                    </label>
                </fieldset>

                <div class="mt-auto space-y-3 pt-12">
                    <button type="submit" class="btn-primary">Apply Filters</button>
                    <a href="{{ $action }}{{ isset($preserve['q']) && $preserve['q'] ? '?q='.urlencode($preserve['q']) : '' }}" class="block text-center text-xs uppercase tracking-eyebrow text-muted hover:text-accent">
                        Clear all
                    </a>
                </div>
            </form>
        </aside>
    </div>
</div>
