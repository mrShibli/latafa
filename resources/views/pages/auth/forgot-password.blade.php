@extends('layouts.auth')

@push('meta')
    <x-seo.meta title="Reset Password" description="Reset your Latafa account password." :canonical="route('password.request')" robots="noindex,nofollow" />
@endpush

@section('content')
    <div class="mx-auto w-full max-w-md">
        <h1 class="font-display text-4xl tracking-display">Forgot Password</h1>
        <p class="mt-3 text-sm text-muted">Enter the email on your account and we will send you a reset link.</p>

        @if (session('status'))
            <p class="mt-8 border border-[rgba(28,27,26,0.12)] px-4 py-3 text-sm">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-12 space-y-6">
            @csrf
            <div>
                <label class="label-quiet" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="field-underline">
                @error('email') <p class="mt-2 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn-primary">Send Reset Link</button>
        </form>

        <p class="mt-8 text-sm text-muted">
            Remembered it?
            <a href="{{ route('login') }}" class="text-ink underline underline-offset-4 hover:text-accent">Sign In</a>
        </p>
    </div>
@endsection
