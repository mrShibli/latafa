@props(['categories' => collect()])

@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories */
    $locale = app()->getLocale();
    $otherLocale = $locale === 'bn' ? 'en' : 'bn';
    $otherLocaleLabel = $otherLocale === 'bn' ? 'বাং' : 'EN';
@endphp

<header
    x-data="{
        scrolled: false,
        mobileOpen: false,
        onScroll() {
            this.scrolled = window.scrollY > 24;
        },
        closeMenu() {
            this.mobileOpen = false;
            document.body.classList.remove('overflow-hidden');
        },
        toggleMenu() {
            this.mobileOpen = !this.mobileOpen;
            document.body.classList.toggle('overflow-hidden', this.mobileOpen);
        }
    }"
    x-init="onScroll()"
    @scroll.window="onScroll()"
    @keydown.escape.window="closeMenu()"
    class="sticky top-0 z-40"
>
    <nav
        class="relative z-30 grid h-16 grid-cols-[1fr_auto_1fr] items-center gap-2 bg-brand px-4 text-white transition-all duration-500 md:h-20 md:px-10"
        :class="scrolled ? 'shadow-sm' : ''"
        aria-label="Primary"
    >
        {{-- Left: burger (mobile) / categories (desktop) --}}
        <div class="flex min-w-0 items-center justify-start">
            <button
                type="button"
                class="inline-flex h-10 w-10 items-center justify-center text-white md:hidden"
                @click="toggleMenu()"
                :aria-expanded="mobileOpen.toString()"
                aria-controls="mobile-nav-drawer"
                aria-label="{{ __('Menu') }}"
            >
                <svg x-show="!mobileOpen" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/>
                </svg>
                <svg x-show="mobileOpen" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/>
                </svg>
            </button>

            <div class="hidden items-center gap-5 lg:gap-7 md:flex">
                @foreach ($categories->take(4) as $category)
                    <a
                        href="{{ localized_route('collections.show', $category) }}"
                        class="shrink-0 whitespace-nowrap text-xs uppercase tracking-eyebrow text-white/85 transition-colors duration-300 hover:text-white"
                    >
                        {{ $category->t('name') }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Center brand — constrained width so it never crowds icons --}}
        <x-brand-mark
            class="justify-self-center px-2 font-display text-[1.65rem] leading-none tracking-display text-white md:text-4xl"
            img-class="mx-auto h-9 w-auto max-w-[10.5rem] object-contain object-center md:h-11 md:max-w-[14rem]"
        />

        {{-- Right icons: Search → Bag → Account → Language --}}
        <div class="relative z-40 flex items-center justify-end gap-0.5 md:gap-1">
            <a
                href="{{ localized_route('search') }}"
                class="inline-flex h-10 w-10 items-center justify-center text-white transition-colors hover:text-white/80"
                aria-label="{{ __('Search') }}"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                    <circle cx="11" cy="11" r="6.5"/>
                    <path d="M16.5 16.5L20 20" stroke-linecap="round"/>
                </svg>
            </a>

            <button
                type="button"
                id="latafa-bag-button"
                data-open-cart
                class="relative inline-flex h-10 w-10 items-center justify-center text-white transition-colors hover:text-white/80"
                aria-label="{{ __('Open cart') }}"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                    <path d="M6.5 8.5h11l-.7 9.2a1.5 1.5 0 0 1-1.5 1.4H8.7a1.5 1.5 0 0 1-1.5-1.4L6.5 8.5Z" stroke-linejoin="round"/>
                    <path d="M9 8.5V7a3 3 0 0 1 6 0v1.5" stroke-linecap="round"/>
                </svg>
                <span
                    class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-white px-1 text-[9px] font-medium text-brand"
                    x-show="$store.cart.count > 0"
                    x-cloak
                    x-text="$store.cart.count"
                ></span>
            </button>

            @auth
                <a
                    href="{{ route('account.index') }}"
                    class="inline-flex h-10 w-10 items-center justify-center text-white transition-colors hover:text-white/80"
                    aria-label="{{ __('Account') }}"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.25"/>
                        <path d="M5.5 19.5c1.8-3.2 4-4.75 6.5-4.75s4.7 1.55 6.5 4.75" stroke-linecap="round"/>
                    </svg>
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="inline-flex h-10 w-10 items-center justify-center text-white transition-colors hover:text-white/80"
                    aria-label="{{ __('Sign In') }}"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.25"/>
                        <path d="M5.5 19.5c1.8-3.2 4-4.75 6.5-4.75s4.7 1.55 6.5 4.75" stroke-linecap="round"/>
                    </svg>
                </a>
            @endauth

            <a
                href="{{ switch_locale_url($otherLocale) }}"
                class="inline-flex h-10 items-center px-1.5 text-[10px] uppercase tracking-eyebrow text-white transition-colors hover:text-white/80"
                aria-label="{{ __('Switch language') }}"
                title="{{ $otherLocale === 'bn' ? 'বাংলা' : 'English' }}"
            >
                {{ $otherLocaleLabel }}
            </a>
        </div>
    </nav>

    {{-- Mobile premium drawer --}}
    <div
        id="mobile-nav-drawer"
        class="fixed inset-0 z-50 md:hidden"
        x-show="mobileOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="{{ __('Menu') }}"
    >
        <div
            class="absolute inset-0 bg-ink/25"
            x-show="mobileOpen"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeMenu()"
        ></div>

        <aside
            class="absolute inset-y-0 left-0 flex w-[min(100%,22rem)] flex-col bg-canvas shadow-xl"
            x-show="mobileOpen"
            x-transition:enter="transition ease-out duration-400"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-250"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            data-lenis-prevent
        >
            <div class="flex h-16 items-center justify-between px-5 hairline-b">
                <x-brand-mark
                    as="p"
                    class="font-display text-2xl tracking-display text-ink"
                    img-class="h-8 w-auto max-w-[10rem] object-contain object-left"
                />
                <button
                    type="button"
                    class="inline-flex h-10 w-10 items-center justify-center text-ink"
                    @click="closeMenu()"
                    aria-label="{{ __('Close') }}"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-8">
                <p class="text-[10px] uppercase tracking-eyebrow text-muted">{{ __('Collections') }}</p>
                <ul class="mt-5 space-y-1">
                    @forelse ($categories as $category)
                        <li>
                            <a
                                href="{{ localized_route('collections.show', $category) }}"
                                class="block py-3 font-display text-[1.65rem] leading-tight tracking-display text-ink transition-colors hover:text-accent"
                                @click="closeMenu()"
                            >
                                {{ $category->t('name') }}
                            </a>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-muted">{{ __('No collections yet.') }}</li>
                    @endforelse
                </ul>

                <div class="mt-10 hairline-t pt-8">
                    <p class="text-[10px] uppercase tracking-eyebrow text-muted">{{ __('Explore') }}</p>
                    <ul class="mt-4 space-y-3">
                        @foreach (\App\Support\SiteNavigation::header() as $link)
                            <li>
                                <a href="{{ $link['url'] }}" class="text-xs uppercase tracking-eyebrow text-ink/80 hover:text-accent" @click="closeMenu()">{{ localized_content($link, 'label') }}</a>
                            </li>
                        @endforeach
                        <li>
                            @auth
                                <a href="{{ route('account.index') }}" class="text-xs uppercase tracking-eyebrow text-ink/80 hover:text-accent" @click="closeMenu()">{{ __('Account') }}</a>
                            @else
                                <a href="{{ route('login') }}" class="text-xs uppercase tracking-eyebrow text-ink/80 hover:text-accent" @click="closeMenu()">{{ __('Sign In') }}</a>
                            @endauth
                        </li>
                    </ul>
                </div>
            </div>

            <div class="px-5 py-5 hairline-t">
                <a
                    href="{{ switch_locale_url($otherLocale) }}"
                    class="inline-flex border border-ink/15 px-3 py-2 text-xs uppercase tracking-eyebrow text-ink"
                    @click="closeMenu()"
                >
                    {{ $otherLocale === 'bn' ? 'বাংলা' : 'English' }}
                </a>
            </div>
        </aside>
    </div>
</header>
