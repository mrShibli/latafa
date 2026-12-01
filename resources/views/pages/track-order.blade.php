@extends('layouts.app')

@push('meta')
    <x-seo.meta
        title="Track Order"
        description="Track your Latafa order with order ID and phone number."
        :canonical="route('orders.track')"
    />
@endpush

@section('content')
    @php
        /** @var \App\Models\Order|null $order */
        $order = $order ?? null;
    @endphp
    <section class="mx-auto max-w-xl px-5 py-24 md:px-10">
        <div class="text-center">
            <p class="text-xs uppercase tracking-eyebrow text-muted">Concierge Desk</p>
            <h1 class="mt-4 font-display text-4xl tracking-display md:text-5xl">Track Your Order</h1>
            <p class="mt-4 text-sm text-muted">Enter your order ID and the phone number used at checkout.</p>
        </div>

        <form method="POST" action="{{ route('orders.track.submit') }}" class="mt-12 space-y-6">
            @csrf
            <div>
                <label class="label-quiet" for="number">Order ID</label>
                <input id="number" name="number" type="text" value="{{ old('number', $number ?? request('number')) }}" placeholder="LTF-1048" required class="field-box">
                @error('number')
                    <p class="mt-2 text-sm text-accent">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="label-quiet" for="phone">Phone Number</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $phone ?? request('phone')) }}" placeholder="01XXXXXXXXX" required class="field-box">
                @error('phone')
                    <p class="mt-2 text-sm text-accent">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-primary">Track</button>
        </form>

        @if ($error)
            <p class="mt-8 bg-surface px-5 py-4 text-sm text-muted">{{ $error }}</p>
        @endif

        @if ($order)
            <div class="mt-14">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs uppercase tracking-eyebrow text-muted">Order</p>
                        <p class="mt-2 font-display text-3xl">#{{ $order->number }}</p>
                    </div>
                    <p class="text-sm capitalize text-muted">{{ str_replace('_', ' ', $order->status) }}</p>
                </div>

                @php
                    $steps = [
                        ['label' => 'Order Placed', 'at' => $order->created_at, 'done' => true],
                        ['label' => 'Quality Checked & Packed', 'at' => $order->quality_checked_at, 'done' => (bool) $order->quality_checked_at || in_array($order->status, ['shipped', 'delivered'], true)],
                        ['label' => 'Handed to Courier', 'at' => $order->handed_to_courier_at, 'done' => (bool) $order->handed_to_courier_at || $order->status === 'delivered'],
                        ['label' => 'Delivered', 'at' => $order->delivered_at, 'done' => (bool) $order->delivered_at || $order->status === 'delivered'],
                    ];
                @endphp

                <ol class="relative mt-10 space-y-8 border-l border-[rgba(28,27,26,0.08)] pl-8">
                    @foreach ($steps as $step)
                        <li class="relative">
                            <span class="absolute -left-[2.4rem] top-1 h-3 w-3 rounded-full {{ $step['done'] ? 'bg-accent' : 'bg-surface hairline' }}"></span>
                            <p class="text-sm font-medium {{ $step['done'] ? 'text-ink' : 'text-muted' }}">{{ $step['label'] }}</p>
                            <p class="mt-1 text-xs text-muted">
                                {{ $step['at'] ? $step['at']->timezone(config('app.timezone'))->format('d M Y · h:i A') : 'Pending' }}
                            </p>
                        </li>
                    @endforeach
                </ol>

                @if ($order->courier_tracking_url)
                    <a href="{{ $order->courier_tracking_url }}" class="mt-8 inline-flex text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4" target="_blank" rel="noopener">
                        Open Courier Tracking
                    </a>
                @endif

                <div class="mt-10 hairline-t pt-6 text-sm">
                    <p class="text-muted">Ship to</p>
                    <p class="mt-2">{{ $order->customer_name }} · {{ $order->phone }}</p>
                    <p class="mt-1 text-muted">{{ $order->address }}, {{ $order->district }}</p>
                </div>
            </div>
        @endif
    </section>
@endsection
