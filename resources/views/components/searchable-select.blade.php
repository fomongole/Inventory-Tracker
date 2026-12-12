@props([
    'model',
    'options',
    'placeholder' => 'Search...',
    'emptyLabel' => null,
    'live' => false,
])

@php
    $options = collect($options)->values();
    $labels = $options->mapWithKeys(fn ($option) => [(string) $option['value'] => $option['label']]);
@endphp

<div
    {{ $attributes->class(['relative']) }}
    wire:key="searchable-select-{{ $model }}"
    x-data="{
        open: false,
        search: '',
        value: $wire.$entangle('{{ $model }}', {{ $live ? 'true' : 'false' }}),
        labels: @js($labels),
        get hasValue() {
            return this.value !== null && this.value !== '' && this.labels[this.value] !== undefined;
        },
        get selectedLabel() {
            return this.hasValue ? this.labels[this.value] : '';
        },
        choose(newValue) {
            this.value = newValue;
            this.open = false;
            this.search = '';
        },
        clear() {
            this.value = '';
            this.search = '';
            this.open = true;
            this.$nextTick(() => this.$refs.search.focus());
        },
        matches(el) {
            return el.dataset.label.includes(this.search.trim().toLowerCase());
        },
        get noResults() {
            const list = this.$refs.list;
            if (! list || this.search.trim() === '') return false;
            return ! Array.from(list.querySelectorAll('[data-label]')).some((el) => this.matches(el));
        },
        selectFirst() {
            const first = Array.from(this.$refs.list.querySelectorAll('[data-label]'))
                .find((el) => this.matches(el));
            if (first) first.click();
        }
    }"
    @click.outside="open = false; search = ''"
    @keydown.escape="open = false; search = ''"
>
    {{-- Selected state: same look as the stock page --}}
    <div
        x-show="hasValue"
        style="display: none;"
        class="flex items-center justify-between rounded-md border border-gray-400 bg-gray-50 px-3 py-2 text-sm shadow-sm"
    >
        <span x-text="selectedLabel" class="truncate"></span>
        <button type="button" @click="clear()" class="ml-2 shrink-0 font-medium text-indigo-600 hover:text-indigo-900">Change</button>
    </div>

    {{-- Search state: the input is the field --}}
    <div x-show="! hasValue" style="display: none;">
        <input
            type="text"
            x-ref="search"
            x-model="search"
            @focus="open = true"
            @input="open = true"
            @keydown.enter.prevent="selectFirst()"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            class="block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        <div
            x-show="open"
            style="display: none;"
            class="absolute z-20 mt-1 w-full max-h-60 overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg"
        >
            <ul x-ref="list">
                @if ($emptyLabel !== null)
                    <li x-show="search.trim() === ''">
                        <button
                            type="button"
                            @click="choose('')"
                            class="block w-full px-3 py-2 text-left text-sm text-gray-500 hover:bg-indigo-50"
                        >{{ $emptyLabel }}</button>
                    </li>
                @endif

                @foreach ($options as $option)
                    <li wire:key="searchable-option-{{ $model }}-{{ $option['value'] }}">
                        <button
                            type="button"
                            data-label="{{ mb_strtolower($option['label']) }}"
                            x-show="matches($el)"
                            @click="choose(@js((string) $option['value']))"
                            class="block w-full px-3 py-2 text-left text-sm hover:bg-indigo-50"
                        >{{ $option['label'] }}</button>
                    </li>
                @endforeach

                <li x-show="noResults" class="px-3 py-2 text-sm text-gray-500">No matches found.</li>
            </ul>
        </div>
    </div>
</div>