{{--
    One day in a calendar dropdown and its time in a dropdown select. Sends $name as
    "2026-12-05T14:00".
--}}
@props(['name', 'label', 'value' => null, 'timeLabel'])

@php
    use App\Support\LocalDateTime;

    $key = str_replace(['[', ']'], ['.', ''], $name);
    $value = old($key, $value);
    $day = LocalDateTime::day($value);
    $time = LocalDateTime::time($value) ?? '10:00';
    $times = collect(range(6, 22))->mapWithKeys(fn (int $hour) => [sprintf('%02d:00', $hour) => sprintf('%02d:00', $hour)])->put($time, $time)->sortKeys()->all();
@endphp

<div class="grid gap-4 sm:grid-cols-2"
     x-data="dateRangePicker(@js(['month' => $day ? substr($day, 0, 7) : now()->format('Y-m'), 'checkIn' => $day, 'minDate' => now()->toDateString(), 'single' => true]))">
    <div class="contents" x-data="{ open: false, time: @js($time) }">
        <input type="hidden" name="{{ $name }}" value="{{ $value }}" :value="moment(checkIn, time)">

        <div class="relative flex flex-col gap-1" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
            <span class="text-sm font-medium text-ink-surface">{{ $label }}</span>
            <button type="button" x-on:click="open = ! open" :aria-expanded="open"
                    class="flex w-full items-center gap-2 rounded-lg border border-neutral-300 bg-neutral-0 px-3 py-2 text-left text-ink transition-all duration-200 focus:outline-none focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                    :class="open && 'border-ink ring-1 ring-ink'">
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" stroke-linecap="round" /></svg>
                <span :class="checkIn || 'text-neutral-500'" x-text="checkIn ? formatDate(checkIn) : @js(__('bookings.request.choose_date'))">
                    {{ $day ? \Illuminate\Support\Carbon::parse($day)->format('d/m/Y') : __('bookings.request.choose_date') }}
                </span>
            </button>

            <div x-show="open" style="display: none"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
                 class="absolute left-0 top-full z-30 mt-2 w-80 max-w-[calc(100vw-4rem)] origin-top rounded-[24px] bg-neutral-50 p-4 shadow-elevation-3">
                <x-calendar single pick="select(day); open = false" />
            </div>

            @error($key)
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <x-select-field :label="$timeLabel" :options="$times" x-model="time" />
    </div>
</div>
