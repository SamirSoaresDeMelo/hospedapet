{{--
    The frame of the account modals (Figma "Login/Register"): the dimmed page behind and a card
    with a back arrow and a close button. The sign in modal passes Alpine buttons in the "back" and
    "close" slots; the screens opened by URL pass links in backHref and closeHref.

    A click on the dimmed page closes it: the sign in modal listens to "close-auth"; the screens
    opened by URL go to closeHref. While it is open, only the modal scrolls.
--}}
@props(['closeHref' => null, 'backHref' => null])

@php
    $icon = 'flex size-8 items-center justify-center rounded-full text-ink hover:bg-neutral-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink';
@endphp

<div {{ $attributes->merge(['class' => 'fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-ink/40 px-4 py-10', 'role' => 'dialog', 'aria-modal' => 'true', 'aria-labelledby' => 'auth-title']) }}
     @if ($closeHref)
         x-data x-init="document.documentElement.classList.add('overflow-hidden')"
         x-on:click.self="window.location = @js($closeHref)"
     @else
         x-on:click.self="$dispatch('close-auth')"
     @endif>
    <div class="flex min-h-full items-start justify-center sm:items-center"
         @if ($closeHref) x-on:click.self="window.location = @js($closeHref)" @else x-on:click.self="$dispatch('close-auth')" @endif>
        <section class="relative flex w-full max-w-[584px] animate-pop-in flex-col gap-6 rounded-[30px] bg-neutral-50 px-6 pb-10 pt-5 shadow-elevation-3 sm:px-8">
            <div class="flex h-8 items-center justify-between">
                @if ($backHref)
                    <a href="{{ $backHref }}" class="{{ $icon }}" aria-label="{{ __('auth.screens.back') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                @elseif (isset($back))
                    <button type="button" {{ $back->attributes->merge(['class' => $icon]) }} aria-label="{{ __('auth.screens.back') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                @else
                    <span></span>
                @endif

                @if ($closeHref)
                    <a href="{{ $closeHref }}" class="{{ $icon }}" aria-label="{{ __('auth.screens.close') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                    </a>
                @else
                    <button type="button" {{ $close->attributes->merge(['class' => $icon]) }} aria-label="{{ __('auth.screens.close') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                    </button>
                @endif
            </div>

            {{ $slot }}
        </section>
    </div>
</div>
