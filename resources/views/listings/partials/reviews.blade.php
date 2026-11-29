<section class="flex flex-col gap-8">
    <h2 class="flex items-center gap-2.5 text-2xl font-medium text-ink-surface leading-[normal]">
        <span class="flex items-center gap-2">
            <span class="flex size-6 shrink-0 justify-center">
                <img src="{{ asset('images/icons/star.svg') }}" alt="">
            </span>
            {{ $ratingLabel }}
        </span>
        @if ($hasReviews)
            <img src="{{ asset('images/icons/dot.svg') }}" alt="" class="size-1.5">
            <span>{{ __('listings.reviews_count', ['count' => $listing['reviews_count']]) }}</span>
        @endif
    </h2>

    @if ($hasReviews)
        <dl class="flex flex-col gap-2 font-sf text-ink">
            @foreach ($listing['rating_breakdown'] ?? [] as $category => $score)
                <div class="flex items-center">
                    <dt class="w-[174px] text-sm leading-[normal]">{{ __("listings.rating_categories.{$category}") }}</dt>
                    <dd class="flex items-center gap-3">
                        <span class="relative h-1 w-[104px] rounded bg-neutral-200">
                            <span class="absolute inset-y-0 left-0 rounded bg-ink" style="width: {{ $score / 5 * 100 }}%"></span>
                        </span>
                        <span class="text-xs font-medium leading-[26px]">{{ number_format($score, 1, ',', '') }}</span>
                    </dd>
                </div>
            @endforeach
        </dl>

        {{-- Reviews arrive already sorted newest first (RF-13); the view keeps that order. --}}
        <div class="grid gap-y-[39px] md:grid-cols-2 md:gap-x-[61px]">
            @foreach ($listing['reviews'] as $review)
                <article class="flex flex-col items-start gap-3" x-data="{ expanded: false }">
                    <div class="flex w-full items-center gap-3">
                        <img src="{{ asset('images/placeholders/avatar-40.svg') }}" alt="" class="size-10 shrink-0">
                        <div class="flex min-w-0 flex-1 flex-col font-sf">
                            <h3 class="text-base font-semibold text-ink-surface leading-[normal]">{{ $review['author'] }}</h3>
                            <p class="text-sm text-neutral-500 leading-[normal]">
                                <time datetime="{{ $review['date'] }}">{{ \Illuminate\Support\Carbon::parse($review['date'])->format('d/m/Y') }}</time>
                            </p>
                        </div>
                    </div>
                    @isset($review['rating'])
                        <p class="text-sm text-honey" aria-label="{{ trans_choice('reviews.stars', $review['rating']) }}">{{ str_repeat('★', $review['rating']) }}{{ str_repeat('☆', 5 - $review['rating']) }}</p>
                    @endisset
                    @if (filled($review['body']))
                    <p class="font-sf text-sm text-ink leading-[normal]" :class="expanded || 'line-clamp-3'">{{ $review['body'] }}</p>
                    <button type="button" class="text-sm font-medium text-ink-surface hover:underline leading-[normal]" @click="expanded = ! expanded" x-text="expanded ? @js(__('listings.show_less')) : @js(__('listings.show_more'))">
                        {{ __('listings.show_more') }}
                    </button>
                    @endif
                </article>
            @endforeach

            @if ($listing['reviews_count'] > count($listing['reviews']))
                <x-button variant="tertiary" class="justify-self-start">
                    {{ __('listings.show_all_reviews', ['count' => $listing['reviews_count']]) }}
                </x-button>
            @endif
        </div>
    @else
        <p class="text-lg text-ink leading-[normal]">{{ __('listings.no_reviews_yet') }}</p>
    @endif
</section>
