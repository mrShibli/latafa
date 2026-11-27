@extends('layouts.checkout')

@push('meta')
    <x-seo.meta
        title="Checkout"
        description="Complete your Latapa order with Cash on Delivery across Bangladesh."
        :canonical="route('checkout.show')"
    />
@endpush

@section('content')
    @php
        /** @var array<string, array<int, string>> $districts */
        /** @var array<string, string> $paymentMethods */
        /** @var int $subtotal */
        /** @var array<string, mixed> $checkoutSettings */
        $districtShipping = [];
        foreach ($districts as $group => $items) {
            foreach ($items as $district) {
                $districtShipping[$district] = \App\Support\BangladeshDistricts::shippingFee($district);
            }
        }
    @endphp

    <div
        class="mx-auto grid max-w-7xl gap-12 px-5 py-12 lg:grid-cols-5 lg:gap-16 lg:px-10 lg:py-16"
        x-data="{
            district: @js(old('district', '')),
            payment: @js(old('payment_method', array_key_first($paymentMethods) ?: 'cod')),
            promo: @js(old('promo_code', '')),
            subtotal: {{ $subtotal }},
            shippingMap: @js($districtShipping),
            get shipping() {
                return this.shippingMap[this.district] ?? 0;
            },
            get discount() {
                return this.promo.trim().toUpperCase() === 'LATAPA10'
                    ? Math.round(this.subtotal * 0.1)
                    : 0;
            },
            get total() {
                return Math.max(0, this.subtotal + this.shipping - this.discount);
            },
            format(n) {
                return 'BDT ' + new Intl.NumberFormat('en-BD').format(n);
            }
        }"
    >
        <div class="lg:col-span-3">
            <h1 class="font-display text-4xl tracking-display md:text-5xl">Checkout</h1>
            <p class="mt-3 text-sm text-muted">Secure delivery across Bangladesh. COD available.</p>

            @if ($errors->any())
                <div class="mt-8 border border-[rgba(28,27,26,0.08)] bg-surface px-5 py-4 text-sm text-ink">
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
                    <h2 class="text-xs uppercase tracking-eyebrow text-muted">Shipping Details</h2>
                    <div class="mt-6 grid gap-6 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="label-quiet" for="customer_name">Full Name</label>
                            <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" required class="field-underline">
                        </div>
                        <div>
                            <label class="label-quiet" for="phone">Phone Number</label>
                            <input id="phone" name="phone" type="tel" inputmode="numeric" placeholder="01XXXXXXXXX" value="{{ old('phone') }}" required class="field-underline">
                        </div>
                        <div>
                            <label class="label-quiet" for="email">Email <span class="normal-case tracking-normal">(optional)</span></label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" class="field-underline">
                        </div>
                        <div class="md:col-span-2">
                            <label class="label-quiet" for="district">District</label>
                            <select id="district" name="district" required class="field-underline" x-model="district">
                                <option value="">Select district</option>
                                @foreach ($districts as $group => $items)
                                    <optgroup label="{{ $group }}">
                                        @foreach ($items as $district)
                                            <option value="{{ $district }}" @selected(old('district') === $district)>{{ $district }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <p class="mt-2 text-xs text-muted" x-show="district" x-cloak>
                                Delivery charge: <span x-text="format(shipping)"></span>
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="label-quiet" for="address">Full Delivery Address</label>
                            <textarea id="address" name="address" rows="3" required class="field-underline resize-none">{{ old('address') }}</textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="label-quiet" for="delivery_note">Delivery Note <span class="normal-case tracking-normal">(optional)</span></label>
                            <input id="delivery_note" name="delivery_note" type="text" value="{{ old('delivery_note') }}" class="field-underline" placeholder="Landmark, preferred time, etc.">
                        </div>
                    </div>
                </section>

                <section>
                    <h2 class="text-xs uppercase tracking-eyebrow text-muted">Payment</h2>
                    <div class="mt-6 grid gap-3">
                        @php
                            $cs = $checkoutSettings ?? [];
                            $paymentHints = [
                                'cod' => $cs['instruction_cod'] ?? 'Pay when your parcel arrives. Most trusted for first orders.',
                                'bkash' => $cs['instruction_bkash'] ?? 'Pay via bKash before dispatch. Instructions sent by SMS.',
                                'nagad' => $cs['instruction_nagad'] ?? 'Pay via Nagad before dispatch. Instructions sent by SMS.',
                                'card' => $cs['instruction_card'] ?? 'Visa / Mastercard. Confirmation required before packing.',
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
                            <p class="text-sm text-accent">No payment methods are currently enabled. Please contact concierge.</p>
                        @endforelse
                    </div>
                </section>

                <input type="hidden" name="promo_code" :value="promo">

                <button type="submit" class="btn-primary lg:hidden">Place Order</button>
            </form>
        </div>

        <aside class="lg:col-span-2">
            <div class="bg-surface p-6 md:sticky md:top-12 md:p-8">
                <h2 class="font-display text-2xl tracking-display">Order Summary</h2>

                <ul class="mt-8 space-y-6">
                    @foreach ($cart as $item)
                        <li class="flex gap-4">
                            <div class="aspect-[2/3] w-16 shrink-0 overflow-hidden bg-canvas">
                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" width="160" height="240" class="h-full w-full object-cover" loading="lazy">
                            </div>
                            <div class="flex-1">
                                <p class="font-display text-lg">{{ $item['name'] }}</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ ($item['stitching'] ?? 'unstitched') === 'stitched' ? 'Stitched' : 'Unstitched' }}
                                    @if (! empty($item['size'])) — Size {{ $item['size'] }} @endif
                                    · Qty {{ $item['quantity'] }}
                                </p>
                                <p class="mt-2 text-sm font-medium">BDT {{ number_format($item['price'] * $item['quantity']) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-8 hairline-t pt-6">
                    <label class="label-quiet" for="promo_code">Promo Code</label>
                    <input id="promo_code" type="text" class="field-box" placeholder="LATAPA10" x-model="promo">
                    <p class="mt-2 text-xs text-muted">Try <span class="text-ink">LATAPA10</span> for 10% off.</p>
                </div>

                <dl class="mt-8 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Subtotal</dt>
                        <dd x-text="format(subtotal)"></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Shipping</dt>
                        <dd x-text="district ? format(shipping) : 'Select district'"></dd>
                    </div>
                    <div class="flex justify-between" x-show="discount > 0" x-cloak>
                        <dt class="text-muted">Discount</dt>
                        <dd class="text-accent" x-text="'-' + format(discount)"></dd>
                    </div>
                    <div class="flex justify-between hairline-t pt-3 text-base font-medium">
                        <dt>Total</dt>
                        <dd x-text="format(total)"></dd>
                    </div>
                </dl>

                <button type="submit" form="checkout-form" class="btn-primary mt-8 hidden lg:inline-flex">
                    Place Order
                </button>
            </div>
        </aside>
    </div>
@endsection
