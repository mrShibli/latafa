<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @stack('meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-meta-pixel />
</head>
<body class="min-h-screen bg-canvas text-ink">
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="relative hidden overflow-hidden lg:block">
            <img
                src="/images/lookbook/festive-edit.webp"
                alt="Latapa editorial lookbook"
                class="absolute inset-0 h-full w-full object-cover"
                width="1200"
                height="1800"
            >
            <div class="absolute inset-0 bg-ink/25"></div>
            <p class="absolute bottom-12 left-12 font-display text-4xl tracking-display text-canvas">LATAPA</p>
        </div>

        <div class="flex flex-col justify-center px-6 py-16 md:px-16">
            <a href="{{ route('home') }}" class="mb-12 font-display text-3xl tracking-display lg:hidden">LATAPA</a>
            @yield('content')
        </div>
    </div>
</body>
</html>
