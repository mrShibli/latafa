@extends('layouts.app')

@php
    /** @var \App\Models\Page|null $page */
    $manifesto = $page?->section('manifesto') ?? [];
    $blockEdit = $page?->section('block_edit') ?? [];
    $blockCraft = $page?->section('block_craft') ?? [];
    $cta = $page?->section('cta') ?? [];
@endphp

@push('meta')
    <x-seo.meta
        title="{{ $page->meta_title ?? 'About Latapa' }}"
        description="{{ $page->meta_description ?? 'Latapa brings authentic Pakistani craftsmanship and accessible luxury to Bangladeshi women.' }}"
        :canonical="route('about')"
        :image="$blockEdit['image'] ?? '/images/lookbook/hero.webp'"
    />
@endpush

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-24 text-center md:px-10">
        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ $manifesto['eyebrow'] ?? 'Our Manifesto' }}</p>
        <h1 class="mt-6 font-display text-5xl tracking-display md:text-7xl">{{ $manifesto['title'] ?? 'Quiet luxury, rooted in craft.' }}</h1>
        <p class="mx-auto mt-8 max-w-2xl text-base leading-relaxed text-muted md:text-lg">
            {{ $manifesto['body'] ?? 'Latapa brings authentic Pakistani craftsmanship and accessible luxury—starting from BDT 1,500+— to Bangladeshi women who want editorial elegance without noise.' }}
        </p>
    </section>

    <section class="mx-auto grid max-w-7xl items-center gap-12 px-5 pb-24 md:grid-cols-2 md:gap-20 md:px-10">
        <div class="aspect-[2/3] overflow-hidden bg-surface">
            <img src="{{ $blockEdit['image'] ?? '/images/lookbook/chiffon-luxe.webp' }}" alt="{{ $blockEdit['title'] ?? 'Latapa craftsmanship' }}" class="h-full w-full object-cover" width="800" height="1200" loading="lazy">
        </div>
        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ $blockEdit['eyebrow'] ?? 'The Edit' }}</p>
            <h2 class="mt-4 font-display text-4xl tracking-display">{{ $blockEdit['title'] ?? 'Designed for Bangladesh, sourced with intention' }}</h2>
            <p class="mt-6 text-sm leading-relaxed text-muted">
                {{ $blockEdit['body'] ?? 'From breathable lawn for Dhaka summers to festive chiffon and organza for celebrations, every piece is curated for climate, occasion, and ease.' }}
            </p>
        </div>
    </section>

    <section class="bg-surface py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 md:grid-cols-2 md:gap-20 md:px-10">
            <div class="md:order-2 aspect-[2/3] overflow-hidden bg-canvas">
                <img src="{{ $blockCraft['image'] ?? '/images/lookbook/lookbook-1.webp' }}" alt="{{ $blockCraft['title'] ?? 'Latapa fabric quality' }}" class="h-full w-full object-cover" width="800" height="1200" loading="lazy">
            </div>
            <div class="md:order-1">
                <p class="text-xs uppercase tracking-eyebrow text-muted">{{ $blockCraft['eyebrow'] ?? 'Craftsmanship & Fabric' }}</p>
                <h2 class="mt-4 font-display text-4xl tracking-display">{{ $blockCraft['title'] ?? 'Verified before it leaves us' }}</h2>
                <p class="mt-6 text-sm leading-relaxed text-muted">
                    {{ $blockCraft['body'] ?? 'Pure lawn, fluid chiffon, organza, and refined embroidery pass a strict quality check before dispatch.' }}
                </p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-5 py-24 text-center md:px-10">
        <h2 class="font-display text-4xl tracking-display">{{ $cta['title'] ?? 'An atelier you can message' }}</h2>
        <p class="mt-6 text-sm leading-relaxed text-muted">
            {{ $cta['body'] ?? 'Prefer a fabric drape video before you buy? Our WhatsApp concierge is built for the way Bangladesh shops.' }}
        </p>
        <a href="{{ $cta['cta_url'] ?? route('contact') }}" class="btn-primary mt-10 inline-flex w-auto px-10">{{ $cta['cta_label'] ?? 'Meet Concierge' }}</a>
    </section>
@endsection
