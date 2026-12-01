@php
    $hasReviews = $listing['reviews_count'] > 0;
    $ratingLabel = $hasReviews ? number_format($listing['rating'], 1, ',', '') : __('listings.new');
@endphp

<x-site-layout :title="$listing['title']">
    <div class="mx-auto flex max-w-[1440px] flex-col gap-10 px-4 pb-16 pt-6 sm:px-10 xl:px-[100px]">
        @include('listings.partials.header')
        @include('listings.partials.gallery')

        {{-- The calendar and the booking panel share the chosen days: the price follows them and the request receives them. --}}
        <div class="flex flex-col gap-12 pb-10 lg:flex-row lg:items-start lg:justify-between lg:gap-10"
             x-data="dateRangePicker(@js([
                 'month' => $listing['calendar']['month'],
                 'checkIn' => $listing['calendar']['check_in'],
                 'checkOut' => $listing['calendar']['check_out'],
                 'minDate' => $listing['calendar']['min_date'],
                 'blocked' => $listing['calendar']['blocked'],
                 'labels' => [
                     'nightsOne' => trans_choice('listings.nights_in', 1, ['count' => ':count', 'city' => $listing['city']]),
                     'nightsMany' => trans_choice('listings.nights_in', 2, ['count' => ':count', 'city' => $listing['city']]),
                     'selectCheckIn' => __('listings.select_check_in'),
                     'selectCheckOut' => __('listings.select_check_out'),
                     'addDatesHint' => __('listings.add_dates_hint'),
                 ],
             ]))">
            <div class="flex min-w-0 flex-col gap-8 lg:w-[722px]">
                @include('listings.partials.overview')
                <x-divider />
                @include('listings.partials.pricing')
                <x-divider />
                @include('listings.partials.food')
                <x-divider />
                @include('listings.partials.availability')
            </div>

            <aside class="lg:sticky lg:top-6 lg:w-[373px] lg:shrink-0">
                @include('listings.partials.booking-panel')
            </aside>
        </div>

        <x-divider />
        @include('listings.partials.reviews')
        <x-divider />
        @include('listings.partials.host')
        <x-divider />
    </div>
</x-site-layout>
