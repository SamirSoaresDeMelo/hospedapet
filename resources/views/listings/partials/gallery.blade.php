@php
    $secondaryPhotoCorners = [1 => '', 2 => 'rounded-tr-xl', 3 => '', 4 => 'rounded-br-xl'];
@endphp

{{-- grid-rows-1 keeps the row at the gallery height; an auto row would grow to the photo size. --}}
<div class="grid h-64 grid-rows-1 gap-2 sm:h-[400px] md:grid-cols-[630fr_600fr]">
    <div class="overflow-hidden rounded-xl bg-neutral-600 md:rounded-r-none">
        @isset($listing['photos'][0])
            <img src="{{ $listing['photos'][0] }}" alt="{{ __('listings.photo', ['number' => 1]) }}" class="size-full object-cover">
        @endisset
    </div>

    <div class="hidden grid-cols-2 grid-rows-2 gap-2 md:grid">
        @foreach ($secondaryPhotoCorners as $index => $corners)
            <div @class(['overflow-hidden bg-neutral-600', $corners, 'opacity-[.96]' => $index % 2 === 0])>
                @isset($listing['photos'][$index])
                    <img src="{{ $listing['photos'][$index] }}" alt="{{ __('listings.photo', ['number' => $index + 1]) }}" class="size-full object-cover">
                @endisset
            </div>
        @endforeach
    </div>
</div>
