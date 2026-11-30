{{--
    A filter of the search (Figma "Filter buttons"): a pill that opens its panel below, with the
    chevron turning and the panel sliding in. An active filter is highlighted.
--}}
@props(['label', 'active' => false, 'align' => 'left', 'width' => 'w-72'])

<div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <button type="button" x-on:click="open = ! open" :aria-expanded="open"
            @class([
                'flex items-center gap-1.5 whitespace-nowrap rounded-full border px-4 py-1.5 text-sm transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink',
                'border-ink bg-primary-light font-semibold text-ink-surface shadow-sm' => $active,
                'border-neutral-300 bg-neutral-50 text-ink hover:border-ink' => ! $active,
            ])
            :class="open && 'border-ink shadow-elevation-3'">
        {{ $label }}
        <svg class="size-3.5 transition-transform duration-200" :class="open && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
    </button>

    <div x-show="open" style="display: none"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
         @class([
             'absolute top-full z-30 mt-2 max-w-[calc(100vw-2rem)] origin-top rounded-[24px] bg-neutral-50 p-5 shadow-elevation-3',
             $width,
             'left-0' => $align === 'left',
             'right-0' => $align === 'right',
         ])>
        {{ $slot }}
    </div>
</div>
