@props(['model'])

<input
    type="text"
    inputmode="decimal"
    x-data="{
        display: '',
        format(value) {
            let text = String(value ?? '').replace(/,/g, '').replace(/[^\d.]/g, '');
            const parts = text.split('.');

            if (parts.length > 2) {
                text = parts.shift() + '.' + parts.join('');
            }

            let [whole = '', decimal] = text.split('.');
            whole = whole.replace(/^0+(?=\d)/, '');

            if (!whole && decimal === undefined) {
                return '';
            }

            if (whole) {
                whole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            }

            return decimal !== undefined ? whole + '.' + decimal.slice(0, 2) : whole;
        },
        normalize(value) {
            return String(value ?? '').replace(/,/g, '').replace(/[^\d.]/g, '');
        }
    }"
    x-init="display = format($wire['{{ $model }}'])"
    x-model="display"
    x-on:input="$wire['{{ $model }}'] = normalize($event.target.value); display = format(normalize($event.target.value))"
    x-on:blur="display = format(normalize($event.target.value))"
    autocomplete="off"
    {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500']) }}
>
