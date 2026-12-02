@extends('layouts.auth')

@push('meta')
    <x-seo.meta title="Choose a New Password" description="Choose a new password for your Latafa account." :canonical="route('password.request')" robots="noindex,nofollow" />
@endpush

@section('content')
    <div class="mx-auto w-full max-w-md">
        <h1 class="font-display text-4xl tracking-display">New Password</h1>
        <p class="mt-3 text-sm text-muted">Choose a new password for your account.</p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-12 space-y-6">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="label-quiet" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="field-underline">
                @error('email') <p class="mt-2 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label-quiet" for="password">New Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="field-underline">
                @error('password') <p class="mt-2 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label-quiet" for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field-underline">
            </div>
            <button type="submit" class="btn-primary">Reset Password</button>
        </form>
    </div>
@endsection
