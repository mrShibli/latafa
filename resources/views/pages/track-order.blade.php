@extends('layouts.app')

@push('meta')
    <x-seo.meta
        :title="locale_is_bn() ? 'অর্ডার ট্র্যাক' : 'Track Order'"
        :description="locale_is_bn() ? 'অর্ডার আইডি ও ফোন নম্বর দিয়ে লাতাফা অর্ডার ট্র্যাক করুন।' : 'Track your Latafa order with order ID and phone number.'"
        :canonical="localized_route('orders.track')"
        robots="noindex,nofollow"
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
                    <p class="mt-2 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="label-quiet" for="phone">Phone Number</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $phone ?? request('phone')) }}" placeholder="01XXXXXXXXX" required class="field-box">
                @error('phone')
                    <p class="mt-2 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-primary">Track</button>
        </form>

        @if ($error)
            <p class="mt-8 border border-danger/30 bg-danger/5 px-5 py-4 text-sm text-danger">{{ $error }}</p>
        @endif

        @if ($order)
            <div class="mt-14">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs uppercase tracking-eyebrow text-muted">Order</p>
                        <p class="mt-2 font-display text-3xl">#{{ $order->number }}</p>
                    </div>
                    <p class="text-sm text-muted">{{ $order->statusLabel() }}</p>
                </div>

                @if (in_array($order->status, ['cancelled', 'returned'], true))
                    <p class="mt-8 border border-danger/30 bg-danger/5 px-5 py-4 text-sm text-danger">
                        This order is {{ strtolower($order->statusLabel()) }}.
                        @if ($order->status === 'returned')
                            A return/refund is being processed.
                        @endif
                    </p>
                @else
                    @php
                        $status = $order->status;
                        $steps = [
                            [
                                'label' => 'Order placed',
                                'at' => $order->created_at,
                                'done' => true,
                            ],
                            [
                                'label' => 'Pending confirmation',
                                'at' => $status === 'pending_confirmation' ? $order->created_at : ($status !== 'pending_confirmation' ? $order->created_at : null),
                                'done' => true,
                            ],
                            [
                                'label' => 'Processing',
                                'at' => in_array($status, ['processing', 'quality_checked', 'shipped', 'delivered'], true) ? ($order->updated_at) : null,
                                'done' => in_array($status, ['processing', 'quality_checked', 'shipped', 'delivered'], true),
                            ],
                            [
                                'label' => 'Quality checked & packed',
                                'at' => $order->quality_checked_at,
                                'done' => (bool) $order->quality_checked_at || in_array($status, ['shipped', 'delivered'], true),
                            ],
                            [
                                'label' => 'Handed to courier',
                                'at' => $order->handed_to_courier_at,
                                'done' => (bool) $order->handed_to_courier_at || $status === 'delivered',
                            ],
                            [
                                'label' => 'Delivered',
                                'at' => $order->delivered_at,
                                'done' => (bool) $order->delivered_at || $status === 'delivered',
                            ],
                        ];

                        if ($status !== 'pending_confirmation') {
                            // Collapse "pending confirmation" once moved on — still show as done.
                            $steps[1]['done'] = true;
                        }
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
                @endif

                @if ($order->courier_tracking_url)
                    <a href="{{ $order->courier_tracking_url }}" class="mt-8 inline-flex text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4" target="_blank" rel="noopener">
                        Open Courier Tracking
                    </a>
                @endif

                <div class="mt-10 hairline-t pt-6 text-sm">
                    <p class="text-muted">Ship to</p>
                    <p class="mt-2">{{ $order->customer_name }} · {{ $order->phone }}</p>
                    <p class="mt-1 text-muted">{{ $order->address }}, {{ $order->district }}</p>
                    <p class="mt-4 text-muted">Payment: {{ $order->paymentStatusLabel() }} · Advance BDT {{ number_format($order->advance_bdt) }} · Due BDT {{ number_format($order->dueBalance()) }}</p>
                </div>
            </div>
        @endif
    </section>
@endsection
