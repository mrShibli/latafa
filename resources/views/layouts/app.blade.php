<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'bn' ? 'bn' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @stack('meta')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@300;400;500&display=swap"
        rel="stylesheet"
    >

    <script>
        window.__LATAFA_CART__ = @json($cartItems ?? []);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('partials.seo-head')
    <x-meta-pixel />
    @stack('jsonld')
</head>
<body class="min-h-screen bg-canvas text-ink">

    @unless (! empty($hideChrome))
        <x-announcement-bar />
        <x-navbar :categories="$navCategories ?? collect()" />
    @endunless

    <main>
        @if (session('status'))
            <div class="mx-auto max-w-7xl px-5 pt-6 md:px-10" role="status">
                <p class="border border-[rgba(28,27,26,0.08)] bg-surface px-5 py-3 text-sm text-ink">
                    {{ session('status') }}
                </p>
            </div>
        @endif
        @yield('content')
    </main>

    @unless (! empty($hideChrome))
        <x-footer :categories="$navCategories ?? collect()" />
        <x-cart-drawer />
    @endunless

    {!! $seoSettings['body_scripts'] ?? '' !!}
    @stack('scripts')
</body>
</html>
