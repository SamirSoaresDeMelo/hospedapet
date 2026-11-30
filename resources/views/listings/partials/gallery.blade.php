{{--
    The photos of the listing (RF-07: 1 to 10), laid out for how many there are, so no empty frame
    shows up. Each one opens the full screen viewer (resources/js/photo-gallery.js).
--}}
@php
    $photos = $listing['photos'];
    $count = count($photos);
    // On wide screens: the cover on the left and up to four photos beside it.
    $shown = min($count, 5);
    $hidden = $count - $shown;
    $layout = match ($shown) {
        0, 1 => 'grid-cols-1',
        2 => 'md:grid-cols-2',
        3 => 'md:grid-cols-[630fr_600fr] md:grid-rows-2',
        default => 'md:grid-cols-[630fr_300fr_300fr] md:grid-rows-2',
    };
    // Where each photo after the cover goes, by how many are shown.
    $places = match ($shown) {
        0, 1 => [],
        2 => [1 => ''],
        3 => [1 => '', 2 => ''],
        4 => [1 => 'md:col-span-2', 2 => '', 3 => ''],
        default => [1 => '', 2 => '', 3 => '', 4 => ''],
    };
@endphp

<div x-data="photoGallery(@js($photos))" class="relative">
    {{-- grid-rows-1 keeps a single row at the gallery height (small screens show only the cover); an auto row would grow to the photo size. --}}
    <div @class(['grid h-64 grid-rows-1 gap-2 overflow-hidden rounded-xl sm:h-[400px]', $layout])>
        @if ($count === 0)
            <div class="flex items-center justify-center bg-neutral-200 text-neutral-600">{{ __('listings.gallery.none') }}</div>
        @else
            <button type="button" @click="show(0)" @class(['group relative overflow-hidden bg-neutral-600 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-primary', 'md:row-span-2' => $shown >= 3])
                    aria-label="{{ __('listings.gallery.open', ['number' => 1]) }}">
                <img src="{{ $photos[0] }}" alt="{{ __('listings.photo', ['number' => 1]) }}" class="size-full object-cover transition duration-300 ease-out group-hover:scale-[1.03] group-hover:brightness-90">
            </button>

            @foreach ($places as $index => $place)
                <button type="button" @click="show({{ $index }})" @class(['group relative hidden overflow-hidden bg-neutral-600 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-primary md:block', $place])
                        aria-label="{{ __('listings.gallery.open', ['number' => $index + 1]) }}">
                    <img src="{{ $photos[$index] }}" alt="{{ __('listings.photo', ['number' => $index + 1]) }}" class="size-full object-cover transition duration-300 ease-out group-hover:scale-[1.03] group-hover:brightness-90">
                    {{-- The last frame tells how many photos are left out. --}}
                    @if ($loop->last && $hidden > 0)
                        <span class="absolute inset-0 flex items-center justify-center bg-black/45 text-2xl font-semibold text-neutral-0 transition-colors duration-300 group-hover:bg-black/55">{{ __('listings.gallery.more', ['count' => $hidden]) }}</span>
                    @endif
                </button>
            @endforeach
        @endif
    </div>

    @if ($count > 1)
        <button type="button" @click="show(0)" class="absolute bottom-4 right-4 flex items-center gap-2 rounded-lg border border-ink bg-neutral-0 px-4 py-2 text-sm font-semibold text-ink-surface shadow-elevation-3 transition-colors duration-150 hover:bg-neutral-100">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" /></svg>
            <span class="md:hidden">{{ __('listings.gallery.counter', ['current' => 1, 'total' => $count]) }}</span>
            <span class="hidden md:inline">{{ __('listings.gallery.show_all') }}</span>
        </button>
    @endif

    @if ($count > 0)
        <template x-teleport="body">
            <div x-show="open" x-ref="viewer" tabindex="-1" role="dialog" aria-modal="true" aria-label="{{ __('listings.gallery.title') }}"
                 @keydown="keydown($event)" @touchstart.passive="touchStart($event)" @touchend="touchEnd($event)"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-[80] flex flex-col bg-black/95 text-neutral-0 outline-none" style="display: none">
                <div class="flex items-center justify-between px-4 py-4 sm:px-8">
                    <p class="text-sm font-medium tabular-nums" aria-live="polite" x-text="@js(__('listings.gallery.counter', ['current' => '__current__', 'total' => $count])).replace('__current__', index + 1)"></p>
                    <button type="button" @click="close()" class="flex size-10 items-center justify-center rounded-full transition-colors duration-150 hover:bg-white/15" aria-label="{{ __('listings.gallery.close') }}">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                    </button>
                </div>

                {{-- A click around the photo closes the viewer. --}}
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-4 sm:px-24" @click.self="close()">
                    <template x-for="current in [index]" :key="current">
                        <img :src="photos[current]" :alt="@js(__('listings.photo', ['number' => '__n__'])).replace('__n__', current + 1)"
                             :class="direction > 0 ? 'animate-slide-from-right' : 'animate-slide-from-left'"
                             class="max-h-full max-w-full select-none rounded-lg object-contain shadow-2xl" draggable="false">
                    </template>

                    @if ($count > 1)
                        <button type="button" @click="previous()" class="absolute left-2 top-1/2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 backdrop-blur transition-colors duration-150 hover:bg-white/25 sm:left-6" aria-label="{{ __('listings.gallery.previous') }}">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </button>
                        <button type="button" @click="next()" class="absolute right-2 top-1/2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 backdrop-blur transition-colors duration-150 hover:bg-white/25 sm:right-6" aria-label="{{ __('listings.gallery.next') }}">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </button>
                    @endif
                </div>

                @if ($count > 1)
                    <div class="flex justify-center gap-2 overflow-x-auto px-4 py-4">
                        @foreach ($photos as $index => $photo)
                            <button type="button" @click="direction = {{ $index }} > index ? 1 : -1; index = {{ $index }}"
                                    class="size-14 shrink-0 overflow-hidden rounded-md ring-2 transition duration-150"
                                    :class="index === {{ $index }} ? 'opacity-100 ring-neutral-0' : 'opacity-50 ring-transparent hover:opacity-80'"
                                    aria-label="{{ __('listings.gallery.open', ['number' => $index + 1]) }}">
                                <img src="{{ $photo }}" alt="" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </template>
    @endif
</div>
