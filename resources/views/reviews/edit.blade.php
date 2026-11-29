@php
    $current = (int) old('rating', $review?->rating ?? 0);
@endphp

<x-page :title="__('reviews.title', ['name' => $booking->host->name])" width="max-w-2xl">
    <p class="-mt-4 text-neutral-600">{{ __('reviews.intro', ['name' => $booking->host->name]) }}</p>

    <x-card>
        <form method="POST" action="{{ route('bookings.review.update', $booking) }}" class="flex flex-col gap-6" x-data="{ rating: {{ $current }} }">
            @csrf
            @method('PUT')

            <fieldset class="flex flex-col gap-2">
                <legend class="text-lg font-semibold text-ink-surface">{{ __('reviews.rating') }}</legend>
                <div class="flex gap-2" role="radiogroup">
                    @foreach (range(1, 5) as $star)
                        <label class="cursor-pointer">
                            <input type="radio" name="rating" value="{{ $star }}" class="sr-only" x-model.number="rating" @checked($current === $star)>
                            <span class="sr-only">{{ trans_choice('reviews.stars', $star) }}</span>
                            <svg aria-hidden="true" viewBox="0 0 24 24" class="size-10 transition" :class="rating >= {{ $star }} ? 'fill-honey text-honey' : 'fill-transparent text-neutral-500'" stroke="currentColor" stroke-width="1.5">
                                <path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9L12 3.5z" stroke-linejoin="round" />
                            </svg>
                        </label>
                    @endforeach
                </div>
                @error('rating')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <x-field type="textarea" name="comment" :label="__('reviews.comment')" :value="$review?->comment" :maxlength="config('hospedapet.review_comment_max')" :placeholder="__('reviews.comment_placeholder')" />

            <p class="text-sm text-neutral-600">{{ __('reviews.public_note') }}</p>

            <div class="flex flex-wrap items-center justify-end gap-4">
                <a href="{{ route('bookings.show', $booking) }}" class="underline">{{ __('bookings.back') }}</a>
                <x-button type="submit" class="px-8">{{ __('reviews.submit') }}</x-button>
            </div>
        </form>
    </x-card>
</x-page>
