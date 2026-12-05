@extends('layouts.app')

@php
    /** @var \App\Models\Page|null $page */
    $intro = $page?->section('intro') ?? [];
@endphp

@php
    $wholesaleUrl = localized_route('wholesale');
@endphp

@push('meta')
    <x-seo.meta
        :title="page_seo_title($page, locale_is_bn() ? 'হোলসেল' : 'Wholesale')"
        :description="page_seo_description($page, locale_is_bn() ? 'বাংলাদেশের বাটিক ও রিটেইলারদের জন্য লাতাফা হোলসেল পার্টনারশিপ।' : 'Wholesale partnership with Latafa for boutiques and retailers in Bangladesh.')"
        :canonical="$page?->resolvedCanonical($wholesaleUrl) ?? $wholesaleUrl"
        :hreflang-from="$wholesaleUrl"
        :image="media_url($page?->og_image)"
        :robots="$page?->robotsMeta() ?? 'index,follow'"
    />
@endpush

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-20 md:px-10 md:py-28">
        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('For wholesale partners') }}</p>
        <h1 class="mt-4 font-display text-5xl tracking-display md:text-6xl">
            {{ localized_content($intro, 'title', __('Wholesale')) }}
        </h1>
        <p class="mt-6 text-sm leading-relaxed text-muted">
            {{ localized_content($intro, 'body', locale_is_bn()
                ? 'লাতাফা বাংলাদেশে ডিজাইন ও তৈরি করা উইমেনস এথনিক এবং ফেস্টিভ কালেকশনের হোলসেল সাপ্লাই করে। বাটিক, বুটিক এবং রিটেইলাররা মূল্য, মোক ও সাপ্লাই নিয়ে আলোচনা করতে পারেন।'
                : 'Latafa supplies Bangladesh-designed women\'s ethnic and festive collections for boutiques and retailers. Write to us for pricing, MOQ, and supply timelines.') }}
        </p>

        <div class="mt-12 border border-[rgba(28,27,26,0.08)] bg-surface px-6 py-8">
            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ __('Email wholesale') }}</p>
            <a href="mailto:wholesale@latafa.com" class="mt-3 inline-block font-display text-3xl tracking-display text-ink hover:text-accent">
                wholesale@latafa.com
            </a>
            <p class="mt-4 text-sm text-muted">
                {{ locale_is_bn()
                    ? 'ইমেইলে আপনার ব্যবসার নাম, শহর এবং কী ধরনের কালেকশন চান তা লিখুন।'
                    : 'Include your business name, city, and the collections you want to stock.' }}
            </p>
        </div>

        <form method="POST" action="{{ route('wholesale.submit') }}" class="relative mt-14 space-y-5">
            @csrf
            <x-honeypot id="wholesale" />
            <h2 class="font-display text-2xl tracking-display">{{ __('Wholesale enquiry') }}</h2>
            @if (session('status'))
                <p class="text-sm text-accent">{{ session('status') }}</p>
            @endif
            <div>
                <label class="label-quiet" for="name">{{ __('Your name') }}</label>
                <input id="name" name="name" class="field-box" value="{{ old('name') }}" required>
                @error('name') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label-quiet" for="contact">{{ __('Phone or email') }}</label>
                <input id="contact" name="contact" class="field-box" value="{{ old('contact') }}" placeholder="01XXXXXXXXX / you@example.com" autocomplete="email" required>
                @error('contact') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label-quiet" for="message">{{ __('Message') }}</label>
                <textarea id="message" name="message" rows="5" class="field-box resize-none" required>{{ old('message') }}</textarea>
                @error('message') <p class="mt-2 text-xs text-accent">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn-primary">{{ __('Send enquiry') }}</button>
        </form>
    </section>

    <x-page-blocks :page="$page" />
@endsection
