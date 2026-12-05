<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'bn' ? 'bn' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @stack('meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <script>
        window.__LATAFA_CART__ = @json($cartItems ?? []);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.seo-head')
    <x-meta-pixel />
    @stack('jsonld')
</head>
<body class="min-h-screen bg-canvas text-ink"
      x-data
      x-init="typeof latafaTrack === 'function' && latafaTrack('InitiateCheckout')">
    <header class="hairline-b">
        <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-5 md:px-10">
            <a href="{{ route('home') }}" class="text-xs uppercase tracking-eyebrow text-muted transition-colors hover:text-accent">
                Continue Shopping
            </a>
            <x-brand-mark
                class="font-display text-3xl tracking-display text-ink"
                img-class="h-9 w-auto max-w-[11rem] object-contain"
            />
            <span class="w-28 text-right text-xs uppercase tracking-eyebrow text-muted">Secure Checkout</span>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    {!! $seoSettings['body_scripts'] ?? '' !!}
    @stack('scripts')
</body>
</html>
