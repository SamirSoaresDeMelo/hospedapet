<section class="flex flex-col gap-6">
    <div class="flex items-center gap-6">
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <h2 class="text-2xl font-medium text-black leading-[normal]">{{ __('listings.hosted_by', ['name' => $listing['host']['name']]) }}</h2>
            <p class="flex flex-wrap items-center gap-2.5 text-2xl text-neutral-600 leading-[normal]">
                @foreach ($listing['accepted_pets'] as $pet)
                    @unless ($loop->first)
                        <img src="{{ asset('images/icons/dot.svg') }}" alt="" class="size-1.5">
                    @endunless
                    <span>{{ $pet }}</span>
                @endforeach
            </p>
        </div>
        <img src="{{ asset('images/placeholders/avatar-56.svg') }}" alt="" class="size-14 shrink-0">
    </div>

    <x-divider />
</section>

@php
    // Collapsed: up to 150 characters in up to 3 lines. "Mostrar mais" only when something is left out.
    $description = $listing['description'];
    $summary = \Illuminate\Support\Str::limit($description, 150);
    $isCut = $summary !== $description;
@endphp

<section class="flex flex-col gap-6 lg:w-[670px]"
         x-data="{ expanded: false, isLong: @js($isCut), measure() { if (! this.expanded) { this.isLong = @js($isCut) || this.$refs.text.scrollHeight > this.$refs.text.clientHeight + 1 } } }"
         x-init="$nextTick(() => measure())" @resize.window.debounce.200ms="measure()">
    <p x-ref="text" class="whitespace-pre-line text-lg text-ink leading-[normal]" :class="expanded || 'line-clamp-3'"><span x-show="! expanded">{{ $summary }}</span><span x-show="expanded" style="display: none">{{ $description }}</span></p>
    <button type="button" class="self-start text-base text-ink-surface underline leading-[normal]" x-show="isLong" @if (! $isCut) style="display: none" @endif
            @click="expanded = ! expanded" x-text="expanded ? @js(__('listings.show_less')) : @js(__('listings.show_more'))">
        {{ __('listings.show_more') }}
    </button>
</section>
