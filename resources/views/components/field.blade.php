@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => null, 'placeholder' => null, 'fresh' => false, 'bag' => 'default'])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', str_replace('.', '_', $key));
    // A fresh field ignores the old input and the errors, which belong to another form of the page.
    $current = $type === 'password' || $type === 'file' ? null : ($fresh ? $value : old($key, $value));
    $control = 'w-full rounded-lg border-neutral-300 bg-neutral-0 text-ink focus:border-primary focus:ring-primary';
@endphp

<div class="flex min-w-0 flex-col gap-1">
    <label for="{{ $id }}" class="text-sm font-medium text-ink-surface">{{ $label }}</label>

    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => $control]) }}>
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => $control, 'rows' => 4]) }}>{{ $current }}</textarea>
    @elseif ($type === 'password')
        <div class="relative" x-data="{ visible: false }">
            <input id="{{ $id }}" type="password" :type="visible ? 'text' : 'password'" name="{{ $name }}" @if ($placeholder) placeholder="{{ $placeholder }}" @endif {{ $attributes->except('id')->merge(['class' => $control.' pr-11']) }}>
            <button type="button" x-on:click="visible = ! visible" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-neutral-600 transition-colors duration-150 hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-ink"
                    :aria-label="visible ? @js(__('layout.hide_password')) : @js(__('layout.show_password'))" aria-label="{{ __('layout.show_password') }}" :aria-pressed="visible">
                <svg x-show="! visible" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" stroke-linejoin="round" /><circle cx="12" cy="12" r="3" /></svg>
                <svg x-show="visible" style="display: none" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.8 8.4 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </button>
        </div>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" @if ($placeholder) placeholder="{{ $placeholder }}" @endif {{ $attributes->except('id')->merge(['class' => $control]) }}>
    @endif

    {{-- Always present, so the listing editor can show the errors it gets in the background. --}}
    <p data-error-for="{{ $key }}" class="text-sm text-red-700 empty:hidden">{{ $fresh ? '' : $errors->getBag($bag)->first($key) }}</p>
</div>
