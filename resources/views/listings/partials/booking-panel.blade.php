<div class="flex flex-col gap-[22px]">
    @if ($listing['is_rare_find'] ?? false)
        <div class="flex items-start gap-2 rounded-xl bg-neutral-50 p-6">
            <p class="min-w-0 flex-1 text-lg leading-[normal]">
                <span class="font-semibold text-ink-surface">{{ __('listings.rare_find_title') }}</span>
                <span class="text-ink">{{ __('listings.rare_find_body') }}</span>
            </p>
            <span class="flex h-[31px] w-[34px] shrink-0 items-center justify-center">
                <img src="{{ asset('images/icons/diamond.svg') }}" alt="" class="max-w-none">
            </span>
        </div>
    @endif

    <div class="flex flex-col gap-6 rounded-[30px] bg-neutral-50 px-6 py-[29px] shadow-elevation-3">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
            <p class="flex items-baseline gap-1 whitespace-nowrap">
                <span class="text-sm text-ink leading-[normal]">{{ __('listings.from_price') }}</span>
                <x-money :cents="collect($listing['daily_rates'])->min('price_cents')" class="text-xl font-semibold text-ink-surface leading-[normal]" />
                <span class="text-sm text-ink leading-[normal]">{{ __('listings.per_night') }}</span>
            </p>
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
            @if (! array_key_exists('book_url', $listing))
                <x-button class="w-full">{{ __('listings.book') }}</x-button>
            @elseif ($listing['book_url'] !== null)
                <a href="{{ $listing['book_url'] }}" class="inline-flex h-[47px] w-full items-center justify-center rounded-lg bg-primary font-body text-lg font-semibold text-neutral-0 hover:bg-primary/90">{{ __('listings.book') }}</a>
            @else
                <p class="text-center text-base text-ink">{{ __('listings.own_listing') }}</p>
            @endif
            <p class="text-center text-[15px] text-neutral-600 leading-[normal]">{{ __('listings.not_charged_yet') }}</p>
        </div>
    </div>
</div>
