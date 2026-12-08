@props(['page' => null])

@php
    /** @var \App\Models\Page|null $page */
    $blocks = $page?->blocks() ?? collect();
@endphp

@foreach ($blocks as $block)
    <x-page-block :block="$block" />
@endforeach
