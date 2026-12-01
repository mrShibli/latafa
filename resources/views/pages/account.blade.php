@extends('layouts.app')

@php
    /** @var \App\Models\User $user */
    /** @var string $tab */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Order> $orders */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Wishlist> $wishlists */
    /** @var \App\Models\Address|null $address */
    /** @var \App\Models\Measurement|null $measurement */
    $accountHeading = match ($tab) {
        'wishlist' => 'Wishlist',
        'addresses' => 'Saved Addresses',
        'measurements' => 'Custom Measurements',
        default => 'My Orders',
    };
@endphp

@push('meta')
    <x-seo.meta
        title="My Account"
        description="Manage Latafa orders, addresses, and custom measurements."
        :canonical="route('account.index')"
        robots="noindex,nofollow"
    />
@endpush

@section('content')
    <section class="mx-auto grid max-w-7xl gap-12 px-5 py-16 lg:grid-cols-4 lg:gap-16 lg:px-10 lg:py-24">
        <aside class="lg:col-span-1">
            <p class="font-display text-3xl tracking-display">Hello, {{ explode(' ', $user->name)[0] }}</p>
            <nav class="mt-10 space-y-4 text-sm" aria-label="Account">
                <a href="{{ route('account.index', ['tab' => 'orders']) }}" class="block {{ $tab === 'orders' ? 'text-accent' : 'text-ink hover:text-accent' }}">My Orders</a>
                <a href="{{ route('account.index', ['tab' => 'wishlist']) }}" class="block {{ $tab === 'wishlist' ? 'text-accent' : 'text-ink hover:text-accent' }}">Wishlist</a>
                <a href="{{ route('account.index', ['tab' => 'addresses']) }}" class="block {{ $tab === 'addresses' ? 'text-accent' : 'text-ink hover:text-accent' }}">Saved Addresses</a>
                <a href="{{ route('account.index', ['tab' => 'measurements']) }}" class="block {{ $tab === 'measurements' ? 'text-accent' : 'text-ink hover:text-accent' }}">Custom Measurements</a>
                <form method="POST" action="{{ route('logout') }}" class="pt-4">
                    @csrf
                    <button type="submit" class="text-muted transition-colors hover:text-accent">Logout</button>
                </form>
            </nav>
        </aside>

        <div class="lg:col-span-3">
            @if (session('status'))
                <p class="mb-8 text-sm text-accent">{{ session('status') }}</p>
            @endif

            <h1 class="font-display text-4xl tracking-display">{{ $accountHeading }}</h1>

            @if ($tab === 'orders')
                @if ($orders->isEmpty())
                    <p class="mt-8 text-sm text-muted">No orders yet. Explore the latest edit when you’re ready.</p>
                    <a href="{{ route('home') }}" class="mt-6 inline-flex text-xs uppercase tracking-eyebrow underline underline-offset-4 hover:text-accent">Shop Now</a>
                @else
                    <div class="mt-10 space-y-0" x-data="{ open: null }">
                        @foreach ($orders as $order)
                            <div class="hairline-b py-6" x-data="{ id: {{ $order->id }} }">
                                <button type="button" class="flex w-full flex-wrap items-center justify-between gap-4 text-left" @click="open = open === id ? null : id">
                                    <div>
                                        <p class="font-medium">#{{ $order->number }}</p>
                                        <p class="mt-1 text-xs text-muted">{{ $order->created_at->format('d M Y') }}</p>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <span class="text-sm">{{ $order->formattedTotal() }}</span>
                                        @php
                                            $statusTone = match ($order->status) {
                                                'delivered' => 'bg-[#E8E2D6] text-ink',
                                                'shipped' => 'bg-[#EDE6DA] text-[#5C5346]',
                                                default => 'bg-surface text-muted',
                                            };
                                        @endphp
                                        <span class="px-3 py-1 text-xs uppercase tracking-eyebrow {{ $statusTone }}">{{ $order->status }}</span>
                                    </div>
                                </button>
                                <div x-show="open === id" x-cloak class="mt-6 space-y-4 text-sm">
                                    @foreach ($order->items as $item)
                                        <div class="flex justify-between gap-4">
                                            <p>{{ $item->product_name }} · Qty {{ $item->quantity }}</p>
                                            <p class="text-muted">BDT {{ number_format($item->lineTotal()) }}</p>
                                        </div>
                                    @endforeach
                                    <a href="{{ route('orders.track', ['number' => $order->number, 'phone' => $order->phone]) }}" class="inline-flex text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4">{{ __('Track Order') }}</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @elseif ($tab === 'wishlist')
                @if (($wishlists ?? collect())->isEmpty())
                    <p class="mt-8 text-sm text-muted">{{ __('No saved pieces yet. Save items from a product page to collect them here.') }}</p>
                @else
                    <div class="mt-12">
                        @include('partials.product-grid', ['products' => $wishlists->pluck('product')->filter()])
                    </div>
                @endif
            @elseif ($tab === 'addresses')
                <div class="mt-10 space-y-6">
                    @forelse ($addresses as $address)
                        <div class="border border-[rgba(28,27,26,0.08)] bg-surface px-5 py-5">
                            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ $address->label }}</p>
                            <p class="mt-3 font-medium">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                            <p class="mt-2 text-sm text-muted">{{ $address->address }}, {{ $address->district }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-muted">No saved addresses yet.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('account.addresses.store') }}" class="mt-12 max-w-xl space-y-5">
                    @csrf
                    <h2 class="font-display text-2xl">Add Address</h2>
                    <div>
                        <label class="label-quiet" for="label">Label</label>
                        <input id="label" name="label" class="field-box" value="{{ old('label', 'Home') }}" required>
                        @error('label') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="recipient_name">Recipient Name</label>
                        <input id="recipient_name" name="recipient_name" class="field-box" value="{{ old('recipient_name', $user->name) }}" required>
                        @error('recipient_name') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="phone">Phone</label>
                        <input id="phone" name="phone" class="field-box" value="{{ old('phone', $user->phone) }}" required>
                        @error('phone') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="district">District</label>
                        <x-district-combobox
                            id="district"
                            name="district"
                            :districts="$districts"
                            :value="old('district', '')"
                            :underline="false"
                        />
                        @error('district') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="address">Address</label>
                        <textarea id="address" name="address" rows="3" class="field-box resize-none" required>{{ old('address') }}</textarea>
                        @error('address') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn-primary">Save Address</button>
                </form>
            @else
                <p class="mt-4 max-w-xl text-sm text-muted">Save once and apply to future stitched orders. Values default to inches.</p>

                <form method="POST" action="{{ route('account.measurements.store') }}" class="mt-10 grid max-w-2xl gap-5 md:grid-cols-2">
                    @csrf
                    <div class="md:col-span-2">
                        <label class="label-quiet" for="profile_name">Profile Name</label>
                        <input id="profile_name" name="profile_name" class="field-box" value="{{ old('profile_name', $measurement->profile_name ?? 'My Measurements') }}" required>
                    </div>
                    @foreach ([
                        'chest' => 'Chest',
                        'waist' => 'Waist',
                        'hip' => 'Hip',
                        'kameez_length' => 'Kameez Length',
                        'sleeve_length' => 'Sleeve Length',
                        'shoulder' => 'Shoulder',
                        'armhole' => 'Armhole',
                        'trouser_length' => 'Trouser Length',
                    ] as $field => $label)
                        <div>
                            <label class="label-quiet" for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="number" step="0.1" class="field-box" value="{{ old($field, $measurement->$field ?? '') }}">
                        </div>
                    @endforeach
                    <div class="md:col-span-2">
                        <label class="label-quiet" for="unit">Unit</label>
                        <select id="unit" name="unit" class="field-box">
                            <option value="inch" @selected(($measurement->unit ?? 'inch') === 'inch')>Inches</option>
                            <option value="cm" @selected(($measurement->unit ?? '') === 'cm')>Centimetres</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="btn-primary">Save Measurements</button>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection
