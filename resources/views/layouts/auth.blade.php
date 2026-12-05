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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.seo-head')
    <x-meta-pixel />
    @stack('jsonld')
</head>
<body class="min-h-screen bg-canvas text-ink">
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="relative hidden overflow-hidden lg:block">
            <img
                src="/images/lookbook/festive-edit.webp"
                alt="Latafa editorial lookbook"
                class="absolute inset-0 h-full w-full object-cover"
                width="1200"
                height="1800"
            >
            <div class="absolute inset-0 bg-ink/25"></div>
            <x-brand-mark
                as="p"
                class="absolute bottom-12 left-12 font-display text-4xl tracking-display text-canvas"
                img-class="h-12 w-auto max-w-[14rem] object-contain object-left brightness-0 invert"
            />
        </div>

        <div class="flex flex-col justify-center px-6 py-16 md:px-16">
            <x-brand-mark
                class="mb-12 font-display text-3xl tracking-display text-ink lg:hidden"
                img-class="h-9 w-auto max-w-[11rem] object-contain object-left"
            />
            @yield('content')
        </div>
    </div>
    {!! $seoSettings['body_scripts'] ?? '' !!}
    @stack('scripts')
</body>
</html>
