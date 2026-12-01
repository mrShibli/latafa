@props([
    'name' => 'district',
    'id' => 'district',
    'districts' => [],
    'value' => '',
    'required' => true,
    'underline' => true,
])

@php
    $fieldClass = $underline ? 'field-underline' : 'field-box';
@endphp

<div
    {{ $attributes->class(['relative']) }}
    x-data="districtCombobox({
        groups: @js($districts),
        initial: @js($value),
        placeholder: @js(__('Select district')),
        searchPlaceholder: @js(__('Search district…')),
        emptyText: @js(__('No district matched')),
    })"
    x-modelable="selected"
    @keydown.escape.window="if (open) closePanel()"
    @click.outside="closePanel()"
>
    <input type="hidden" name="{{ $name }}" :value="selected" @if ($required) required @endif>

    <button
        type="button"
        id="{{ $id }}"
        class="{{ $fieldClass }} flex w-full items-center justify-between gap-3 text-left"
        :class="!selected && 'text-muted/70'"
        @click="toggle()"
        :aria-expanded="open.toString()"
        aria-haspopup="listbox"
        aria-controls="{{ $id }}-list"
    >
        <span class="truncate" x-text="selected || placeholder"></span>
        <span class="flex shrink-0 items-center gap-2">
            <span
                x-show="selected"
                x-cloak
                class="text-[10px] uppercase tracking-eyebrow text-muted hover:text-accent"
                @click="clearSelection($event)"
            >{{ __('Clear') }}</span>
            <svg class="h-4 w-4 text-muted transition-transform duration-200" :class="open && 'rotate-180'" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-1"
        class="absolute left-0 right-0 z-40 mt-2 overflow-hidden border border-[rgba(28,27,26,0.08)] bg-canvas shadow-[0_12px_40px_rgba(28,27,26,0.12)]"
        style="border-radius: 2px;"
    >
        <div class="border-b border-[rgba(28,27,26,0.08)] px-3 py-2">
            <input
                type="search"
                x-ref="search"
                x-model="query"
                @keydown="onKeydown($event)"
                @keydown.stop
                placeholder="{{ __('Search district…') }}"
                class="w-full border-0 bg-transparent py-2 text-sm text-ink outline-none placeholder:text-muted/60"
                autocomplete="off"
                aria-autocomplete="list"
                aria-controls="{{ $id }}-list"
            >
        </div>

        <ul
            id="{{ $id }}-list"
            x-ref="list"
            role="listbox"
            class="max-h-64 overflow-y-auto py-2"
            data-lenis-prevent
        >
            <template x-if="filtered.length === 0">
                <li class="px-4 py-6 text-center text-sm text-muted" x-text="emptyText"></li>
            </template>

            <template x-for="(items, group) in groupedFiltered" :key="group">
                <li>
                    <p class="px-4 pb-1 pt-2 text-[10px] uppercase tracking-eyebrow text-muted" x-text="group"></p>
                    <ul>
                        <template x-for="(label, index) in items" :key="label">
                            <li>
                                <button
                                    type="button"
                                    role="option"
                                    class="flex w-full items-center justify-between px-4 py-2.5 text-left text-sm transition-colors"
                                    :class="{
                                        'bg-accent/10 text-ink': selected === label,
                                        'bg-surface text-ink': isHighlighted(label) && selected !== label,
                                        'text-ink hover:bg-surface': !isHighlighted(label) && selected !== label,
                                    }"
                                    :data-active="isHighlighted(label).toString()"
                                    :aria-selected="(selected === label).toString()"
                                    @click="select(label)"
                                    @mouseenter="setHighlightByLabel(label)"
                                >
                                    <span x-text="label"></span>
                                    <span x-show="selected === label" class="text-[10px] uppercase tracking-eyebrow text-accent">{{ __('Selected') }}</span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </li>
            </template>
        </ul>
    </div>
</div>
