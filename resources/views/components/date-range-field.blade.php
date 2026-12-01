{{--
    The period of a stay: the days in a calendar dropdown (as in the search bar) and the check in and
    check out times in dropdown selects. Sends $start and $end as "2026-12-05T14:00". $blocked lists the
    nights the listing cannot take (CapacityService::unavailableNights), disabled in the calendar.
--}}
@props(['start', 'end', 'label', 'startValue' => null, 'endValue' => null, 'blocked' => []])

@php
    use App\Support\LocalDateTime;

    $startValue = old($start, $startValue);
    $endValue = old($end, $endValue);
    $checkIn = LocalDateTime::day($startValue);
    $checkOut = LocalDateTime::day($endValue);
    $times = collect(range(6, 22))->mapWithKeys(fn (int $hour) => [sprintf('%02d:00', $hour) => sprintf('%02d:00', $hour)])
        ->put(LocalDateTime::time($startValue) ?? '12:00', LocalDateTime::time($startValue) ?? '12:00')
        ->put(LocalDateTime::time($endValue) ?? '12:00', LocalDateTime::time($endValue) ?? '12:00')
        ->sortKeys()
        ->all();
@endphp

<div class="flex flex-col gap-4"
     x-data="dateRangePicker(@js(['month' => $checkIn ? substr($checkIn, 0, 7) : now()->format('Y-m'), 'checkIn' => $checkIn, 'checkOut' => $checkOut, 'minDate' => now()->toDateString(), 'blocked' => $blocked]))">
    <div class="flex flex-col gap-4" x-data="{ open: false, startTime: @js(LocalDateTime::time($startValue) ?? '12:00'), endTime: @js(LocalDateTime::time($endValue) ?? '12:00') }">
        <input type="hidden" name="{{ $start }}" value="{{ $startValue }}" :value="moment(checkIn, startTime)">
        <input type="hidden" name="{{ $end }}" value="{{ $endValue }}" :value="moment(checkOut, endTime)">

        <div class="relative flex flex-col gap-1" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
            <span class="text-sm font-medium text-ink-surface">{{ $label }}</span>
            <button type="button" x-on:click="open = ! open" :aria-expanded="open"
                    class="flex w-full items-center justify-between gap-3 rounded-lg border border-neutral-300 bg-neutral-0 px-3 py-2 text-left text-ink transition-all duration-200 focus:outline-none focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                    :class="open && 'border-ink ring-1 ring-ink'">
                <span class="flex items-center gap-2">
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" stroke-linecap="round" /></svg>
                    <span :class="checkIn || 'text-neutral-500'" x-text="checkIn ? formatDate(checkIn) + ' → ' + (checkOut ? formatDate(checkOut) : @js(__('bookings.request.choose_check_out'))) : @js(__('bookings.request.choose_dates'))">
                        {{ $checkIn && $checkOut ? \Illuminate\Support\Carbon::parse($checkIn)->format('d/m/Y').' → '.\Illuminate\Support\Carbon::parse($checkOut)->format('d/m/Y') : __('bookings.request.choose_dates') }}
                    </span>
                </span>
                <span class="whitespace-nowrap text-sm text-neutral-600" x-show="nights > 0" x-transition.opacity x-text="nights === 1 ? @js(trans_choice('bookings.request.nights', 1)) : @js(trans_choice('bookings.request.nights', 2, ['count' => '__'])).replace('__', nights)"></span>
            </button>

            <div x-show="open" style="display: none"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
                 class="absolute left-0 top-full z-30 mt-2 w-full origin-top rounded-[24px] bg-neutral-50 p-4 shadow-elevation-3 sm:w-[40rem] sm:max-w-[calc(100vw-4rem)]">
                <x-calendar pick="select(day); if (checkIn && checkOut) open = false" />
                <div class="mt-3 flex items-center justify-between border-t border-neutral-200 pt-3 text-sm">
                    <span class="text-neutral-600" x-text="checkIn && ! checkOut ? @js(__('listings.select_check_out')) : @js(__('listings.select_check_in'))"></span>
                    <button type="button" x-on:click="clear(); $dispatch('change')" class="font-semibold text-ink-surface underline">{{ __('listings.clear_dates') }}</button>
                </div>
            </div>

            <p data-error-for="{{ $start }}" class="text-sm text-red-700 empty:hidden">@error($start){{ $message }}@enderror</p>
            <p data-error-for="{{ $end }}" class="text-sm text-red-700 empty:hidden">@error($end){{ $message }}@enderror</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-select-field :label="__('bookings.request.check_in_time')" :options="$times" x-model="startTime" />
            <x-select-field :label="__('bookings.request.check_out_time')" :options="$times" x-model="endTime" />
        </div>
    </div>
</div>
