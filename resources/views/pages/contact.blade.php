@extends('layouts.app')

@php
    /** @var \App\Models\Page|null $page */
    /** @var array<string, mixed> $settings */
    $intro = $page?->section('intro') ?? [];
    $general = $settings ?? ($siteSettings ?? []);
    $whatsapp = $general['whatsapp'] ?? '8801700000000';
    $phone = $general['phone'] ?? '+880 9611-900000';
    $email = $general['email'] ?? 'hello@latafa.com';
    $hours = $general['hours'] ?? 'Saturday–Thursday · 11:00 AM – 7:00 PM';
@endphp

@php
    $contactUrl = localized_route('contact');
@endphp

@push('meta')
    <x-seo.meta
        :title="page_seo_title($page, locale_is_bn() ? 'যোগাযোগ ও কনসিয়ার্জ' : 'Contact & Concierge')"
        :description="page_seo_description($page, locale_is_bn() ? 'লাতাফা বাংলাদেশের হোয়াটসঅ্যাপ কনসিয়ার্জ, কাস্টমার কেয়ার ও স্টুডিও সময়।' : 'WhatsApp concierge, customer care, and studio hours for Latafa Bangladesh.')"
        :canonical="$page?->resolvedCanonical($contactUrl) ?? $contactUrl"
        :hreflang-from="$contactUrl"
        :image="media_url($page?->og_image)"
        :robots="$page?->robotsMeta() ?? 'index,follow'"
    />
@endpush

@section('content')
    <section class="mx-auto grid max-w-7xl gap-16 px-5 py-20 lg:grid-cols-[45%_55%] lg:gap-20 lg:px-10 lg:py-28">
        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($intro, 'eyebrow', 'Concierge') }}</p>
            <h1 class="mt-4 font-display text-5xl tracking-display">{{ localized_content($intro, 'title', 'We’re here before you buy—and after.') }}</h1>
            <p class="mt-5 max-w-md text-sm leading-relaxed text-muted">
                {{ localized_content($intro, 'body', 'Ask for real fabric videos, stitching advice, or order help. Most replies within a few hours during studio time.') }}
            </p>

            <div class="mt-12 space-y-8">
                <a
                    href="https://wa.me/{{ preg_replace('/\D+/', '', $whatsapp) }}?text={{ urlencode('Hi Latafa, I need help choosing a piece.') }}"
                    class="btn-primary inline-flex w-auto px-8"
                    target="_blank"
                    rel="noopener"
                >
                    WhatsApp Concierge
                </a>

                <div>
                    <p class="text-xs uppercase tracking-eyebrow text-muted">Customer Care</p>
                    <p class="mt-3 text-sm"><a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="hover:text-accent">{{ $phone }}</a></p>
                    <p class="mt-2 text-sm"><a href="mailto:{{ $email }}" class="hover:text-accent">{{ $email }}</a></p>
                </div>

                <div>
                    <p class="text-xs uppercase tracking-eyebrow text-muted">Studio Hours</p>
                    <p class="mt-3 text-sm text-muted">{{ $hours }}</p>
                </div>
            </div>
        </div>

        <div class="bg-surface px-6 py-10 md:px-10">
            <h2 class="font-display text-3xl tracking-display">Send an Inquiry</h2>

            @if (session('status'))
                <p class="mt-6 text-sm text-accent">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('contact.submit') }}" class="relative mt-8 space-y-6">
                @csrf
                <x-honeypot id="contact" />
                <div>
                    <label class="label-quiet" for="name">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="field-box bg-canvas">
                    @error('name') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label-quiet" for="contact">Phone / Email</label>
                    <input id="contact" name="contact" type="text" value="{{ old('contact') }}" placeholder="01XXXXXXXXX / you@example.com" autocomplete="email" required class="field-box bg-canvas">
                    @error('contact') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label-quiet" for="order_id">Order ID <span class="normal-case tracking-normal">(optional)</span></label>
                    <input id="order_id" name="order_id" type="text" value="{{ old('order_id') }}" class="field-box bg-canvas" placeholder="LTF-1048">
                    @error('order_id') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label-quiet" for="message">Message</label>
                    <textarea id="message" name="message" rows="5" required class="field-box resize-none bg-canvas">{{ old('message') }}</textarea>
                    @error('message') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-primary">Send Message</button>
            </form>
        </div>
    </section>

    <x-page-blocks :page="$page" />
@endsection
