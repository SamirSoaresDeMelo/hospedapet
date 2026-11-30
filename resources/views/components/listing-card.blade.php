{{--
    A listing in a showcase or in the search results (Figma "Card"). Expects the listing with its
    photos and rates loaded and, for the reputation, reviews_count and reviews_avg_rating.
    Only the neighborhood and the city are public (RN-22); the price includes the fee (RN-07).
--}}
@props(['listing', 'query' => []])

@php
    $cover = $listing->photos->first();
    $cheapest = $listing->rates->min('daily_rate_cents');
    $reviews = (int) ($listing->reviews_count ?? 0);
    $rating = $reviews > 0 ? number_format(round($listing->reviews_avg_rating, 1), 1, ',', '') : __('listings.new');
@endphp

<a href="{{ route('listings.show', ['listing' => $listing, ...$query]) }}" {{ $attributes->merge(['class' => 'group flex min-w-0 flex-col gap-2 rounded-xl transition-transform duration-300 ease-out hover:-translate-y-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink']) }}>
    <div class="aspect-[291/285] overflow-hidden rounded-xl bg-neutral-500">
        @if ($cover)
            <img src="{{ $cover->url() }}" alt="" class="size-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
        @endif
    </div>

    <div class="flex flex-col gap-0.5 text-sm leading-[normal]">
        <div class="flex items-start justify-between gap-2">
            <p class="font-semibold text-ink-surface">{{ $listing->city }}, {{ $listing->state }}</p>
            <p class="flex shrink-0 items-center gap-1 font-medium text-ink-surface">
                <img src="{{ asset('images/icons/star-sm.svg') }}" alt="" class="size-3.5">
                {{ $rating }}
                @if ($reviews > 0)
                    <span class="font-normal text-neutral-600">({{ $reviews }})</span>
                @endif
            </p>
        </div>
        <p class="text-neutral-600">{{ $listing->neighborhood }}</p>
        <h3 class="break-words text-ink">{{ $listing->title }}</h3>
        @if ($cheapest !== null)
            <p class="pt-1 text-ink">
                <x-money :cents="\App\Support\Money::withServiceFee($cheapest)" class="font-semibold text-ink-surface" />
                {{ __('listings.per_night') }}
            </p>
        @endif
        {{ $slot }}
    </div>
</a>
