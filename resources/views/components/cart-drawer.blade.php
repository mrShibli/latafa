<div
    x-cloak
    x-show="$store.cart.open"
    class="fixed inset-0 z-50"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('Bag') }}"
>
    <div
        class="absolute inset-0 bg-black/20 backdrop-blur-sm"
        x-show="$store.cart.open"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="$store.cart.hide()"
    ></div>

    <aside
        class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-surface"
        x-show="$store.cart.open"
        x-transition:enter="transition ease-out duration-500"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        @keydown.escape.window="$store.cart.hide()"
    >
        <div class="flex items-center justify-between px-6 py-6 hairline-b">
            <h2 class="font-display text-2xl tracking-display">{{ __('Your Bag') }}</h2>
            <button
                type="button"
                class="text-xs uppercase tracking-eyebrow text-muted transition-colors hover:text-accent"
                @click="$store.cart.hide()"
            >
                {{ __('Close') }}
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-6 py-6" data-lenis-prevent>
            <template x-if="$store.cart.items.length === 0">
                <div class="space-y-4">
                    <p class="text-sm text-muted">{{ __('Your bag is empty. Explore the latest edit.') }}</p>
                    <a href="{{ route('home') }}" class="inline-flex text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4" @click="$store.cart.hide()">
                        {{ __('Continue Shopping') }}
                    </a>
                </div>
            </template>

            <ul class="space-y-8">
                <template x-for="item in $store.cart.items" :key="item.key">
                    <li class="flex gap-4">
                        <div class="aspect-[2/3] w-20 shrink-0 overflow-hidden bg-canvas">
                            <img :src="item.image" :alt="item.name" width="160" height="240" class="h-full w-full object-cover" loading="lazy">
                        </div>
                        <div class="flex flex-1 flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-display text-lg" x-text="item.name"></p>
                                    <p class="mt-1 text-xs text-muted">
                                        <span x-text="item.stitching === 'stitched' ? @js(__('Custom Stitched')) : @js(__('Unstitched'))"></span>
                                        <span x-show="item.size"> · {{ __('Size') }} <span x-text="item.size"></span></span>
                                    </p>
                                </div>
                                <p class="text-sm font-medium" x-text="$store.cart.formatPrice(item.price)"></p>
                            </div>

                            <div class="mt-auto flex items-center justify-between pt-4">
                                <div class="flex items-center gap-3 text-sm">
                                    <button type="button" class="text-muted hover:text-accent" aria-label="{{ __('Decrease quantity') }}" @click="$store.cart.update(item.product_id, item.quantity - 1, item.key)" :disabled="$store.cart.pending">−</button>
                                    <span x-text="item.quantity"></span>
                                    <button type="button" class="text-muted hover:text-accent" aria-label="{{ __('Increase quantity') }}" @click="$store.cart.update(item.product_id, item.quantity + 1, item.key)" :disabled="$store.cart.pending">+</button>
                                </div>
                                <button
                                    type="button"
                                    class="text-xs uppercase tracking-eyebrow text-muted underline underline-offset-4 hover:text-accent"
                                    @click="$store.cart.remove(item.product_id, item.key)"
                                    :disabled="$store.cart.pending"
                                >
                                    {{ __('Remove') }}
                                </button>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        <div class="px-6 py-6 hairline-t">
            <div class="mb-5 flex items-center justify-between text-sm">
                <span class="text-muted">{{ __('Subtotal') }}</span>
                <span class="font-medium" x-text="$store.cart.formatPrice($store.cart.subtotal)"></span>
            </div>
            <a
                href="{{ route('checkout.show') }}"
                class="btn-primary"
                :class="$store.cart.count === 0 && 'pointer-events-none opacity-40'"
            >
                {{ __('Checkout') }}
            </a>
        </div>
    </aside>
</div>
