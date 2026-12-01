{{--
    The days of a dateRangePicker scope (Figma "Search date"): two months side by side, or one with
    single. $pick is the Alpine call made when a day is clicked.
--}}
@props(['pick' => 'select(day)', 'single' => false])

<div {{ $attributes->merge(['class' => $single ? 'grid' : 'grid gap-6 sm:grid-cols-2']) }}>
    <template x-for="(month, monthIndex) in months" :key="month.key">
        <div class="flex flex-col gap-2" :class="monthIndex === 1 && @js($single ? 'hidden' : 'hidden sm:flex')">
            <div class="flex items-center justify-between">
                <button type="button" class="flex size-7 items-center justify-center rounded-full transition-colors duration-150 hover:bg-neutral-200" @unless ($single) :class="monthIndex === 0 || 'sm:invisible'" @endunless x-on:click="previousMonth" aria-label="{{ __('listings.previous_month') }}">
                    <img src="{{ asset('images/icons/chevron-left.svg') }}" alt="" class="size-5">
                </button>
                <h3 class="text-sm font-semibold text-ink-surface" x-text="month.title"></h3>
                <button type="button" class="flex size-7 items-center justify-center rounded-full transition-colors duration-150 hover:bg-neutral-200" @unless ($single) :class="monthIndex === 1 || 'sm:invisible'" @endunless x-on:click="nextMonth" aria-label="{{ __('listings.next_month') }}">
                    <img src="{{ asset('images/icons/chevron-right.svg') }}" alt="" class="size-5">
                </button>
            </div>
            <div class="grid grid-cols-7 text-center text-xs font-semibold">
                @foreach (__('listings.weekdays_short') as $weekday)
                    <span class="flex h-9 items-center justify-center text-neutral-500">{{ $weekday }}</span>
                @endforeach
                <template x-for="day in month.days" :key="day.iso">
                    <button type="button" class="flex h-9 items-center justify-center transition-colors duration-150 disabled:cursor-default"
                            :class="{ 'bg-neutral-200': isBetween(day) }" :disabled="! isSelectable(day)" x-on:click="{{ $pick }}; $dispatch('change')">
                        <span class="flex size-9 items-center justify-center rounded-full transition-colors duration-150"
                              :class="{ 'bg-ink-surface text-neutral-50': isEdge(day), 'text-neutral-300': ! isEdge(day) && ! isSelectable(day), 'line-through': ! isEdge(day) && ! isSelectable(day) && isBlocked(day) && ! isPast(day), 'text-ink hover:ring-1 hover:ring-inset hover:ring-ink': ! isEdge(day) && isSelectable(day), 'invisible': ! day.inMonth }"
                              x-text="day.day"></span>
                    </button>
                </template>
            </div>
        </div>
    </template>
</div>
