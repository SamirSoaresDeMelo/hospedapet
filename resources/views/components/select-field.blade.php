{{--
    A select in the dropdown style of the search filters: a field that opens an animated list.
    With a name it sends a hidden input; with x-model on it, it edits a variable of the parent scope.
--}}
@props(['name' => null, 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'id' => null, 'fresh' => false])

@php
    $key = $name === null ? null : str_replace(['[', ']'], ['.', ''], $name);
    $id ??= $key === null ? 'select_'.\Illuminate\Support\Str::random(6) : str_replace('.', '_', $key);
    $current = (string) ($key === null || $fresh ? $value : old($key, $value));
    $pairs = collect($options)->map(fn ($text, $optionValue) => [(string) $optionValue, (string) $text])->values();
@endphp

<div {{ $attributes->merge(['class' => 'relative flex min-w-0 flex-col gap-1']) }}
     x-data="{ open: false, value: @js($current), options: @js($pairs), get text() { return (this.options.find((option) => option[0] === this.value) ?? [])[1] ?? '' } }"
     x-modelable="value"
     x-on:click.outside="open = false" x-on:keydown.escape="open = false">
    <span id="{{ $id }}_label" class="text-sm font-medium text-ink-surface">{{ $label }}</span>

    <button type="button" id="{{ $id }}" x-on:click="open = ! open" aria-haspopup="listbox" :aria-expanded="open" aria-labelledby="{{ $id }}_label {{ $id }}"
            class="flex w-full items-center justify-between gap-2 rounded-lg border border-neutral-300 bg-neutral-0 px-3 py-2 text-left text-ink transition-all duration-200 focus:outline-none focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
            :class="open && 'border-ink ring-1 ring-ink'">
        <span class="truncate" :class="value === '' && 'text-neutral-500'" x-text="text || @js($placeholder ?? '')">{{ collect($options)->get($current, $placeholder) }}</span>
        <svg class="size-4 shrink-0 transition-transform duration-200" :class="open && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
    </button>

    @if ($name !== null)
        <input type="hidden" name="{{ $name }}" value="{{ $current }}" :value="value">
    @endif

    <ul x-show="open" style="display: none" role="listbox" aria-labelledby="{{ $id }}_label"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
        class="absolute left-0 right-0 top-full z-30 mt-2 flex max-h-64 origin-top flex-col overflow-y-auto rounded-2xl bg-neutral-50 p-2 shadow-elevation-3">
        <template x-for="option in options" :key="option[0]">
            <li>
                <button type="button" role="option" :aria-selected="value === option[0]" x-on:click="value = option[0]; open = false; $dispatch('change')"
                        class="flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2 text-left transition-colors duration-150"
                        :class="value === option[0] ? 'bg-neutral-100 font-semibold text-ink-surface' : 'text-ink hover:bg-neutral-100'">
                    <span x-text="option[1]"></span>
                    <svg x-show="value === option[0]" class="size-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </li>
        </template>
    </ul>

    @if ($key !== null)
        <p data-error-for="{{ $key }}" class="text-sm text-red-700 empty:hidden">{{ $fresh ? '' : $errors->first($key) }}</p>
    @endif
</div>
