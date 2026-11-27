@props([
    'title',
    'open' => false,
])

<div class="hairline-b" x-data="{ open: {{ $open ? 'true' : 'false' }} }">
    <button
        type="button"
        class="flex w-full items-center justify-between py-5 text-left"
        @click="open = !open"
        :aria-expanded="open.toString()"
    >
        <span class="text-sm font-medium tracking-wide text-ink">{{ $title }}</span>
        <span class="text-muted transition-transform duration-300" :class="open && 'rotate-45'">+</span>
    </button>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-cloak
        class="pb-5 text-sm leading-relaxed text-muted"
    >
        {{ $slot }}
    </div>
</div>
