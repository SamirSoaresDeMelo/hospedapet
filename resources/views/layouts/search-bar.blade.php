{{--
    The search bar of the header (Figma "Search Bar"). Compact it shows the search; clicked it
    expands the header with a panel for each field; clicking outside, leaving it with the keyboard
    or pressing Esc shrinks it again. Expects to be inside the dateRangePicker scope of the header.
--}}
{{-- Compact state (Figma "Search Results"): what is being searched. --}}
<div class="absolute left-1/2 top-6 hidden -translate-x-1/2 lg:block"
     x-show="! expanded"
     x-transition:enter="transition ease-out duration-200 delay-100" x-transition:enter-start="opacity-0 scale-90" x-transition:enter-end="opacity-100 scale-100"
     x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-90">
    <div class="flex items-center rounded-full border border-neutral-200 bg-neutral-50 py-1.5 pl-2 pr-1.5 shadow-elevation-3 transition-shadow duration-200 hover:shadow-lg">
        <button type="button" x-on:click="open('where')" class="max-w-[10rem] truncate rounded-full px-3 py-1 text-sm font-semibold text-ink" x-text="cityLabel || @js(__('search.bar.where_short'))">{{ $searchCity ?: __('search.bar.where_short') }}</button>
        <span class="h-6 w-px bg-neutral-300" aria-hidden="true"></span>
        <button type="button" x-on:click="open('when')" class="whitespace-nowrap rounded-full px-3 py-1 text-sm font-semibold text-ink" x-text="periodLabel || @js(__('search.bar.when_short'))">{{ __('search.bar.when_short') }}</button>
        <span class="h-6 w-px bg-neutral-300" aria-hidden="true"></span>
        <button type="button" x-on:click="open('who')" class="whitespace-nowrap rounded-full px-3 py-1 text-sm text-neutral-600" :class="species && 'font-semibold text-ink'" x-text="speciesLabel || @js(__('search.bar.who_short'))">{{ __('search.bar.who_short') }}</button>
        <button type="button" x-on:click="open('where')" class="ml-1 flex size-8 items-center justify-center rounded-full bg-primary text-neutral-0 transition-transform duration-200 hover:scale-105" aria-label="{{ __('search.bar.open') }}">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
        </button>
    </div>
</div>

{{-- Small screens: a button that expands the bar. --}}
<button type="button" x-on:click="open('where')" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-neutral-0 lg:hidden" aria-label="{{ __('search.bar.open') }}">
    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
</button>
