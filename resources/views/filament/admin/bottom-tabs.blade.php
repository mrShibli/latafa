@php
    $tabs = \App\Support\AdminBottomTabs::items();
@endphp

<nav class="latafa-bottom-tabs" aria-label="Quick navigation">
    @foreach ($tabs as $tab)
        <a
            href="{{ $tab['url'] }}"
            wire:navigate
            @class(['latafa-bottom-tab', 'is-active' => $tab['active']])
            @if ($tab['active']) aria-current="page" @endif
        >
            <span class="latafa-bottom-tab-icon">
                {{ \Filament\Support\generate_icon_html($tab['icon']) }}
                @if ($tab['badge'])
                    <span class="latafa-bottom-tab-badge">{{ $tab['badge'] }}</span>
                @endif
            </span>
            <span>{{ $tab['label'] }}</span>
        </a>
    @endforeach

    <button type="button" class="latafa-bottom-tab" x-data x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()">
        <span class="latafa-bottom-tab-icon">
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedSquares2x2) }}
        </span>
        <span>More</span>
    </button>
</nav>
