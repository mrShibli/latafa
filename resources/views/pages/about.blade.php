@extends('layouts.app')

@php
    /** @var \App\Models\Page|null $page */
    $manifesto = $page?->section('manifesto') ?? [];
    $blockEdit = $page?->section('block_edit') ?? [];
    $blockCraft = $page?->section('block_craft') ?? [];
    $cta = $page?->section('cta') ?? [];
@endphp

@php
    $aboutUrl = localized_route('about');
@endphp

@push('meta')
    <x-seo.meta
        title="{{ $page?->t('meta_title', $page?->t('title', locale_is_bn() ? 'লাতাফা সম্পর্কে' : 'About Latafa')) }}"
        description="{{ $page?->t('meta_description', locale_is_bn() ? 'লাতাফা বাংলাদেশে ডিজাইন করা উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন ব্র্যান্ড। ডিজাইন, ফ্যাব্রিক ও ন্যায্য দামের ভারসাম্য।' : 'Latafa is a Bangladesh-designed women\'s ethnic and festive fashion brand. Design, fabric, and fair price in balance.') }}"
        :canonical="$page?->resolvedCanonical($aboutUrl) ?? $aboutUrl"
        :hreflang-from="$aboutUrl"
        :image="media_url($blockEdit['image'] ?? null) ?? '/images/lookbook/hero.webp'"
        :robots="$page?->robotsMeta() ?? 'index,follow'"
    />
@endpush

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-24 text-center md:px-10">
        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($manifesto, 'eyebrow', locale_is_bn() ? 'আমাদের পরিচয়' : 'Who we are') }}</p>
        <h1 class="mt-6 font-display text-5xl tracking-display md:text-7xl">{{ localized_content($manifesto, 'title', locale_is_bn() ? 'স্বতন্ত্র ডিজাইন, মানসম্মত ফ্যাব্রিক, ন্যায্য দাম।' : 'Distinct design, honest fabric, fair price.') }}</h1>
        <p class="mx-auto mt-8 max-w-2xl text-base leading-relaxed text-muted md:text-lg">
            {{ localized_content($manifesto, 'body', locale_is_bn()
                ? 'লাতাফা একটি উইমেনস ফ্যাশন ব্র্যান্ড। আমরা আমদানিনির্ভর মডেল নয়, বাংলাদেশেই ডিজাইন, সোর্সিং ও তৈরির মাধ্যমে প্রিমিয়াম এথনিক ও ফেস্টিভ কালেকশন গড়ে তুলি।'
                : 'Latafa is a women\'s fashion brand. We do not rely on imported labels. We design, source, and make premium ethnic and festive collections in Bangladesh.') }}
        </p>
    </section>

    <section class="mx-auto grid max-w-7xl items-center gap-12 px-5 pb-24 md:grid-cols-2 md:gap-20 md:px-10">
        <div class="aspect-[2/3] overflow-hidden bg-surface">
            <img src="{{ media_url($blockEdit['image'] ?? null) ?? '/images/lookbook/chiffon-luxe.webp' }}" alt="{{ localized_content($blockEdit, 'title', 'Latafa design') }}" class="h-full w-full object-cover" width="800" height="1200" loading="lazy">
        </div>
        <div>
            <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($blockEdit, 'eyebrow', locale_is_bn() ? 'ডিজাইন দর্শন' : 'Design philosophy') }}</p>
            <h2 class="mt-4 font-display text-4xl tracking-display">{{ localized_content($blockEdit, 'title', locale_is_bn() ? 'এলিগ্যান্ট, স্বতন্ত্র, উপলক্ষভিত্তিক' : 'Elegant, distinct, occasion-led') }}</h2>
            <p class="mt-6 text-sm leading-relaxed text-muted">
                {{ localized_content($blockEdit, 'body', locale_is_bn()
                    ? 'কাট, সিলুয়েট, এমব্রয়ডারি ও রঙের সমন্বয়ে আমরা এমন ডিজাইন চাই যা প্রিমিয়াম অনুভূতি দেয়, কিন্তু গতানুগতিক নয়। মডার্ন ও ঐতিহ্যের মিল এখানেই।'
                    : 'Through cut, silhouette, embroidery, and colour we aim for designs that feel premium without looking generic. Modern and traditional meet here.') }}
            </p>
        </div>
    </section>

    <section class="bg-surface py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 md:grid-cols-2 md:gap-20 md:px-10">
            <div class="md:order-2 aspect-[2/3] overflow-hidden bg-canvas">
                <img src="{{ media_url($blockCraft['image'] ?? null) ?? '/images/lookbook/lookbook-1.webp' }}" alt="{{ localized_content($blockCraft, 'title', 'Latafa fabric') }}" class="h-full w-full object-cover" width="800" height="1200" loading="lazy">
            </div>
            <div class="md:order-1">
                <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($blockCraft, 'eyebrow', locale_is_bn() ? 'ফ্যাব্রিক ও ভারসাম্য' : 'Fabric and balance') }}</p>
                <h2 class="mt-4 font-display text-4xl tracking-display">{{ localized_content($blockCraft, 'title', locale_is_bn() ? 'শুধু দেখতে সুন্দর নয়, পরেও স্বস্তি' : 'Beautiful to see, comfortable to wear') }}</h2>
                <p class="mt-6 text-sm leading-relaxed text-muted">
                    {{ localized_content($blockCraft, 'body', locale_is_bn()
                        ? 'অনেক ব্র্যান্ডে ভালো ডিজাইনে ফ্যাব্রিক দুর্বল থাকে, বা ভালো ফ্যাব্রিকে ডিজাইন দুর্বল থাকে। লাতাফা দুটোই রাখে, আর প্রাইসও বাজেটের সঙ্গে মিলিয়ে রাখে।'
                        : 'Often good design comes with weak fabric, or strong fabric with weak design. Latafa holds both, and keeps price aligned to the segment.') }}
                </p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-5 py-24 text-center md:px-10">
        <h2 class="font-display text-4xl tracking-display">{{ localized_content($cta, 'title', locale_is_bn() ? 'আপনার প্রত্যাশাই আমাদের মাপকাঠি' : 'Your expectation sets the standard') }}</h2>
        <p class="mt-6 text-sm leading-relaxed text-muted">
            {{ localized_content($cta, 'body', locale_is_bn()
                ? 'রুচি, সাইজ ও অনুষ্ঠান অনুযায়ী আমরা কাজ করি। প্রশ্ন থাকলে কন্টাক্ট বা হোলসেল টিমে লিখুন।'
                : 'We work to your taste, fit, and occasion. For questions, write to contact or wholesale.') }}
        </p>
        <a href="{{ $cta['cta_url'] ?? route('contact') }}" class="btn-primary mt-10 inline-flex w-auto px-10">{{ localized_content($cta, 'cta_label', __('Contact')) }}</a>
    </section>

    <x-page-blocks :page="$page" />
@endsection
