@php
    $photos = $listing->photos;
    $maximum = config('hospedapet.listing_photos_max');
    $maxKilobytes = config('hospedapet.photo_max_kilobytes');
    $ids = $photos->pluck('id')->all();

    // Each move button sends the whole order with the photo swapped with its neighbor.
    $orderWithSwap = function (int $from, int $to) use ($ids): array {
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

        return $ids;
    };
@endphp

<x-card>
    <section class="flex flex-col gap-4" aria-labelledby="photos-title">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="photos-title" class="text-lg font-semibold text-ink-surface">{{ __('listings.photo_manager.title') }}</h2>
            <p class="text-sm font-medium text-neutral-600">{{ __('listings.photo_manager.counter', ['count' => $photos->count(), 'max' => $maximum]) }}</p>
        </div>
        <p class="text-sm text-neutral-600">{{ __('listings.photo_manager.hint', ['max' => $maximum]) }}</p>

        @error('photos')
            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        @if ($photos->isNotEmpty())
            <ol class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                @foreach ($photos as $index => $photo)
                    <li class="flex flex-col gap-2">
                        <div class="relative">
                            <img src="{{ $photo->url() }}" alt="{{ __('listings.photo', ['number' => $index + 1]) }}" class="aspect-[4/3] w-full rounded-lg object-cover">
                            @if ($index === 0)
                                <span class="absolute left-2 top-2 rounded-full bg-secondary px-2.5 py-0.5 text-xs font-semibold text-neutral-0">{{ __('listings.photo_manager.cover') }}</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                            @foreach ([[-1, 'move_up'], [1, 'move_down']] as [$step, $label])
                                @if (isset($ids[$index + $step]))
                                    <form method="POST" action="{{ route('listings.photos.reorder', $listing) }}">
                                        @csrf
                                        @method('PUT')
                                        @foreach ($orderWithSwap($index, $index + $step) as $id)
                                            <input type="hidden" name="photos[]" value="{{ $id }}">
                                        @endforeach
                                        <button type="submit" class="text-ink-surface underline" aria-label="{{ __("listings.photo_manager.{$label}_label", ['number' => $index + 1]) }}">{{ __("listings.photo_manager.{$label}") }}</button>
                                    </form>
                                @endif
                            @endforeach

                            <form method="POST" action="{{ route('listings.photos.destroy', [$listing, $photo]) }}" class="ml-auto">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-700 underline" aria-label="{{ __('listings.photo_manager.remove_label', ['number' => $index + 1]) }}">{{ __('listings.photo_manager.remove') }}</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($photos->count() < $maximum)
            {{-- The preview and the size warning only help the host; the server validates the file. --}}
            <form
                method="POST"
                action="{{ route('listings.photos.store', $listing) }}"
                enctype="multipart/form-data"
                class="flex flex-col gap-4 border-t border-neutral-200 pt-4"
                x-data="{
                    preview: null,
                    tooLarge: false,
                    pick(event) {
                        const file = event.target.files[0];
                        this.preview = file ? URL.createObjectURL(file) : null;
                        this.tooLarge = Boolean(file) && file.size > {{ $maxKilobytes * 1024 }};
                    },
                }"
            >
                @csrf
                <x-field name="photo" type="file" :label="__('listings.photo_manager.add', ['size' => intdiv($maxKilobytes, 1024)])" accept="image/jpeg,image/png,image/webp" required x-on:change="pick($event)" class="border-0 bg-transparent px-0 file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-neutral-200 file:px-4 file:py-2 file:font-semibold file:text-ink hover:file:bg-neutral-300" />

                <img x-show="preview" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" :src="preview" alt="{{ __('listings.photo_manager.preview') }}" class="aspect-[4/3] w-full max-w-xs rounded-lg object-cover" style="display: none">
                <p x-show="tooLarge" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" role="alert" class="text-sm text-red-700" style="display: none">{{ __('listings.photo_manager.too_large', ['size' => intdiv($maxKilobytes, 1024)]) }}</p>

                <x-button type="submit" variant="secondary" class="self-start px-8 disabled:cursor-not-allowed disabled:opacity-50" x-bind:disabled="tooLarge">{{ __('listings.photo_manager.upload') }}</x-button>
            </form>
        @else
            <p class="text-sm text-neutral-600">{{ __('listings.photo_manager.full') }}</p>
            @error('photo')
                <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        @endif
    </section>
</x-card>
