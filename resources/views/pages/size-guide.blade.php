@extends('layouts.app')

@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\SizeChart> $charts */
    /** @var \App\Models\Page|null $page */
    $intro = $page?->section('intro') ?? [];
@endphp

@php
    $sizeGuideUrl = localized_route('size-guide');
@endphp

@push('meta')
    <x-seo.meta
        title="{{ $page?->t('meta_title', $page?->t('title', 'Size Guide & Custom Stitching')) ?? 'Size Guide & Custom Stitching' }}"
        description="{{ $page?->t('meta_description', locale_is_bn() ? 'লাতাফা সাইজ চার্ট ও কাস্টম স্টিচিং গাইড।' : 'Latafa size chart and custom stitching guide for ethnic wear in Bangladesh.') ?? (locale_is_bn() ? 'লাতাফা সাইজ চার্ট ও কাস্টম স্টিচিং গাইড।' : 'Latafa size chart and custom stitching guide for ethnic wear in Bangladesh.') }}"
        :canonical="$page?->resolvedCanonical($sizeGuideUrl) ?? $sizeGuideUrl"
        :hreflang-from="$sizeGuideUrl"
        :robots="$page?->robotsMeta() ?? 'index,follow'"
    />
@endpush

@section('content')
    <section
        class="mx-auto max-w-4xl px-5 py-20 md:px-10"
        x-data="{ unit: 'inch' }"
    >
        <p class="text-xs uppercase tracking-eyebrow text-muted">{{ localized_content($intro, 'eyebrow', locale_is_bn() ? 'ফিট গাইড' : 'Fit guide') }}</p>
        <h1 class="mt-4 font-display text-5xl tracking-display">{{ localized_content($intro, 'title', __('Size Guide')) }}</h1>
        <p class="mt-5 max-w-2xl text-sm leading-relaxed text-muted">
            {{ localized_content($intro, 'body', locale_is_bn()
                ? 'কামিজের দৈর্ঘ্য, হাতা ও ওড়নার মাপ মিলিয়ে নিন। স্ট্যান্ডার্ড চার্ট ব্যবহার করুন, অথবা স্টিচিংয়ের জন্য কাস্টম মাপ সেভ করুন।'
                : 'Match kameez length, sleeve, and dupatta width carefully. Use the standard chart, or save custom measurements for stitching.') }}
        </p>

        <div class="mt-10 flex items-center gap-3 text-xs uppercase tracking-eyebrow">
            <button type="button" class="px-3 py-2" :class="unit === 'inch' ? 'bg-ink text-canvas' : 'text-muted'" @click="unit = 'inch'">Inches</button>
            <button type="button" class="px-3 py-2" :class="unit === 'cm' ? 'bg-ink text-canvas' : 'text-muted'" @click="unit = 'cm'">Centimetres</button>
        </div>

        <div class="mt-8 overflow-x-auto">
            <table class="min-w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="hairline-b text-xs uppercase tracking-eyebrow text-muted">
                        <th class="py-4 pr-4 font-medium">Size</th>
                        <th class="py-4 pr-4 font-medium">Chest</th>
                        <th class="py-4 pr-4 font-medium">Waist</th>
                        <th class="py-4 pr-4 font-medium">Hip</th>
                        <th class="py-4 pr-4 font-medium">Kameez</th>
                        <th class="py-4 pr-4 font-medium">Sleeve</th>
                        <th class="py-4 font-medium">Trouser</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        /** @var \App\Models\SizeChart|null $chart */
                        $chart = ($charts ?? collect())->first();
                        $rows = $chart?->rows ?? [
                            ['size' => 'XS', 'chest' => 32, 'waist' => 26, 'hip' => 34, 'kameez' => 36, 'sleeve' => 18, 'trouser' => 37],
                            ['size' => 'S', 'chest' => 34, 'waist' => 28, 'hip' => 36, 'kameez' => 37, 'sleeve' => 18.5, 'trouser' => 38],
                            ['size' => 'M', 'chest' => 36, 'waist' => 30, 'hip' => 38, 'kameez' => 38, 'sleeve' => 19, 'trouser' => 39],
                            ['size' => 'L', 'chest' => 38, 'waist' => 32, 'hip' => 40, 'kameez' => 39, 'sleeve' => 19.5, 'trouser' => 40],
                            ['size' => 'XL', 'chest' => 40, 'waist' => 34, 'hip' => 42, 'kameez' => 40, 'sleeve' => 20, 'trouser' => 41],
                            ['size' => 'XXL', 'chest' => 42, 'waist' => 36, 'hip' => 44, 'kameez' => 41, 'sleeve' => 20.5, 'trouser' => 42],
                        ];
                    @endphp
                    @foreach ($rows as $row)
                        @php
                            $vals = [
                                $row['chest'] ?? $row[1] ?? 0,
                                $row['waist'] ?? $row[2] ?? 0,
                                $row['hip'] ?? $row[3] ?? 0,
                                $row['kameez'] ?? $row[4] ?? 0,
                                $row['sleeve'] ?? $row[5] ?? 0,
                                $row['trouser'] ?? $row[6] ?? 0,
                            ];
                        @endphp
                        <tr class="hairline-b">
                            <td class="py-4 pr-4 font-medium">{{ $row['size'] ?? $row[0] }}</td>
                            @foreach ($vals as $value)
                                <td class="py-4 pr-4 text-muted">
                                    <span x-text="unit === 'inch' ? '{{ $value }}' : '{{ round((float) $value * 2.54, 1) }}'"></span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <section class="mt-20 bg-surface px-6 py-10 md:px-10">
            <h2 class="font-display text-3xl tracking-display">Custom Tailoring Guide</h2>
            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-muted">
                Measure over light clothing. Keep the tape snug but not tight. For stitched orders, our atelier confirms measurements by SMS before cutting.
            </p>

            <div class="mt-10 grid gap-10 md:grid-cols-2">
                <div>
                    <p class="text-xs uppercase tracking-eyebrow text-muted">How to Measure</p>
                    <ul class="mt-5 space-y-4 text-sm text-ink">
                        <li><span class="text-accent">01</span> · Shoulder — seam to seam across the back</li>
                        <li><span class="text-accent">02</span> · Chest — fullest part, tape parallel to floor</li>
                        <li><span class="text-accent">03</span> · Kameez length — high point of shoulder to desired hem</li>
                        <li><span class="text-accent">04</span> · Sleeve — shoulder point to wrist with slight bend</li>
                        <li><span class="text-accent">05</span> · Armhole — around the arm joint comfortably</li>
                        <li><span class="text-accent">06</span> · Trouser length — waist to floor / preferred break</li>
                    </ul>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-eyebrow text-muted">Standard Unstitched Cuts</p>
                    <dl class="mt-5 space-y-4 text-sm">
                        <div class="flex justify-between hairline-b pb-3"><dt>Shirt / Kameez</dt><dd class="text-muted">3.0 yards</dd></div>
                        <div class="flex justify-between hairline-b pb-3"><dt>Trouser</dt><dd class="text-muted">2.5 yards</dd></div>
                        <div class="flex justify-between hairline-b pb-3"><dt>Dupatta</dt><dd class="text-muted">2.5 yards</dd></div>
                        <div class="flex justify-between"><dt>Dupatta width</dt><dd class="text-muted">~45–50 inches</dd></div>
                    </dl>
                    <a href="{{ \Illuminate\Support\Facades\Auth::check() ? route('account.index', ['tab' => 'measurements']) : route('register') }}" class="mt-8 inline-flex text-xs uppercase tracking-eyebrow text-ink underline underline-offset-4 hover:text-accent">
                        Save My Measurements
                    </a>
                </div>
            </div>
        </section>
    </section>
@endsection
