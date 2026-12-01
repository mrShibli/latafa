@extends('layouts.auth')

@push('meta')
    <x-seo.meta title="Create Account" description="Create your Latafa account for orders and saved measurements." :canonical="route('register')" robots="noindex,nofollow" />
@endpush

@section('content')
    <div class="mx-auto w-full max-w-md">
        <h1 class="font-display text-4xl tracking-display">Create Account</h1>
        <p class="mt-3 text-sm text-muted">Save addresses, measurements, and track every order.</p>

        <form method="POST" action="{{ route('register.store') }}" class="mt-12 space-y-6">
            @csrf
            <div>
                <label class="label-quiet" for="name">Full Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="field-underline">
            </div>
            <div>
                <label class="label-quiet" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="field-underline">
                @error('email') <p class="mt-2 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label-quiet" for="phone">Phone Number</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required class="field-underline">
                @error('phone') <p class="mt-2 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label-quiet" for="password">Password</label>
                <input id="password" name="password" type="password" required class="field-underline">
                @error('password') <p class="mt-2 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label-quiet" for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required class="field-underline">
            </div>
            @error('name') <p class="text-sm text-accent">{{ $message }}</p> @enderror
            <button type="submit" class="btn-primary">Create Account</button>
        </form>

        <p class="mt-8 text-sm text-muted">
            Already have an account?
            <a href="{{ route('login') }}" class="text-ink underline underline-offset-4 hover:text-accent">Welcome Back</a>
        </p>
    </div>
@endsection
