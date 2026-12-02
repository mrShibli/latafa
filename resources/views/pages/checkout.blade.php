@extends('layouts.checkout')

@push('meta')
    <x-seo.meta
        title="{{ __('Checkout') }}"
        description="Complete your Latafa order. We deliver across Bangladesh and will call to confirm."
        :canonical="route('checkout.show')"
        robots="noindex,nofollow"
    />
@endpush

@section('content')
    @php
        /** @var array<string, array<int, string>> $districts */
        /** @var array<string, string> $paymentMethods */
        /** @var int $subtotal */
        /** @var array<string, mixed> $checkoutSettings */
        /** @var array<string, mixed> $prefill */
        /** @var array<int, array<string, mixed>> $activeCoupons */
        /** @var bool $showPayment */
        /** @var string|null $promoHint */
        $prefill = $prefill ?? [];
        $activeCoupons = $activeCoupons ?? [];
        $showPayment = $showPayment ?? false;
        $promoHint = $promoHint ?? ($activeCoupons[0]['code'] ?? null);
        $districtShipping = [];
        foreach ($districts as $group => $items) {
            foreach ($items as $district) {
                $districtShipping[$district] = \App\Support\BangladeshDistricts::shippingFee($district);
            }
        }
        $canPlace = ! $showPayment || count($paymentMethods) > 0;
    @endphp

    <div
        class="mx-auto grid max-w-7xl gap-12 px-5 py-12 lg:grid-cols-5 lg:gap-16 lg:px-10 lg:py-16"
        x-data="{
            district: @js($prefill['district'] ?? ''),
            payment: @js(old('payment_method', array_key_first($paymentMethods) ?: 'cod')),
            promo: @js(old('promo_code', '')),
            shippingMap: @js($districtShipping),
            freeDeliveryOver: @js(\App\Support\BangladeshDistricts::freeDeliveryThreshold()),
            coupons: @js($activeCoupons),
            checkedPromos: {},
            promoTimer: null,
            get subtotal() {
                return $store.cart.subtotal;
            },
            get shipping() {
                if (this.freeDeliveryOver > 0 && this.subtotal >= this.freeDeliveryOver) {
                    return 0;
                }

                return this.shippingMap[this.district] ?? 0;
            },
            get promoMatch() {
                const code = this.promo.trim().toUpperCase();
                if (!code) {
                    return null;
                }
                return this.coupons.find((c) => c.code === code) || this.checkedPromos[code] || null;
            },
            get discount() {
                const match = this.promoMatch;
                if (!match || this.subtotal < (match.min_subtotal || 0)) {
                    return 0;
                }
                return match.type === 'fixed'
                    ? Math.min(match.value, this.subtotal)
                    : Math.round(this.subtotal * (match.value / 100));
            },
            get promoInvalid() {
                const code = this.promo.trim().toUpperCase();
                return code.length > 0 && this.checkedPromos[code] === false;
            },
            checkPromo() {
                clearTimeout(this.promoTimer);
                const code = this.promo.trim().toUpperCase();
                if (!code || code in this.checkedPromos || this.coupons.some((c) => c.code === code)) {
                    return;
                }
                this.promoTimer = setTimeout(async () => {
                    try {
                        const response = await fetch(@js(route('checkout.promo')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': @js(csrf_token()),
                            },
                            body: JSON.stringify({ code }),
                        });
                        if (!response.ok) {
                            return;
                        }
                        const data = await response.json();
                        this.checkedPromos = { ...this.checkedPromos, [code]: data.valid ? data.coupon : false };
                    } catch (e) {}
                }, 400);
            },
            get total() {
                return Math.max(0, this.subtotal + this.shipping - this.discount);
            },
            format(n) {
                return 'BDT ' + new Intl.NumberFormat('en-BD').format(n);
            },
            init() {
                this.$watch('promo', () => this.checkPromo());
                this.checkPromo();
                this.$watch(() => this.$store.cart.count, (count) => {
                    if (count === 0) {
                        window.location.href = @js(route('home'));
                    }
                });
            }
        }"
    >
        <div class="lg:col-span-3">
            <h1 class="font-display text-4xl tracking-display md:text-5xl">{{ __('Checkout') }}</h1>
            <p class="mt-3 text-sm text-muted">{{ __('Secure delivery across Bangladesh. We will call to confirm your order.') }}</p>

            @if ($errors->any())
                <div class="mt-8 border border-danger/30 bg-danger/5 px-5 py-4 text-sm text-danger">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" class="mt-12 space-y-10">
                @csrf

                <section>
                    <h2 class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Shipping Details') }}</h2>
                    <div class="mt-6 grid gap-6 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="label-quiet" for="customer_name">{{ __('Full Name') }}</label>
                            <input id="customer_name" name="customer_name" type="text" value="{{ $prefill['customer_name'] ?? '' }}" required class="field-underline">
                            @error('customer_name') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label-quiet" for="phone">{{ __('Phone Number') }}</label>
                            <input id="phone" name="phone" type="tel" inputmode="numeric" placeholder="01XXXXXXXXX" value="{{ $prefill['phone'] ?? '' }}" required class="field-underline">
                            @error('phone') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label-quiet" for="email">{{ __('Email') }} <span class="normal-case tracking-normal">({{ __('optional') }})</span></label>
                            <input id="email" name="email" type="email" value="{{ $prefill['email'] ?? '' }}" class="field-underline">
                            @error('email') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="label-quiet" for="district">{{ __('District') }}</label>
                            <x-district-combobox
                                id="district"
                                name="district"
                                :districts="$districts"
                                :value="$prefill['district'] ?? ''"
                                x-model="district"
                            />
                            @error('district') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                            <p class="mt-2 text-xs text-muted" x-show="district" x-cloak>
                                {{ __('Delivery charge') }}: <span x-text="format(shipping)"></span>
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="label-quiet" for="address">{{ __('Full Delivery Address') }}</label>
                            <textarea id="address" name="address" rows="3" required class="field-underline resize-none">{{ $prefill['address'] ?? '' }}</textarea>
                            @error('address') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="label-quiet" for="delivery_note">{{ __('Delivery Note') }} <span class="normal-case tracking-normal">({{ __('optional') }})</span></label>
                            <input id="delivery_note" name="delivery_note" type="text" value="{{ old('delivery_note') }}" class="field-underline" placeholder="{{ __('Landmark, preferred time, etc.') }}">
                        </div>
                    </div>
                </section>

                @if ($showPayment)
                    <section>
                        <h2 class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Payment') }}</h2>
                        <div class="mt-6 grid gap-3">
                            @php
                                $cs = $checkoutSettings ?? [];
                                $paymentHints = [
                                    'cod' => $cs['instruction_cod'] ?? __('Pay when your parcel arrives. Most trusted for first orders.'),
                                    'bkash' => ($cs['instruction_bkash'] ?? __('Pay via bKash before dispatch. Instructions sent by SMS.')).' '.__('We will call to confirm payment before packing.'),
                                    'nagad' => ($cs['instruction_nagad'] ?? __('Pay via Nagad before dispatch. Instructions sent by SMS.')).' '.__('We will call to confirm payment before packing.'),
                                    'card' => ($cs['instruction_card'] ?? __('Visa / Mastercard. Confirmation required before packing.')).' '.__('We will call to confirm payment before packing.'),
                                ];
                                $defaultPayment = old('payment_method', array_key_first($paymentMethods) ?: 'cod');
                            @endphp
                            @forelse ($paymentMethods as $value => $label)
                                <label class="flex cursor-pointer gap-4 border border-[rgba(28,27,26,0.08)] bg-surface px-5 py-4 transition-colors" :class="payment === '{{ $value }}' && 'border-accent'">
                                    <input type="radio" name="payment_method" value="{{ $value }}" class="mt-1 accent-accent" x-model="payment" @checked($defaultPayment === $value)>
                                    <span>
                                        <span class="block text-sm font-medium">{{ $label }}</span>
                                        <span class="mt-1 block text-xs text-muted">{{ $paymentHints[$value] ?? '' }}</span>
                                    </span>
                                </label>
                            @empty
                                <p class="text-sm text-danger">{{ __('No payment methods are currently enabled. Please contact concierge.') }}</p>
                            @endforelse
                            @error('payment_method') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                    </section>
                @endif

                <input type="hidden" name="promo_code" :value="promo">

                <button type="submit" class="btn-primary lg:hidden" @disabled(! $canPlace) :disabled="$store.cart.count === 0">{{ __('Place Order') }}</button>
            </form>
        </div>

        <aside class="lg:col-span-2">
            <div class="bg-surface p-6 md:sticky md:top-12 md:p-8">
                <h2 class="font-display text-2xl tracking-display">{{ __('Order Summary') }}</h2>

                <template x-if="$store.cart.items.length === 0">
                    <p class="mt-8 text-sm text-muted">{{ __('Your bag is empty.') }}</p>
                </template>

                <ul class="mt-8 space-y-6">
                    <template x-for="item in $store.cart.items" :key="item.key">
                        <li class="flex gap-4">
                            <div class="aspect-[2/3] w-16 shrink-0 overflow-hidden bg-canvas">
                                <img :src="item.image" :alt="item.name" width="160" height="240" class="h-full w-full object-cover" loading="lazy">
                            </div>
                            <div class="flex-1">
                                <p class="font-display text-lg" x-text="item.name"></p>
                                <p class="mt-1 text-xs text-muted">
                                    <span x-text="item.stitching === 'stitched' ? @js(__('Stitched')) : @js(__('Unstitched'))"></span>
                                    <span x-show="item.size"> — {{ __('Size') }} <span x-text="item.size"></span></span>
                                </p>
                                <div class="mt-2 flex items-center gap-3 text-sm">
                                    <button type="button" class="text-muted hover:text-accent" aria-label="{{ __('Decrease quantity') }}" @click="$store.cart.update(item.product_id, item.quantity - 1, item.key)" :disabled="$store.cart.pending">−</button>
                                    <span x-text="item.quantity"></span>
                                    <button type="button" class="text-muted hover:text-accent" aria-label="{{ __('Increase quantity') }}" @click="$store.cart.update(item.product_id, item.quantity + 1, item.key)" :disabled="$store.cart.pending">+</button>
                                </div>
                                <p class="mt-2 text-sm font-medium" x-text="format(item.price * item.quantity)"></p>
                            </div>
                        </li>
                    </template>
                </ul>

                <div class="mt-8 hairline-t pt-6">
                    <label class="label-quiet" for="promo_code">{{ __('Promo Code') }}</label>
                    <input id="promo_code" type="text" class="field-box" placeholder="{{ $promoHint ?? __('Promo code') }}" x-model="promo">
                    <p class="mt-2 text-xs text-danger" x-show="promoInvalid" x-cloak>{{ __('This promo code is invalid or not applicable.') }}</p>
                    @error('promo_code') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    @if ($promoHint)
                        <p class="mt-2 text-xs text-muted">{{ __('Try') }} <span class="text-ink">{{ $promoHint }}</span> {{ __('for a discount.') }}</p>
                    @endif
                </div>

                <dl class="mt-8 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">{{ __('Subtotal') }}</dt>
                        <dd x-text="format(subtotal)"></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">{{ __('Shipping') }}</dt>
                        <dd x-text="district ? format(shipping) : @js(__('Select district'))"></dd>
                    </div>
                    <div class="flex justify-between" x-show="discount > 0" x-cloak>
                        <dt class="text-muted">{{ __('Discount') }}</dt>
                        <dd class="text-accent" x-text="'-' + format(discount)"></dd>
                    </div>
                    <div class="flex justify-between hairline-t pt-3 text-base font-medium">
                        <dt>{{ __('Total') }}</dt>
                        <dd x-text="format(total)"></dd>
                    </div>
                </dl>

                <button type="submit" form="checkout-form" class="btn-primary mt-8 hidden lg:inline-flex" @disabled(! $canPlace) :disabled="$store.cart.count === 0">
                    {{ __('Place Order') }}
                </button>
            </div>
        </aside>
    </div>
@endsection
