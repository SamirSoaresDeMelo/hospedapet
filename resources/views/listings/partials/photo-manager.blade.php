@php
    $photos = $listing->photos;
    $maximum = config('hospedapet.listing_photos_max');
    $ids = $photos->pluck('id')->all();

    // Each move button sends the whole order with the photo swapped with its neighbor.
    $orderWithSwap = function (int $from, int $to) use ($ids): array {
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

        return $ids;
    };
@endphp

<x-card>
    <section class="flex flex-col gap-4" aria-labelledby="photos-title">
        <div>
            <h2 id="photos-title" class="text-lg font-semibold text-ink-surface">{{ __('listings.photo_manager.title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.photo_manager.hint', ['count' => $photos->count(), 'max' => $maximum]) }}</p>
        </div>

        @error('photos')
            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        @if ($photos->isNotEmpty())
            <ol class="grid gap-4 sm:grid-cols-2">
                @foreach ($photos as $index => $photo)
                    <li class="flex flex-col gap-2">
                        <img src="{{ $photo->url() }}" alt="{{ __('listings.photo', ['number' => $index + 1]) }}" class="aspect-[4/3] w-full rounded-lg object-cover">

                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            @if ($index === 0)
                                <span class="font-semibold text-secondary">{{ __('listings.photo_manager.cover') }}</span>
                            @endif

                            @foreach ([[-1, 'move_up'], [1, 'move_down']] as [$step, $label])
                                @if (isset($ids[$index + $step]))
                                    <form method="POST" action="{{ route('listings.photos.reorder', $listing) }}">
                                        @csrf
                                        @method('PUT')
                                        @foreach ($orderWithSwap($index, $index + $step) as $id)
                                            <input type="hidden" name="photos[]" value="{{ $id }}">
                                        @endforeach
                                        <button type="submit" class="underline">{{ __("listings.photo_manager.{$label}") }}</button>
                                    </form>
                                @endif
                            @endforeach

                            <form method="POST" action="{{ route('listings.photos.destroy', [$listing, $photo]) }}" class="ml-auto">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-700 underline">{{ __('listings.photo_manager.remove') }}</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($photos->count() < $maximum)
            <form method="POST" action="{{ route('listings.photos.store', $listing) }}" enctype="multipart/form-data" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                @csrf
                <div class="min-w-0 flex-1">
                    <x-field name="photo" type="file" :label="__('listings.photo_manager.add', ['size' => intdiv(config('hospedapet.photo_max_kilobytes'), 1024)])" accept="image/jpeg,image/png,image/webp" required />
                </div>
                <x-button type="submit" variant="secondary" class="px-8">{{ __('listings.photo_manager.upload') }}</x-button>
            </form>
        @else
            @error('photo')
                <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        @endif
    </section>
</x-card>
