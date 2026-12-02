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
        'profile' => 'Account settings',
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
                <a href="{{ route('account.index', ['tab' => 'profile']) }}" class="block {{ $tab === 'profile' ? 'text-accent' : 'text-ink hover:text-accent' }}">Account settings</a>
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
                                        <span class="px-3 py-1 text-xs uppercase tracking-eyebrow {{ $statusTone }}">{{ $order->statusLabel() }}</span>
                                    </div>
                                </button>
                                <div x-show="open === id" x-cloak class="mt-6 space-y-4 text-sm">
                                    @foreach ($order->items as $item)
                                        <div class="flex justify-between gap-4">
                                            <p>{{ $item->product_name }} · Qty {{ $item->quantity }}</p>
                                            <p class="text-muted">BDT {{ number_format($item->lineTotal()) }}</p>
                                        </div>
                                    @endforeach
                                    <dl class="space-y-2 hairline-t pt-4 text-xs text-muted">
                                        <div class="flex justify-between gap-4"><dt>Payment</dt><dd class="text-ink">{{ $order->paymentStatusLabel() }} ({{ strtoupper($order->payment_method) }})</dd></div>
                                        <div class="flex justify-between gap-4"><dt>Advance</dt><dd class="text-ink">BDT {{ number_format($order->advance_bdt) }}</dd></div>
                                        <div class="flex justify-between gap-4"><dt>Due</dt><dd class="text-ink">BDT {{ number_format($order->dueBalance()) }}</dd></div>
                                        @if ($order->courier_tracking_number)
                                            <div class="flex justify-between gap-4"><dt>Tracking</dt><dd class="text-ink">{{ $order->courier_tracking_number }}</dd></div>
                                        @endif
                                    </dl>
                                    <div class="flex flex-wrap gap-4 pt-2">
                                        <a href="{{ route('orders.track', ['number' => $order->number, 'phone' => $order->phone]) }}" class="inline-flex text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4">{{ __('Track Order') }}</a>
                                        @if ($order->courier_tracking_url)
                                            <a href="{{ $order->courier_tracking_url }}" target="_blank" rel="noopener" class="inline-flex text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4">Courier tracking</a>
                                        @endif
                                    </div>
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
                @php /** @var \App\Models\Address|null $editingAddress */ @endphp
                <div class="mt-10 space-y-6">
                    @forelse ($addresses as $address)
                        <div class="border border-[rgba(28,27,26,0.08)] bg-surface px-5 py-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs uppercase tracking-eyebrow text-muted">
                                        {{ $address->label }}
                                        @if ($address->is_default)
                                            · Default
                                        @endif
                                    </p>
                                    <p class="mt-3 font-medium">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                                    <p class="mt-2 text-sm text-muted">{{ $address->address }}, {{ $address->district }}</p>
                                </div>
                                <div class="flex flex-wrap gap-3 text-xs uppercase tracking-eyebrow">
                                    <a href="{{ route('account.index', ['tab' => 'addresses', 'edit_address' => $address->id]) }}" class="text-ink underline underline-offset-4 hover:text-accent">Edit</a>
                                    @unless ($address->is_default)
                                        <form method="POST" action="{{ route('account.addresses.default', $address) }}">
                                            @csrf
                                            <button type="submit" class="text-ink underline underline-offset-4 hover:text-accent">Set default</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-danger underline underline-offset-4">Delete</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-muted">No saved addresses yet.</p>
                    @endforelse
                </div>

                @php
                    $formAddress = $editingAddress;
                    $isEditing = (bool) $formAddress;
                @endphp
                <form
                    method="POST"
                    action="{{ $isEditing ? route('account.addresses.update', $formAddress) : route('account.addresses.store') }}"
                    class="mt-12 max-w-xl space-y-5"
                >
                    @csrf
                    @if ($isEditing)
                        @method('PUT')
                    @endif
                    <h2 class="font-display text-2xl">{{ $isEditing ? 'Edit Address' : 'Add Address' }}</h2>
                    <div>
                        <label class="label-quiet" for="label">Label</label>
                        <input id="label" name="label" class="field-box" value="{{ old('label', $formAddress->label ?? 'Home') }}" required>
                        @error('label') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="recipient_name">Recipient Name</label>
                        <input id="recipient_name" name="recipient_name" class="field-box" value="{{ old('recipient_name', $formAddress->recipient_name ?? $user->name) }}" required>
                        @error('recipient_name') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="phone">Phone</label>
                        <input id="phone" name="phone" class="field-box" value="{{ old('phone', $formAddress->phone ?? $user->phone) }}" required>
                        @error('phone') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="district">District</label>
                        <x-district-combobox
                            id="district"
                            name="district"
                            :districts="$districts"
                            :value="old('district', $formAddress->district ?? '')"
                            :underline="false"
                        />
                        @error('district') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="address">Address</label>
                        <textarea id="address" name="address" rows="3" class="field-box resize-none" required>{{ old('address', $formAddress->address ?? '') }}</textarea>
                        @error('address') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="btn-primary">{{ $isEditing ? 'Update Address' : 'Save Address' }}</button>
                        @if ($isEditing)
                            <a href="{{ route('account.index', ['tab' => 'addresses']) }}" class="inline-flex items-center px-4 text-xs uppercase tracking-eyebrow text-muted hover:text-accent">Cancel</a>
                        @endif
                    </div>
                </form>
            @elseif ($tab === 'profile')
                <p class="mt-4 max-w-xl text-sm text-muted">{{ __('Update your name, email, phone, and password.') }}</p>

                <form method="POST" action="{{ route('account.profile.update') }}" class="mt-10 max-w-xl space-y-5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="label-quiet" for="name">{{ __('Full Name') }}</label>
                        <input id="name" name="name" class="field-box" value="{{ old('name', $user->name) }}" required>
                        @error('name') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="email">{{ __('Email') }}</label>
                        <input id="email" name="email" type="email" class="field-box" value="{{ old('email', $user->email) }}" required>
                        @error('email') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="phone">{{ __('Phone Number') }}</label>
                        <input id="phone" name="phone" type="tel" class="field-box" value="{{ old('phone', $user->phone) }}" placeholder="01XXXXXXXXX">
                        @error('phone') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn-primary">{{ __('Save profile') }}</button>
                </form>

                <form method="POST" action="{{ route('account.password.update') }}" class="mt-16 max-w-xl space-y-5 hairline-t pt-10">
                    @csrf
                    @method('PUT')
                    <h2 class="font-display text-2xl">{{ __('Change password') }}</h2>
                    <div>
                        <label class="label-quiet" for="current_password">{{ __('Current password') }}</label>
                        <input id="current_password" name="current_password" type="password" class="field-box" required>
                        @error('current_password') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="password">{{ __('New password') }}</label>
                        <input id="password" name="password" type="password" class="field-box" required>
                        @error('password') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label-quiet" for="password_confirmation">{{ __('Confirm new password') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="field-box" required>
                    </div>
                    <button type="submit" class="btn-primary">{{ __('Update password') }}</button>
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
