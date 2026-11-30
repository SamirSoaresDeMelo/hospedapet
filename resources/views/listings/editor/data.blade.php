{{-- Step "Dados" (RF-07): what the listing is and its photos. Expects $listing. --}}
@php
    $exists = $listing->exists;
    $photos = $exists ? $listing->photos : collect();
    $maximum = config('hospedapet.listing_photos_max');
    $maxKilobytes = config('hospedapet.photo_max_kilobytes');
    $ids = $photos->pluck('id')->all();
    $swap = function (int $from, int $to) use ($ids): array {
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

        return $ids;
    };
@endphp

<div class="flex flex-col gap-6">
    <x-card>
        <div>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.editor.data_title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.editor.data_hint') }}</p>
        </div>

        <x-ajax-form :action="$exists ? route('listings.update', $listing) : route('listings.store')" :method="$exists ? 'PUT' : 'POST'" class="flex flex-col gap-4">
            <p data-error-for="*" class="text-sm text-red-700 empty:hidden"></p>
            <x-field name="title" :label="__('listings.manage.title_field')" :value="$listing->title" :placeholder="__('listings.editor.title_placeholder')" maxlength="100" required />
            <x-field name="description" type="textarea" :label="__('listings.manage.description')" :value="$listing->description" :placeholder="__('listings.editor.description_placeholder')" maxlength="2000" rows="6" required />
            <div class="flex justify-end">
                <x-button type="submit" class="px-8" x-bind:disabled="sending">{{ $exists ? __('listings.editor.save') : __('listings.editor.create') }}</x-button>
            </div>
        </x-ajax-form>
    </x-card>

    @if ($exists)
        {{-- RF-07: 1 to 10 photos; the first is the cover. --}}
        <x-card>
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <div>
                    <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.photo_manager.title') }}</h2>
                    <p class="text-sm text-neutral-600">{{ __('listings.photo_manager.hint', ['max' => $maximum]) }}</p>
                </div>
                <span class="rounded-full bg-neutral-200 px-3 py-1 text-sm font-medium">{{ __('listings.photo_manager.counter', ['count' => $photos->count(), 'max' => $maximum]) }}</span>
            </div>

            @if ($photos->isNotEmpty())
                <ol class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    @foreach ($photos as $index => $photo)
                        <li class="group flex animate-fade-in-up flex-col gap-2">
                            <div class="relative overflow-hidden rounded-xl">
                                <img src="{{ $photo->url() }}" alt="{{ __('listings.photo', ['number' => $index + 1]) }}" class="aspect-[4/3] w-full object-cover transition-transform duration-300 group-hover:scale-105">
                                @if ($index === 0)
                                    <span class="absolute left-2 top-2 rounded-full bg-secondary px-2.5 py-0.5 text-xs font-semibold text-neutral-0">{{ __('listings.photo_manager.cover') }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 text-sm">
                                @foreach ([[-1, 'move_up', 'M15 6l-6 6 6 6'], [1, 'move_down', 'M9 6l6 6-6 6']] as [$step, $label, $path])
                                    @if (isset($ids[$index + $step]))
                                        <x-ajax-form :action="route('listings.photos.reorder', $listing)" method="PUT">
                                            @foreach ($swap($index, $index + $step) as $id)
                                                <input type="hidden" name="photos[]" value="{{ $id }}">
                                            @endforeach
                                            <button type="submit" class="flex size-8 items-center justify-center rounded-full bg-neutral-200 text-ink transition-colors duration-150 hover:bg-neutral-300" aria-label="{{ __("listings.photo_manager.{$label}_label", ['number' => $index + 1]) }}">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="{{ $path }}" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                            </button>
                                        </x-ajax-form>
                                    @endif
                                @endforeach
                                <x-ajax-form :action="route('listings.photos.destroy', [$listing, $photo])" method="DELETE" class="ml-auto"
                                             :confirm="__('listings.editor.remove_photo_confirm')" :confirm-label="__('listings.photo_manager.remove')" danger>
                                    <button type="submit" class="font-semibold text-red-700 underline" aria-label="{{ __('listings.photo_manager.remove_label', ['number' => $index + 1]) }}">{{ __('listings.photo_manager.remove') }}</button>
                                </x-ajax-form>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif

            @if ($photos->count() < $maximum)
                {{-- Several photos at once, dragged or chosen; each one is checked by the server. --}}
                <div x-data="{ over: false }">
                    <input type="file" x-ref="photos" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1"
                           x-on:change="upload($event.target.files, @js(route('listings.photos.store', $listing))); $event.target.value = ''">
                    <button type="button" x-on:click="$refs.photos.click()"
                            x-on:dragover.prevent="over = true" x-on:dragenter.prevent="over = true" x-on:dragleave.prevent="over = false"
                            x-on:drop.prevent="over = false; upload($event.dataTransfer.files, @js(route('listings.photos.store', $listing)))"
                            class="flex w-full flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-6 py-8 text-center transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink"
                            :class="over ? 'scale-[1.01] border-primary bg-primary-light/60' : 'border-neutral-300 bg-neutral-0 hover:border-ink'">
                        <svg class="size-9 text-neutral-600 transition-transform duration-200" :class="over && '-translate-y-1 text-primary'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span class="font-semibold text-ink-surface">{{ __('listings.editor.drop_photos') }}</span>
                        <span class="text-sm text-neutral-600">{{ __('listings.photo_manager.add', ['size' => intdiv($maxKilobytes, 1024)]) }}</span>
                    </button>
                </div>
            @endif
        </x-card>
    @endif
</div>
