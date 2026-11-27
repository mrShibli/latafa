<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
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

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {!! $seoSettings['head_scripts'] ?? '' !!}
    <x-meta-pixel />
    @stack('jsonld')
</head>
<body class="min-h-screen bg-canvas text-ink">
    <script>
        window.__LATAPA_CART__ = @json($cartItems ?? []);
    </script>

    @unless (! empty($hideChrome))
        <x-announcement-bar />
        <x-navbar :categories="$navCategories ?? collect()" />
    @endunless

    <main>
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
