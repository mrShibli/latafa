@props(['categories' => collect()])

@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories */
    $locale = app()->getLocale();
@endphp

<header
    x-data="{
        scrolled: false,
        mobileOpen: false,
        searchOpen: false,
        onScroll() {
            this.scrolled = window.scrollY > 24;
        }
    }"
    x-init="onScroll()"
    @scroll.window="onScroll()"
    class="sticky top-0 z-40"
>
    <nav
        class="relative flex h-20 items-center justify-between px-5 transition-all duration-500 md:px-10"
        :class="scrolled
            ? 'bg-canvas/90 backdrop-blur-md hairline-b'
            : 'bg-transparent'"
        aria-label="Primary"
    >
        <div class="flex min-w-0 flex-1 items-center pr-8 lg:pr-12">
            <button
                type="button"
                class="whitespace-nowrap text-xs uppercase tracking-eyebrow text-ink md:hidden"
                @click="mobileOpen = !mobileOpen"
                :aria-expanded="mobileOpen.toString()"
                aria-controls="mobile-nav"
            >
                {{ __('Menu') }}
            </button>

            <div class="hidden items-center gap-4 whitespace-nowrap lg:gap-6 md:flex">
                @foreach ($categories->take(4) as $category)
                    <a
                        href="{{ route('collections.show', $category) }}"
                        class="shrink-0 whitespace-nowrap text-xs uppercase tracking-eyebrow text-ink/80 transition-colors duration-300 hover:text-accent"
                    >
                        {{ $category->t('name') }}
                    </a>
                @endforeach
            </div>
        </div>

        <a href="{{ route('home') }}" class="absolute left-1/2 -translate-x-1/2 font-display text-3xl tracking-display text-ink md:text-4xl">
            LATAFA
        </a>

        <div class="flex min-w-0 flex-1 items-center justify-end gap-3 whitespace-nowrap md:gap-5">
            <div class="hidden items-center gap-2 text-[10px] uppercase tracking-eyebrow sm:flex" aria-label="Language">
                <a href="{{ switch_locale_url('bn') }}" class="{{ $locale === 'bn' ? 'text-accent' : 'text-muted hover:text-accent' }}">বাং</a>
                <span class="text-muted/40">/</span>
                <a href="{{ switch_locale_url('en') }}" class="{{ $locale === 'en' ? 'text-accent' : 'text-muted hover:text-accent' }}">EN</a>
            </div>
            <a href="{{ route('search') }}" class="shrink-0 whitespace-nowrap text-xs uppercase tracking-eyebrow text-ink transition-colors duration-300 hover:text-accent">
                {{ __('Search') }}
            </a>
            @auth
                <a href="{{ route('account.index') }}" class="hidden shrink-0 whitespace-nowrap text-xs uppercase tracking-eyebrow text-ink transition-colors duration-300 hover:text-accent sm:inline">
                    {{ __('Account') }}
                </a>
            @else
                <a href="{{ route('login') }}" class="hidden shrink-0 whitespace-nowrap text-xs uppercase tracking-eyebrow text-ink transition-colors duration-300 hover:text-accent sm:inline">
                    {{ __('Sign In') }}
                </a>
            @endauth
            <button
                type="button"
                class="shrink-0 whitespace-nowrap text-xs uppercase tracking-eyebrow text-ink transition-colors duration-300 hover:text-accent"
                @click="$store.cart.openOrCheckout()"
                aria-label="{{ __('Open cart') }}"
            >
                {{ __('Bag') }}
                <span x-text="`(${$store.cart.count})`"></span>
            </button>
        </div>
    </nav>

    <div
        id="mobile-nav"
        x-show="mobileOpen"
        x-transition.opacity.duration.300ms
        x-cloak
        class="border-t border-[rgba(28,27,26,0.08)] bg-canvas px-5 py-6 md:hidden"
    >
        <ul class="space-y-4">
            @foreach ($categories as $category)
                <li>
                    <a href="{{ route('collections.show', $category) }}" class="font-display text-2xl text-ink" @click="mobileOpen = false">
                        {{ $category->t('name') }}
                    </a>
                </li>
            @endforeach
            <li><a href="{{ route('search') }}" class="text-sm uppercase tracking-eyebrow text-muted">{{ __('Search') }}</a></li>
            <li><a href="{{ route('size-guide') }}" class="text-sm uppercase tracking-eyebrow text-muted">{{ __('Size Guide') }}</a></li>
            <li><a href="{{ route('orders.track') }}" class="text-sm uppercase tracking-eyebrow text-muted">{{ __('Track Order') }}</a></li>
            <li><a href="{{ route('wholesale') }}" class="text-sm uppercase tracking-eyebrow text-muted">{{ __('Wholesale') }}</a></li>
            <li class="flex gap-4 pt-2">
                <a href="{{ switch_locale_url('bn') }}" class="text-sm uppercase tracking-eyebrow {{ $locale === 'bn' ? 'text-accent' : 'text-muted' }}">বাংলা</a>
                <a href="{{ switch_locale_url('en') }}" class="text-sm uppercase tracking-eyebrow {{ $locale === 'en' ? 'text-accent' : 'text-muted' }}">English</a>
            </li>
            <li>
                @auth
                    <a href="{{ route('account.index') }}" class="text-sm uppercase tracking-eyebrow text-muted">{{ __('Account') }}</a>
                @else
                    <a href="{{ route('login') }}" class="text-sm uppercase tracking-eyebrow text-muted">{{ __('Sign In') }}</a>
                @endauth
            </li>
        </ul>
    </div>
</header>
