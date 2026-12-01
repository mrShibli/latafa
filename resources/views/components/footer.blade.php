@props(['categories' => collect()])

@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories */
    /** @var array<string, mixed> $siteSettings */
    $general = $siteSettings ?? \App\Models\Setting::group('general');
    $menus = collect($general['menus'] ?? [])->where('location', 'footer');
@endphp

<footer class="hairline-t mt-28 bg-canvas">
    <div class="mx-auto grid max-w-7xl gap-12 px-5 py-20 md:grid-cols-4 md:px-10">
        <div>
            <p class="font-display text-3xl tracking-display">{{ $general['brand_name'] ?? 'Latafa' }}</p>
            <p class="mt-4 max-w-xs text-sm leading-relaxed text-muted">
                {{ __('Design, fabric, and fair price in balance. Built around your taste, fit, and expectation.') }}
            </p>
        </div>

        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Collections') }}</p>
            <ul class="mt-5 space-y-3">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('collections.show', $category) }}" class="text-sm text-ink transition-colors hover:text-accent">
                            {{ $category->t('name') }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Client Care') }}</p>
            <ul class="mt-5 space-y-3 text-sm text-ink">
                @forelse ($menus as $item)
                    <li><a href="{{ $item['url'] }}" class="hover:text-accent">{{ $item['label'] }}</a></li>
                @empty
                    <li><a href="{{ route('size-guide') }}" class="hover:text-accent">{{ __('Size Guide') }}</a></li>
                    <li><a href="{{ route('orders.track') }}" class="hover:text-accent">{{ __('Track Order') }}</a></li>
                    <li><a href="{{ route('faq') }}" class="hover:text-accent">{{ __('FAQ') }}</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-accent">{{ __('Contact') }}</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-accent">{{ __('About') }}</a></li>
                @endforelse
                <li><a href="{{ route('wholesale') }}" class="hover:text-accent">{{ __('Wholesale') }}</a></li>
            </ul>
        </div>

        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Policies') }}</p>
            <ul class="mt-5 space-y-3 text-sm text-ink">
                <li><a href="{{ route('policies.show', 'delivery-returns') }}" class="hover:text-accent">{{ __('Delivery & Returns') }}</a></li>
                <li><a href="{{ route('policies.show', 'privacy') }}" class="hover:text-accent">{{ __('Privacy') }}</a></li>
                <li><a href="{{ route('policies.show', 'terms') }}" class="hover:text-accent">{{ __('Terms') }}</a></li>
                <li class="pt-2 text-muted">{{ $general['email'] ?? 'hello@latafa.com' }}</li>
                <li class="text-muted">
                    <a href="mailto:wholesale@latafa.com" class="hover:text-accent">wholesale@latafa.com</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="hairline-t px-5 py-6 text-center text-xs tracking-eyebrow uppercase text-muted md:px-10">
        {{ $general['copyright'] ?? ('© '.date('Y').' Latafa. All rights reserved.') }}
    </div>
</footer>
