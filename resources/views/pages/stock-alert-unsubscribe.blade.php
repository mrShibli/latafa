@extends('layouts.auth')

@push('meta')
    <x-seo.meta :title="__('Restock emails')" description="Manage restock email alerts." :canonical="url()->current()" robots="noindex,nofollow" />
@endpush

@section('content')
    <div class="mx-auto w-full max-w-md">
        <h1 class="font-display text-4xl tracking-display">{{ __('Restock emails') }}</h1>

        @if ($alert->unsubscribed_at)
            <p class="mt-8 border border-[rgba(28,27,26,0.12)] px-4 py-3 text-sm">
                {{ __('You will not receive restock emails for :product.', ['product' => $alert->product?->name]) }}
            </p>
        @else
            <p class="mt-3 text-sm text-muted">
                {{ __('Stop restock emails for :product?', ['product' => $alert->product?->name]) }}
            </p>
            <form method="POST" action="{{ route('stock-alerts.unsubscribe.confirm', $alert->token) }}" class="mt-10">
                @csrf
                <button type="submit" class="btn-primary">{{ __('Unsubscribe') }}</button>
            </form>
        @endif

        <a href="{{ url('/') }}" class="mt-10 inline-block text-xs uppercase tracking-eyebrow text-muted hover:text-accent">{{ __('Back to shop') }}</a>
    </div>
@endsection
