<div
    id="latafa-cart-drawer"
    class="latafa-cart-drawer fixed inset-0 z-[100]"
    hidden
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('Bag') }}"
>
    <div
        class="absolute inset-0 bg-black/30"
        data-no-loading
        onclick="window.latafaCloseCart && window.latafaCloseCart()"
    ></div>

    <aside
        class="latafa-cart-drawer__panel absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-surface shadow-2xl"
        data-no-loading
        onclick="event.stopPropagation()"
    >
        <div class="flex items-center justify-between px-6 py-6 hairline-b">
            <h2 class="font-display text-2xl tracking-display">{{ __('Your Bag') }}</h2>
            <button
                type="button"
                class="text-xs uppercase tracking-eyebrow text-muted transition-colors hover:text-accent"
                data-no-loading
                onclick="window.latafaCloseCart && window.latafaCloseCart()"
            >
                {{ __('Close') }}
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-6 py-6" data-lenis-prevent x-data>
            <template x-if="!$store.cart || $store.cart.items.length === 0">
                <div class="space-y-4">
                    <p class="text-sm text-muted">{{ __('Your bag is empty. Explore the latest edit.') }}</p>
                    <a href="{{ localized_route('home') }}" class="inline-flex text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4" onclick="window.latafaCloseCart && window.latafaCloseCart()">
                        {{ __('Continue Shopping') }}
                    </a>
                </div>
            </template>

            <ul class="space-y-8">
                <template x-for="item in ($store.cart ? $store.cart.items : [])" :key="item.key || (item.product_id + '-' + item.stitching + '-' + (item.size || 'os'))">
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
                                    <button type="button" class="text-muted hover:text-accent" data-no-loading aria-label="{{ __('Decrease quantity') }}" @click="$store.cart.update(item.product_id, item.quantity - 1, item.key)" :disabled="$store.cart.pending">−</button>
                                    <span x-text="item.quantity"></span>
                                    <button type="button" class="text-muted hover:text-accent" data-no-loading aria-label="{{ __('Increase quantity') }}" @click="$store.cart.update(item.product_id, item.quantity + 1, item.key)" :disabled="$store.cart.pending">+</button>
                                </div>
                                <button
                                    type="button"
                                    class="text-xs uppercase tracking-eyebrow text-muted underline underline-offset-4 hover:text-accent"
                                    data-no-loading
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

        <div class="px-6 py-6 hairline-t" x-data>
            <div class="mb-5 flex items-center justify-between text-sm">
                <span class="text-muted">{{ __('Subtotal') }}</span>
                <span class="font-medium" x-text="$store.cart ? $store.cart.formatPrice($store.cart.subtotal) : 'BDT 0'"></span>
            </div>
            <a
                href="{{ route('checkout.show') }}"
                class="btn-primary"
                :class="(!$store.cart || $store.cart.count === 0) && 'pointer-events-none opacity-40'"
            >
                {{ __('Checkout') }}
            </a>
        </div>
    </aside>
</div>
