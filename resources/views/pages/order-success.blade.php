@extends('layouts.app')

@php
    /** @var \App\Models\Order $order */
@endphp

@push('meta')
    <x-seo.meta
        title="Order Confirmed"
        description="Thank you for your Latafa order. Track delivery and concierge updates."
        :canonical="route('orders.success', $order)"
        robots="noindex,nofollow"
    />
@endpush

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-24 md:px-10">
        <div class="text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center border border-accent text-accent" style="border-radius: 999px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M5 12.5l4.5 4.5L19 7.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <h1 class="mt-8 font-display text-4xl tracking-display md:text-5xl">Thank You for Your Order</h1>
            <p class="mt-4 text-sm text-muted">Your order is confirmed. Our team will call shortly to verify details and any advance payment.</p>
            <p class="mt-6 font-display text-2xl text-ink">#{{ $order->number }}</p>
        </div>

        <div class="mt-12 bg-surface px-6 py-8 md:px-8">
            <p class="text-xs uppercase tracking-eyebrow text-muted">What happens next</p>
            <p class="mt-4 text-sm leading-relaxed text-ink">
                We will call to confirm your order and collect any advance if needed. Estimated delivery after confirmation:
                <strong class="font-medium">{{ $order->is_dhaka_metro ? '2–3 days within Dhaka Metro' : '3–5 days nationwide' }}</strong>.
                Custom-stitched pieces may require additional atelier time.
            </p>
        </div>

        <div class="mt-10 hairline-t pt-8">
            <h2 class="font-display text-2xl tracking-display">Order Summary</h2>
            <ul class="mt-6 space-y-5">
                @foreach ($order->items as $item)
                    <li class="flex items-start justify-between gap-4 text-sm">
                        <div>
                            <p class="font-medium">{{ $item->product_name }}</p>
                            <p class="mt-1 text-xs text-muted">
                                {{ $item->stitching === 'stitched' ? 'Stitched' : 'Unstitched' }}
                                @if ($item->size) · Size {{ $item->size }} @endif
                                · Qty {{ $item->quantity }}
                            </p>
                        </div>
                        <p class="shrink-0">BDT {{ number_format($item->lineTotal()) }}</p>
                    </li>
                @endforeach
            </ul>

            <dl class="mt-8 space-y-2 text-sm hairline-t pt-6">
                <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>BDT {{ number_format($order->subtotal_bdt) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Shipping</dt><dd>BDT {{ number_format($order->shipping_bdt) }}</dd></div>
                @if ($order->discount_bdt > 0)
                    <div class="flex justify-between"><dt class="text-muted">Discount</dt><dd class="text-accent">− BDT {{ number_format($order->discount_bdt) }}</dd></div>
                @endif
                <div class="flex justify-between pt-2 text-base font-medium"><dt>Total</dt><dd>{{ $order->formattedTotal() }}</dd></div>
            </dl>
        </div>

        <div class="mt-10 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('orders.track', ['number' => $order->number, 'phone' => $order->phone]) }}" class="btn-primary sm:flex-1">{{ __('Track Your Order') }}</a>
            <a href="{{ route('home') }}" class="inline-flex items-center justify-center px-6 py-4 text-xs uppercase tracking-eyebrow text-muted transition-colors hover:text-accent sm:flex-1">
                Continue Shopping
            </a>
        </div>
    </section>
@endsection

@push('scripts')
@if (session('meta_purchase'))
<script>
    (function () {
        var p = @json(session('meta_purchase'));
        if (typeof window.latafaTrack === 'function') {
            window.latafaTrack('Purchase', {
                value: p.value,
                currency: p.currency,
                contents: p.contents,
                content_type: 'product'
            }, p.event_id);
        }
    })();
</script>
@endif
@endpush
