{{--
    A modal over the current page, opened with $dispatch('open-dialog', '<name>'). It closes with
    the X, Esc or a click on the dimmed page; while open, only the modal scrolls.
--}}
@props(['name', 'title', 'show' => false])

<div x-data="{ open: @js($show), destroy() { pageScroll.set(@js('dialog-'.$name), false) } }"
     x-on:open-dialog.window="if ($event.detail === @js($name)) open = true"
     x-on:close-dialog.window="if ($event.detail === @js($name)) open = false"
     x-on:keydown.escape.window="open = false"
     x-effect="pageScroll.set(@js('dialog-'.$name), open)">
    {{-- Moved to the body, so no ancestor (like the fading main) can put it under the header. --}}
    <template x-teleport="body">
    <div x-show="open" @unless ($show) style="display: none" @endunless x-transition.opacity.duration.300ms
         class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-ink/40 px-4 py-10" role="dialog" aria-modal="true" aria-labelledby="{{ $name }}-title"
         x-on:click.self="open = false">
        <div class="flex min-h-full items-start justify-center sm:items-center" x-on:click.self="open = false">
            <section {{ $attributes->merge(['class' => 'relative flex w-full max-w-[584px] animate-pop-in flex-col gap-6 rounded-[30px] bg-neutral-50 px-6 pb-8 pt-5 shadow-elevation-3 sm:px-8']) }}>
                <header class="flex items-center justify-between gap-4">
                    <h2 id="{{ $name }}-title" class="font-display text-2xl font-bold text-ink-surface">{{ $title }}</h2>
                    <button type="button" x-on:click="open = false" class="flex size-8 shrink-0 items-center justify-center rounded-full text-ink transition-colors duration-150 hover:bg-neutral-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink" aria-label="{{ __('layout.close') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                    </button>
                </header>

                {{ $slot }}
            </section>
        </div>
    </div>
    </template>
</div>
