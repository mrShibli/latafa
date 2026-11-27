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
            <p class="font-display text-3xl tracking-display">{{ $general['brand_name'] ?? 'LATAPA' }}</p>
            <p class="mt-4 max-w-xs text-sm leading-relaxed text-muted">
                Luxury Pakistani ethnic wear and pret—quiet, editorial, and atelier-minded.
            </p>
        </div>

        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">Collections</p>
            <ul class="mt-5 space-y-3">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('collections.show', $category) }}" class="text-sm text-ink transition-colors hover:text-accent">
                            {{ $category->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">Client Care</p>
            <ul class="mt-5 space-y-3 text-sm text-ink">
                @forelse ($menus as $item)
                    <li><a href="{{ $item['url'] }}" class="hover:text-accent">{{ $item['label'] }}</a></li>
                @empty
                    <li><a href="{{ route('size-guide') }}" class="hover:text-accent">Size Guide</a></li>
                    <li><a href="{{ route('orders.track') }}" class="hover:text-accent">Track Order</a></li>
                    <li><a href="{{ route('faq') }}" class="hover:text-accent">FAQ</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-accent">Concierge</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-accent">About Latapa</a></li>
                @endforelse
            </ul>
        </div>

        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">Policies</p>
            <ul class="mt-5 space-y-3 text-sm text-ink">
                <li><a href="{{ route('policies.show', 'delivery-returns') }}" class="hover:text-accent">Delivery & Returns</a></li>
                <li><a href="{{ route('policies.show', 'privacy') }}" class="hover:text-accent">Privacy</a></li>
                <li><a href="{{ route('policies.show', 'terms') }}" class="hover:text-accent">Terms</a></li>
                <li class="pt-2 text-muted">{{ $general['email'] ?? 'hello@latapa.com' }}</li>
            </ul>
        </div>
    </div>

    <div class="hairline-t px-5 py-6 text-center text-xs tracking-eyebrow uppercase text-muted md:px-10">
        {{ $general['copyright'] ?? ('© '.date('Y').' Latapa. All rights reserved.') }}
    </div>
</footer>
