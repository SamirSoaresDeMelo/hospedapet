<x-site-layout :title="$title">
    <div class="flex min-h-[calc(100vh-88px)] items-start justify-center bg-ink/40 px-4 py-10 sm:items-center sm:py-16">
        <section class="relative flex w-full max-w-[584px] flex-col gap-6 rounded-[30px] bg-neutral-50 px-6 pb-10 pt-5 shadow-elevation-3 sm:px-8" aria-labelledby="auth-title">
            <div class="flex h-8 items-center justify-between">
                @if ($back)
                    <a href="{{ $back }}" class="flex size-8 items-center justify-center rounded-full text-ink hover:bg-neutral-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink" aria-label="{{ __('auth.screens.back') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                @else
                    <span></span>
                @endif

                <a href="{{ route('home') }}" class="flex size-8 items-center justify-center rounded-full text-ink hover:bg-neutral-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink" aria-label="{{ __('auth.screens.close') }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                </a>
            </div>

            {{ $slot }}
        </section>
    </div>
</x-site-layout>
