@extends('layouts.auth')

@push('meta')
    <x-seo.meta title="Welcome Back" description="Sign in to your Latafa account." :canonical="route('login')" robots="noindex,nofollow" />
@endpush

@section('content')
    <div class="mx-auto w-full max-w-md">
        <h1 class="font-display text-4xl tracking-display">Welcome Back</h1>
        <p class="mt-3 text-sm text-muted">Sign in with your email or Bangladesh mobile number.</p>

        @if (session('status'))
            <p class="mt-8 border border-[rgba(28,27,26,0.12)] px-4 py-3 text-sm">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-12 space-y-6">
            @csrf
            <div>
                <label class="label-quiet" for="login">Phone / Email</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus class="field-underline">
                @error('login') <p class="mt-2 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label-quiet" for="password">Password</label>
                <input id="password" name="password" type="password" required class="field-underline">
            </div>
            <div class="flex items-center justify-between gap-4">
                <label class="flex items-center gap-3 text-sm text-muted">
                    <input type="checkbox" name="remember" class="accent-accent">
                    Remember me
                </label>
                <a href="{{ route('password.request') }}" class="text-sm text-muted underline underline-offset-4 hover:text-accent">Forgot password?</a>
            </div>
            <button type="submit" class="btn-primary">Sign In</button>
        </form>

        @php
            $auth = $authSettings ?? \App\Models\Setting::group('auth');
        @endphp
        @if (($auth['google_login'] ?? false) || ($auth['facebook_login'] ?? false))
            <div class="mt-10 hairline-t pt-8">
                <p class="text-xs uppercase tracking-eyebrow text-muted">Or continue with</p>
                <div class="mt-4 flex flex-col gap-3">
                    @if ($auth['google_login'] ?? false)
                        <a href="{{ route('social.redirect', 'google') }}" class="inline-flex items-center justify-center border border-[rgba(28,27,26,0.12)] px-4 py-3 text-xs uppercase tracking-eyebrow transition-colors hover:border-accent">Google</a>
                    @endif
                    @if ($auth['facebook_login'] ?? false)
                        <a href="{{ route('social.redirect', 'facebook') }}" class="inline-flex items-center justify-center border border-[rgba(28,27,26,0.12)] px-4 py-3 text-xs uppercase tracking-eyebrow transition-colors hover:border-accent">Facebook</a>
                    @endif
                </div>
            </div>
        @endif

        <p class="mt-8 text-sm text-muted">
            New to Latafa?
            <a href="{{ route('register') }}" class="text-ink underline underline-offset-4 hover:text-accent">Create Account</a>
        </p>
    </div>
@endsection
