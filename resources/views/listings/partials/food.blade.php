<section class="flex w-full flex-col items-start gap-6">
    <h2 class="text-2xl font-medium text-ink-surface leading-[normal]">{{ __('listings.food_title') }}</h2>

    @if ($listing['food'])
        <div class="flex w-full items-start gap-6 rounded-xl bg-neutral-50 p-6 shadow-elevation-3 sm:max-w-[480px]">
            <span class="flex size-[19.33px] shrink-0 items-center justify-center pt-1">
                <img src="{{ asset('images/icons/food.svg') }}" alt="" class="max-w-none">
            </span>
            <div class="flex min-w-0 flex-col gap-2">
                <p class="text-lg font-medium text-ink-surface leading-[normal]">{{ $listing['food']['description'] }}</p>
                <p class="text-base text-ink leading-[normal]">
                    {{ __('listings.food_price_prefix') }}
                    <x-money :cents="$listing['food']['price_cents']" class="font-medium text-ink-surface" />
                    {{ __('listings.food_price_suffix') }}
                </p>
                <p class="text-base text-neutral-600 leading-[normal]">
                    {{ __('listings.food_compatible_with') }}
                    {{ collect($listing['food']['compatible'])->map(fn ($combination) => __("listings.species.{$combination['species']}").' '.mb_strtolower(__("listings.sizes.{$combination['size']}")))->join(', ') }}
                </p>
            </div>
        </div>
    @else
        <p class="text-lg text-ink leading-[normal]">{{ __('listings.food_not_offered') }}</p>
    @endif
</section>
