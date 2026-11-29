@props(['name', 'label', 'value' => null])

@php
    // A name like pet_shop[scheduled_at] is read as pet_shop.scheduled_at in the old input and errors.
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace('.', '_', $key);
    $typed = \App\Support\LocalDateTime::toTyped(old($key, $value));
    $control = 'w-full rounded-lg border-neutral-300 bg-neutral-0 pr-12 text-ink focus:border-primary focus:ring-primary';
@endphp

<div class="flex min-w-0 flex-col gap-1" x-data="dateTimeField(@js($typed))">
    <label for="{{ $id }}" class="text-sm font-medium text-ink-surface">{{ $label }}</label>

    <div class="relative">
        <input id="{{ $id }}" type="text" name="{{ $name }}" value="{{ $typed }}" x-model="value" @input="value = mask($event.target.value)" inputmode="numeric" maxlength="16" placeholder="{{ __('search.date_placeholder') }}" autocomplete="off" {{ $attributes->merge(['class' => $control]) }}>

        <button type="button" @click="openPicker" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-ink" aria-label="{{ __('search.open_calendar', ['field' => $label]) }}">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2" />
                <path d="M3 10h18M8 3v4M16 3v4" stroke-linecap="round" />
            </svg>
        </button>

        <input type="datetime-local" x-ref="picker" @change="pick($event.target.value)" tabindex="-1" aria-hidden="true" class="pointer-events-none absolute bottom-0 right-0 h-0 w-0 border-0 p-0 opacity-0">
    </div>

    @error($key)
        <p class="text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
