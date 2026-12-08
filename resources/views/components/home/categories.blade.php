@props(['categories' => collect(), 'content' => []])

@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories */
    $cols = in_array($content['columns'] ?? 'four', ['3', 'three'], true) ? 'md:grid-cols-3' : 'md:grid-cols-4';
@endphp

<section class="mx-auto max-w-7xl px-5 py-14 md:px-10 md:py-20" data-home-section="home_categories">
    <x-home.section-header
        :content="$content"
        :fallback-eyebrow="__('Curated Categories')"
        :fallback-title="__('Shop by Edit')"
    />

    @if ($categories->isEmpty())
        <p class="py-12 text-center text-sm text-muted">{{ __('New edits are on the way. Explore search meanwhile.') }}</p>
        <div class="text-center">
            <a href="{{ localized_route('search') }}" class="text-xs uppercase tracking-eyebrow text-accent underline underline-offset-4">{{ __('Search') }}</a>
        </div>
    @else
        <div class="grid grid-cols-2 gap-5 md:gap-8 {{ $cols }}">
            @foreach ($categories as $category)
                <a href="{{ localized_route('collections.show', $category) }}" class="group block text-center">
                    <div class="aspect-[2/3] overflow-hidden bg-surface">
                        <img
                            src="{{ media_url($category->image) ?? '/images/lookbook/'.$category->slug.'.webp' }}"
                            alt="{{ $category->t('name') }}"
                            width="600"
                            height="900"
                            loading="lazy"
                            decoding="async"
                            class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                            onerror="this.src='/images/lookbook/hero.webp'"
                        >
                    </div>
                    <p class="mt-4 text-xs uppercase tracking-eyebrow text-ink transition-colors group-hover:text-accent">{{ $category->t('name') }}</p>
                </a>
            @endforeach
        </div>
    @endif
</section>
