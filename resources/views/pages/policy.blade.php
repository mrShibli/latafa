@extends('layouts.app')

@php
    /** @var \App\Models\Page|null $page */
    /** @var string $title */
    /** @var string $slug */
    $sections = $page?->section('body')['sections'] ?? null;
    $policyUrl = localized_route('policies.show', $slug);
    $canonicalUrl = $page?->resolvedCanonical($policyUrl) ?? $policyUrl;
    $policyTitle = $page?->t('meta_title', $title) ?: $title;
    $policyDescription = $page?->t(
        'meta_description',
        brand_name().' '.$title.' — clear policies for Bangladesh shoppers.'
    ) ?: brand_name().' '.$title.' — clear policies for Bangladesh shoppers.';
    $policyRobots = $page?->robotsMeta() ?? 'index,follow';
@endphp

@push('meta')
    <x-seo.meta
        :title="$policyTitle"
        :description="$policyDescription"
        :canonical="$canonicalUrl"
        :hreflang-from="$policyUrl"
        :image="$page?->og_image ? media_url($page->og_image) : null"
        :robots="$policyRobots"
    />
@endpush

@section('content')
    <section class="mx-auto grid max-w-7xl gap-12 px-5 py-20 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-20 lg:px-10 lg:py-28">
        <aside class="lg:sticky lg:top-28 lg:self-start">
            <p class="text-xs uppercase tracking-eyebrow text-muted">Policies</p>
            <nav class="mt-6 space-y-3 text-sm" aria-label="Policy sections">
                @foreach ($toc as $label => $anchor)
                    <a href="#{{ $anchor }}" class="block text-ink transition-colors hover:text-accent">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="mt-10 space-y-2 text-xs uppercase tracking-eyebrow text-muted">
                <a href="{{ route('policies.show', 'delivery-returns') }}" class="block hover:text-accent {{ $slug === 'delivery-returns' ? 'text-ink' : '' }}">Delivery & Returns</a>
                <a href="{{ route('policies.show', 'privacy') }}" class="block hover:text-accent {{ $slug === 'privacy' ? 'text-ink' : '' }}">Privacy</a>
                <a href="{{ route('policies.show', 'terms') }}" class="block hover:text-accent {{ $slug === 'terms' ? 'text-ink' : '' }}">Terms</a>
            </div>
        </aside>

        <article class="max-w-prose">
            <h1 class="font-display text-4xl tracking-display md:text-5xl">{{ $title }}</h1>
            <p class="mt-4 text-sm text-muted">
                Last updated {{ ($page?->updated_at ?? now())->timezone(config('app.timezone'))->format('d M Y') }}
            </p>

            <div class="mt-12 space-y-12 text-sm leading-relaxed text-ink">
                @if (is_array($sections) && count($sections))
                    @foreach ($sections as $section)
                        <section id="{{ $section['id'] ?? \Illuminate\Support\Str::slug($section['heading'] ?? 'section') }}">
                            <h2 class="font-display text-2xl tracking-display">{{ localized_content($section, 'heading') }}</h2>
                            <p class="mt-4 text-muted">{!! nl2br(e(localized_content($section, 'body'))) !!}</p>
                        </section>
                    @endforeach
                @else
                    {{-- Fallback copy if CMS sections not seeded yet --}}
                    @include('partials.policy-fallback', ['slug' => $slug])
                @endif
            </div>
        </article>
    </section>
@endsection
