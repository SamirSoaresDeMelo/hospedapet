{{--
    A photo dragged onto the field or chosen from the device, cropped to a square (1:1) before it
    is sent. With $current, the photo saved before is shown and can be removed ($removeName).
--}}
@props(['name', 'label', 'current' => null, 'removeName' => null])

@php
    $maxKilobytes = config('hospedapet.photo_max_kilobytes');
    $sizeInMegabytes = intdiv($maxKilobytes, 1024);
@endphp

<div class="flex flex-col gap-2"
     x-data="photoCropper(@js(['maxKilobytes' => $maxKilobytes, 'messages' => ['type' => __('photos.wrong_type'), 'size' => __('photos.too_large', ['size' => $sizeInMegabytes])]]))">
    <span class="text-sm font-medium text-ink-surface">{{ $label }}</span>

    <input type="file" name="{{ $name }}" x-ref="input" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="choose($event)" tabindex="-1">

    {{-- The drop zone, while there is no new image. --}}
    <div x-show="! src" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
        @if ($current)
            <div class="mb-3 flex items-center gap-4" x-show="! removed" x-transition.opacity>
                <img src="{{ $current }}" alt="" class="size-20 rounded-full object-cover">
                @if ($removeName)
                    <button type="button" x-on:click="removed = true" class="text-sm font-semibold text-red-700 underline">{{ __('photos.remove') }}</button>
                @endif
            </div>
            @if ($removeName)
                <input type="hidden" name="{{ $removeName }}" :value="removed ? 1 : 0" value="0">
            @endif
        @endif

        <button type="button" x-on:click="$refs.input.click()"
                x-on:dragover.prevent="over = true" x-on:dragenter.prevent="over = true" x-on:dragleave.prevent="over = false" x-on:drop.prevent="drop($event)"
                class="flex w-full flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-6 py-8 text-center transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink"
                :class="over ? 'scale-[1.01] border-primary bg-primary-light/60' : 'border-neutral-300 bg-neutral-0 hover:border-ink'">
            <svg class="size-9 text-neutral-600 transition-transform duration-200" :class="over && '-translate-y-1 text-primary'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3" stroke-linecap="round" stroke-linejoin="round" /></svg>
            <span class="font-semibold text-ink-surface">{{ __('photos.drop') }}</span>
            <span class="text-sm text-neutral-600">{{ __('photos.hint', ['size' => $sizeInMegabytes]) }}</span>
        </button>
    </div>

    {{-- The square crop: drag to move, slider or wheel to zoom. --}}
    <div x-show="src" style="display: none" class="flex flex-col items-center gap-3"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
        <div x-ref="frame" class="relative aspect-square w-full max-w-[18rem] touch-none select-none overflow-hidden rounded-2xl bg-neutral-200 shadow-inner"
             :class="dragging ? 'cursor-grabbing' : 'cursor-grab'"
             x-on:pointerdown="start($event)" x-on:pointermove="move($event)" x-on:pointerup="stop()" x-on:pointercancel="stop()" x-on:wheel.prevent="wheel($event)">
            <img :src="src" alt="{{ __('photos.preview') }}" draggable="false" class="pointer-events-none absolute left-0 top-0 max-w-none" :style="imageStyle">
            <span class="pointer-events-none absolute inset-0 rounded-2xl ring-2 ring-inset ring-neutral-0/70" aria-hidden="true"></span>
        </div>

        <label class="flex w-full max-w-[18rem] items-center gap-3 text-sm text-neutral-600">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="6" /><path d="M8 11h6m6 9-4.5-4.5" stroke-linecap="round" /></svg>
            <span class="sr-only">{{ __('photos.zoom') }}</span>
            <input type="range" min="1" max="3" step="0.01" :value="zoom" x-on:input="setZoom($event.target.value)" class="w-full accent-secondary">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="6" /><path d="M8 11h6M11 8v6m9 6-4.5-4.5" stroke-linecap="round" /></svg>
        </label>

        <p class="text-xs text-neutral-600">{{ __('photos.crop_hint') }}</p>
        <div class="flex gap-4 text-sm">
            <button type="button" x-on:click="$refs.input.click()" class="font-semibold text-ink-surface underline">{{ __('photos.other') }}</button>
            <button type="button" x-on:click="discard()" class="font-semibold text-red-700 underline">{{ __('photos.discard') }}</button>
        </div>
    </div>

    <p x-show="error" x-text="error" style="display: none" role="alert" x-transition.opacity class="text-sm text-red-700"></p>

    @error($name)
        <p class="text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
