@php
    $enabled = $siteSettings['announcement_enabled'] ?? true;
    $text = $siteSettings['announcement'] ?? 'Complimentary atelier consultation on festive orders';
@endphp
@if ($enabled && $text)
    <div class="flex h-8 items-center justify-center bg-ink px-4 text-xs uppercase tracking-widest text-canvas">
        {{ $text }}
    </div>
@endif
