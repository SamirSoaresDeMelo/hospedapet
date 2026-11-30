@php
    $nightly = collect($listing['daily_rates'])->min('price_cents');
@endphp

{{-- Inside the calendar scope of listings/show: nights, checkIn, checkOut and moment(). --}}
<div class="flex flex-col gap-[22px]" x-data="{ nightly: {{ (int) $nightly }}, money: (cents) => (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }) }">
    <div class="flex flex-col gap-6 rounded-[30px] bg-neutral-50 px-6 py-[29px] shadow-elevation-3">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
            {{-- RN-06 and RN-07: from the cheapest rate, with the fee; the pets and the food make the final price. --}}
            <div class="relative min-h-[3rem]">
                <p class="flex items-baseline gap-1 whitespace-nowrap" x-show="nights === 0"
                   x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
                    <span class="text-sm text-ink leading-[normal]">{{ __('listings.from_price') }}</span>
                    <x-money :cents="$nightly" class="text-xl font-semibold text-ink-surface leading-[normal]" />
                    <span class="text-sm text-ink leading-[normal]">{{ __('listings.per_night') }}</span>
                </p>
                <div class="flex flex-col gap-0.5" x-show="nights > 0" style="display: none"
                     x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
                    <p class="flex items-baseline gap-1 whitespace-nowrap">
                        <span class="text-sm text-ink leading-[normal]">{{ __('listings.from_price') }}</span>
                        <span class="text-xl font-semibold text-ink-surface leading-[normal]" x-text="money(nightly * nights)"></span>
                        <span class="text-sm text-ink leading-[normal]">{{ __('listings.total') }}</span>
                    </p>
                    <p class="text-sm text-neutral-600" x-text="`${money(nightly)} × ${nights} ${nights === 1 ? @js(__('listings.night')) : @js(__('listings.nights'))}`"></p>
                </div>
            </div>
            <p class="flex items-center gap-1 whitespace-nowrap text-sm leading-[normal]">
                <span class="flex items-center gap-1 font-semibold text-ink-surface">
                    <span class="flex size-4 justify-center">
                        <img src="{{ asset('images/icons/star-sm.svg') }}" alt="">
                    </span>
                    {{ $ratingLabel }}
                </span>
                @if ($hasReviews)
                    <img src="{{ asset('images/icons/dot-sm.svg') }}" alt="" class="size-0.5">
                    <span class="text-neutral-600">{{ __('listings.reviews_count', ['count' => $listing['reviews_count']]) }}</span>
                @endif
            </p>
        </div>

        <div class="flex flex-col items-center gap-4">
            {{-- RN-01: the host sees a note instead of the button. --}}
            @if ($listing['book_url'] !== null)
                <a href="{{ $listing['book_url'] }}"
                   :href="checkIn && checkOut ? @js($listing['book_url']) + '?' + new URLSearchParams({ starts_at: moment(checkIn), ends_at: moment(checkOut) }) : @js($listing['book_url'])"
                   class="inline-flex h-[47px] w-full items-center justify-center rounded-lg bg-primary font-body text-lg font-semibold text-neutral-0 hover:bg-primary/90">{{ __('listings.book') }}</a>
            @else
                <p class="text-center text-base text-ink">{{ __('listings.own_listing') }}</p>
            @endif
            <p class="text-center text-[15px] text-neutral-600 leading-[normal]">{{ __('listings.not_charged_yet') }}</p>
        </div>
    </div>
</div>
