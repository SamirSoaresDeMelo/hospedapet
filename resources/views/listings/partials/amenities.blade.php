<section class="flex w-full flex-col items-start gap-[31px] sm:w-[355px]">
    <h2 class="text-2xl font-medium text-ink-surface leading-[normal]">{{ __('listings.amenities_title') }}</h2>

    <ul class="flex flex-col gap-[27px]">
        @foreach ($listing['amenities'] as $amenity)
            <li class="flex items-center gap-6 text-lg text-ink leading-[normal]">
                <span class="flex size-[19.33px] shrink-0 items-center justify-center">
                    <img src="{{ asset("images/icons/{$amenity['icon']}.svg") }}" alt="" class="max-w-none">
                </span>
                {{ $amenity['label'] }}
            </li>
        @endforeach
    </ul>

    <x-button variant="tertiary" class="w-full">{{ __('listings.show_all_amenities') }}</x-button>
</section>
