@props(['images' => []])

@php
    /** @var array<int, string> $images */
@endphp

<div
    x-data="{
        open: false,
        active: 0,
        images: @js($images),
        show(index) {
            this.active = index;
            this.open = true;
        },
        next() {
            this.active = (this.active + 1) % this.images.length;
        },
        prev() {
            this.active = (this.active - 1 + this.images.length) % this.images.length;
        }
    }"
    @keydown.escape.window="open = false"
    @keydown.right.window="if (open) next()"
    @keydown.left.window="if (open) prev()"
>
    {{ $slot }}

    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/90 p-6"
        role="dialog"
        aria-modal="true"
        aria-label="Product image lightbox"
    >
        <button type="button" class="absolute right-6 top-6 text-xs uppercase tracking-eyebrow text-canvas hover:text-accent" @click="open = false">Close</button>
        <button type="button" class="absolute left-4 text-canvas/80 hover:text-canvas md:left-8" @click="prev()" aria-label="Previous image">‹</button>
        <img
            :src="images[active]"
            alt="Product gallery image"
            class="max-h-[85vh] max-w-full object-contain"
            width="1200"
            height="1800"
        >
        <button type="button" class="absolute right-4 text-canvas/80 hover:text-canvas md:right-8" @click="next()" aria-label="Next image">›</button>
    </div>
</div>
