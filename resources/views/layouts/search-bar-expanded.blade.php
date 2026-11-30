{{--
    Expanded state of the header search bar (Figma "Search"), with the panels of Onde, Quando and
    Quem. The row opens with a height animation (grid rows 0fr → 1fr), so the header grows smoothly.
--}}
@php
    $segment = 'group relative flex min-w-0 flex-1 flex-col items-start rounded-full px-6 py-2.5 text-left transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink';
    $panelBox = 'absolute top-3 z-50 rounded-[30px] bg-neutral-50 p-4 shadow-elevation-3';
@endphp

<div class="grid transition-[grid-template-rows] duration-300 ease-out" style="grid-template-rows: 0fr" x-bind:style="{ gridTemplateRows: expanded ? '1fr' : '0fr' }">
    <div class="overflow-hidden">
        <form method="GET" action="{{ route('listings.search') }}" role="search" aria-label="{{ __('search.bar.label') }}"
              class="mx-auto flex w-full max-w-[720px] flex-col gap-1 px-4 pb-5 pt-1 transition-opacity duration-300 md:flex-row md:items-center md:gap-0"
              :class="expanded ? 'opacity-100' : 'opacity-0'">
            {{-- On the search page, a new search keeps the other filters. --}}
            @foreach ($searchKept as $name => $value)
                @if (is_scalar($value))
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="city" :value="city" value="{{ $searchCity }}">
            <input type="hidden" name="starts_at" :value="moment(checkIn)" value="{{ $searchCheckIn ? $searchCheckIn.'T12:00' : '' }}">
            <input type="hidden" name="ends_at" :value="moment(checkOut)" value="{{ $searchCheckOut ? $searchCheckOut.'T12:00' : '' }}">
            <input type="hidden" name="species" :value="species" value="{{ $searchSpeciesValue }}">

            <div class="flex w-full flex-col rounded-[30px] border border-neutral-200 bg-neutral-100 p-1 shadow-elevation-3 md:flex-row md:items-center md:rounded-full">
                @foreach (['where' => 'cityLabel', 'when' => 'periodLabel', 'who' => 'speciesLabel'] as $name => $value)
                    @if (! $loop->first)
                        <span class="hidden h-8 w-px bg-neutral-300 md:block" aria-hidden="true"></span>
                    @endif
                    <button type="button" x-on:click="panel = @js($name)" class="{{ $segment }}" :class="panel === @js($name) ? 'bg-neutral-50 shadow-elevation-3' : 'hover:bg-neutral-200/70'">
                        <span class="text-xs font-semibold text-ink-surface">{{ __("search.bar.{$name}") }}</span>
                        <span class="w-full truncate text-sm" :class="{{ $value }} ? 'text-ink' : 'text-neutral-500'" x-text="{{ $value }} || @js(__("search.bar.{$name}_placeholder"))">{{ __("search.bar.{$name}_placeholder") }}</span>
                        <span x-show="{{ $value }}" x-transition.opacity x-on:click.stop="{{ ['where' => "city = ''", 'when' => 'clear()', 'who' => "species = ''"][$name] }}"
                              class="absolute right-3 top-1/2 flex size-6 -translate-y-1/2 items-center justify-center rounded-full text-ink hover:bg-neutral-200" role="button" aria-label="{{ __('search.bar.clear', ['field' => __("search.bar.{$name}")]) }}" style="display: none">
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                        </span>
                    </button>
                @endforeach

                <button type="submit" class="m-1 flex h-12 items-center justify-center gap-2 rounded-full bg-primary px-4 font-semibold text-neutral-0 transition-all duration-200 hover:bg-primary/90 hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-ink md:w-12 md:px-0">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
                    <span class="md:sr-only">{{ __('search.submit') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Panels, below the header and outside the clipped row. --}}
<div class="pointer-events-none absolute left-1/2 top-full z-50 w-full max-w-[720px] -translate-x-1/2 px-4">
    {{-- Onde: the cities with listings (Figma "List of locations"). --}}
    <div x-show="panel === 'where'" style="display: none" class="{{ $panelBox }} pointer-events-auto left-4 right-4 sm:right-auto sm:w-[22rem]"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-2 scale-95">
        <ul class="flex max-h-80 flex-col gap-1 overflow-y-auto" role="listbox" aria-label="{{ __('search.bar.where') }}">
            <li>
                <button type="button" x-on:click="chooseCity('')" class="flex w-full items-center gap-4 rounded-2xl p-2 text-left transition-colors duration-150 hover:bg-neutral-100" :class="city === '' && 'bg-neutral-100'">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-neutral-100 text-ink">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18" /></svg>
                    </span>
                    <span class="text-sm font-medium text-ink">{{ __('search.bar.anywhere') }}</span>
                </button>
            </li>
            @forelse ($searchCities as $option)
                <li>
                    <button type="button" x-on:click="chooseCity(@js($option['city']))" class="flex w-full items-center gap-4 rounded-2xl p-2 text-left transition-colors duration-150 hover:bg-neutral-100" :class="city === @js($option['city']) && 'bg-neutral-100'">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-neutral-100 text-ink">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z" stroke-linejoin="round" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                        </span>
                        <span class="text-sm text-ink"><span class="font-semibold">{{ $option['city'] }}</span>, {{ $option['state'] }}</span>
                    </button>
                </li>
            @empty
                <li class="p-2 text-sm text-neutral-600">{{ __('search.bar.no_cities') }}</li>
            @endforelse
        </ul>
    </div>

    {{-- Quando: two months of the range calendar (Figma "Search date"). --}}
    <div x-show="panel === 'when'" style="display: none" class="{{ $panelBox }} pointer-events-auto left-4 right-4"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-2">
        <div class="grid gap-6 sm:grid-cols-2">
            <template x-for="(month, monthIndex) in months" :key="month.key">
                <div class="flex flex-col gap-2" :class="monthIndex === 1 && 'hidden sm:flex'">
                    <div class="flex items-center justify-between">
                        <button type="button" class="flex size-7 items-center justify-center rounded-full hover:bg-neutral-200" :class="monthIndex === 0 || 'sm:invisible'" x-on:click="previousMonth" aria-label="{{ __('listings.previous_month') }}">
                            <img src="{{ asset('images/icons/chevron-left.svg') }}" alt="" class="size-5">
                        </button>
                        <h3 class="text-sm font-semibold text-ink-surface" x-text="month.title"></h3>
                        <button type="button" class="flex size-7 items-center justify-center rounded-full hover:bg-neutral-200" :class="monthIndex === 1 || 'sm:invisible'" x-on:click="nextMonth" aria-label="{{ __('listings.next_month') }}">
                            <img src="{{ asset('images/icons/chevron-right.svg') }}" alt="" class="size-5">
                        </button>
                    </div>
                    <div class="grid grid-cols-7 text-center text-xs font-semibold">
                        @foreach (__('listings.weekdays_short') as $weekday)
                            <span class="flex h-9 items-center justify-center text-neutral-500">{{ $weekday }}</span>
                        @endforeach
                        <template x-for="day in month.days" :key="day.iso">
                            <button type="button" class="flex h-9 items-center justify-center transition-colors duration-150 disabled:cursor-default"
                                    :class="{ 'bg-neutral-200': isBetween(day) }" :disabled="! isSelectable(day)" x-on:click="chooseDay(day)">
                                <span class="flex size-9 items-center justify-center rounded-full transition-colors duration-150"
                                      :class="{ 'bg-ink-surface text-neutral-50': isEdge(day), 'text-neutral-300': ! isEdge(day) && ! isSelectable(day), 'text-ink hover:ring-1 hover:ring-inset hover:ring-ink': ! isEdge(day) && isSelectable(day), 'invisible': ! day.inMonth }"
                                      x-text="day.day"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Quem: the kind of pet (Figma "Search pets"). --}}
    <div x-show="panel === 'who'" style="display: none" class="{{ $panelBox }} pointer-events-auto left-4 right-4 sm:left-auto sm:w-72"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-2 scale-95">
        <ul class="flex flex-col divide-y divide-neutral-200" role="listbox" aria-label="{{ __('search.bar.who') }}">
            @foreach (['' => __('search.bar.any_pet')] + $searchSpecies as $value => $label)
                <li>
                    <button type="button" x-on:click="chooseSpecies(@js((string) $value))" class="flex w-full items-center justify-between gap-3 px-2 py-3 text-left text-base text-ink transition-colors duration-150 hover:text-primary">
                        {{ $label }}
                        <svg x-show="species === @js((string) $value)" x-transition.opacity class="size-5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</div>
