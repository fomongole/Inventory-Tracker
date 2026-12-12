@props(['model'])

<input
    type="text"
    inputmode="decimal"
    x-data="{
        display: '',
        format(value) {
            let text = this.normalize(value);
            if (!text) return '';
            let [whole = '', decimal] = text.split('.');
            whole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

            return decimal !== undefined ? whole + '.' + decimal : whole;
        },
        normalize(value) {
            let text = String(value ?? '').replace(/,/g, '').replace(/[^\d.]/g, '');
            if (!text) return '';

            const parts = text.split('.');
            let whole = parts.shift().replace(/^0+(?=\d)/, '');
            const decimal = parts.join('').slice(0, 2);

            if (parts.length === 0) return whole;

            return (whole || '0') + '.' + decimal;
        }
    }"
    x-init="display = format($wire['{{ $model }}'])"
    x-model="display"
    x-on:input="$wire['{{ $model }}'] = normalize($event.target.value); display = format($wire['{{ $model }}'])"
    x-on:blur="$wire['{{ $model }}'] = normalize($event.target.value); display = format($wire['{{ $model }}'])"
    autocomplete="off"
    {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500']) }}
>
