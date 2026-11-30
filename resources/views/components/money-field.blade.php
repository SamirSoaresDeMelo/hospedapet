{{--
    An amount typed in reais (80,00): only digits, dots and a comma go in. The error is shown under
    it, keyed like the request field.
--}}
@props(['name', 'label', 'cents' => null, 'placeholder' => null, 'errorKey' => null])

@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name));
    $typed = $cents === null ? '' : number_format($cents / 100, 2, ',', '.');
@endphp

<div class="flex min-w-0 flex-col gap-1">
    <label for="{{ $id }}" class="text-sm font-medium text-ink-surface">{{ $label }}</label>
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-600">R$</span>
        <input id="{{ $id }}" type="text" name="{{ $name }}" value="{{ $typed }}" inputmode="decimal" maxlength="12" placeholder="{{ $placeholder }}"
               class="w-full rounded-lg border-neutral-300 bg-neutral-0 pl-10 text-ink focus:border-primary focus:ring-primary"
               x-data x-on:input="$el.value = $el.value.replace(/[^\d.,]/g, '')">
    </div>
    <p data-error-for="{{ $errorKey ?? str_replace(['[', ']'], ['.', ''], $name) }}" class="text-sm text-red-700 empty:hidden"></p>
</div>
