<header class="flex flex-col gap-[3px]">
    <h1 class="font-display text-4xl font-bold text-ink-surface sm:text-5xl leading-[normal] sm:leading-[normal]">{{ $listing['title'] }}</h1>

    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-lg sm:text-2xl leading-[normal] sm:leading-[normal]">
        <span class="flex items-center gap-2 font-medium text-ink-surface">
            <span class="flex size-6 shrink-0 justify-center">
                <img src="{{ asset('images/icons/star.svg') }}" alt="">
            </span>
            {{ $ratingLabel }}
        </span>
        @if ($hasReviews)
            <img src="{{ asset('images/icons/dot.svg') }}" alt="" class="size-1.5">
            <span class="font-medium text-ink-surface">{{ __('listings.reviews_count', ['count' => $listing['reviews_count']]) }}</span>
        @endif
        @if ($listing['host']['is_superhost'] ?? false)
            <img src="{{ asset('images/icons/dot.svg') }}" alt="" class="size-1.5">
            <span class="text-neutral-600">{{ __('listings.superhost') }}</span>
        @endif
        <img src="{{ asset('images/icons/dot.svg') }}" alt="" class="size-1.5">
        <span class="text-neutral-600">{{ $listing['neighborhood'] }}, {{ $listing['city'] }}, {{ $listing['state'] }}</span>
    </div>
</header>
