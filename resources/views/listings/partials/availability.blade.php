<section
    class="flex flex-col gap-8 lg:w-[670px]"
    x-data="dateRangePicker(@js([
        'month' => $listing['calendar']['month'],
        'checkIn' => $listing['calendar']['check_in'],
        'checkOut' => $listing['calendar']['check_out'],
        'minDate' => $listing['calendar']['min_date'],
        'labels' => [
            'nightsOne' => trans_choice('listings.nights_in', 1, ['count' => ':count', 'city' => $listing['city']]),
            'nightsMany' => trans_choice('listings.nights_in', 2, ['count' => ':count', 'city' => $listing['city']]),
            'selectCheckIn' => __('listings.select_check_in'),
            'selectCheckOut' => __('listings.select_check_out'),
            'addDatesHint' => __('listings.add_dates_hint'),
        ],
    ]))"
>
    <div class="flex flex-col">
        <h2 class="text-2xl font-medium text-ink-surface leading-[normal]" x-text="title"></h2>
        <p class="text-base text-ink leading-[normal]" x-text="subtitle"></p>
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <template x-for="(month, monthIndex) in months" :key="month.key">
            <div class="flex flex-col gap-2">
                <div class="flex items-center justify-between">
                    <button type="button" class="size-6" :class="monthIndex === 0 || 'invisible'" @click="previousMonth" aria-label="{{ __('listings.previous_month') }}">
                        <img src="{{ asset('images/icons/chevron-left.svg') }}" alt="" class="size-6">
                    </button>
                    <h3 class="text-center text-lg font-medium text-ink-surface leading-[normal]" x-text="month.title"></h3>
                    <button type="button" class="size-6" :class="monthIndex === 1 || 'invisible'" @click="nextMonth" aria-label="{{ __('listings.next_month') }}">
                        <img src="{{ asset('images/icons/chevron-right.svg') }}" alt="" class="size-6">
                    </button>
                </div>

                <div class="grid w-full max-w-[323px] grid-cols-7 font-inter text-xs font-semibold leading-4">
                    @foreach (__('listings.weekdays_short') as $weekday)
                        <span class="flex h-[46px] items-center justify-center p-1 text-neutral-500">{{ $weekday }}</span>
                    @endforeach

                    <template x-for="day in month.days" :key="day.iso">
                        <button
                            type="button"
                            class="relative flex h-[46px] items-center justify-center disabled:cursor-default"
                            :class="{
                                'bg-neutral-200': isBetween(day),
                                'bg-[linear-gradient(to_right,transparent_50%,theme(colors.neutral.200)_50%)]': checkOut && day.inMonth && day.iso === checkIn,
                                'bg-[linear-gradient(to_left,transparent_50%,theme(colors.neutral.200)_50%)]': day.inMonth && day.iso === checkOut,
                            }"
                            :disabled="! isSelectable(day)"
                            @click="select(day)"
                        >
                            <span
                                class="flex size-full items-center justify-center rounded-full"
                                :class="{
                                    'bg-ink-surface text-neutral-50': isEdge(day),
                                    'text-neutral-300': ! isEdge(day) && ! isSelectable(day),
                                    'text-ink hover:ring-1 hover:ring-inset hover:ring-ink': ! isEdge(day) && isSelectable(day),
                                }"
                                x-text="day.day"
                            ></span>
                            <img x-show="isPast(day)" src="{{ asset('images/icons/strike.svg') }}" alt="" class="absolute left-[19px] top-[23px] w-[9px]">
                        </button>
                    </template>
                </div>
            </div>
        </template>
    </div>

    <div class="flex items-center justify-between">
        <span title="{{ __('listings.keyboard_shortcuts') }}">
            <img src="{{ asset('images/icons/keyboard.svg') }}" alt="" class="size-6">
        </span>
        <button type="button" class="text-base text-ink-surface hover:underline leading-[normal]" @click="clear">{{ __('listings.clear_dates') }}</button>
    </div>
</section>
