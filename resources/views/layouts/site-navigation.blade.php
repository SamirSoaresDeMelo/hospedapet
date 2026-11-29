<header class="border-b border-neutral-200 bg-neutral-50">
    <nav class="flex items-center gap-6 px-4 pb-4 pt-6 sm:px-12">
        <a href="{{ url('/') }}" class="flex shrink-0 items-start gap-2.5" aria-label="{{ __('layout.home') }}">
            <img src="{{ asset('images/brand/logo.png') }}" alt="" class="size-[52px] rounded-lg object-cover">
            <span class="flex w-20 flex-col font-display text-xl font-bold leading-[19px] text-ink">
                <span>{{ __('layout.brand_first_line') }}</span>
                <span>{{ __('layout.brand_second_line') }}</span>
            </span>
        </a>

        <div class="flex min-w-0 flex-1 items-center justify-end gap-4">
            <a href="{{ route('listings.search') }}" class="hidden whitespace-nowrap font-sf text-sm font-semibold text-ink hover:underline sm:block leading-[normal]">
                {{ __('layout.search') }}
            </a>

            <a href="#" class="hidden whitespace-nowrap font-sf text-sm font-semibold text-ink hover:underline sm:block leading-[normal]">
                {{ __('layout.become_host') }}
            </a>

            <button type="button" class="shrink-0 rounded-full" aria-label="{{ __('layout.language') }}">
                <img src="{{ asset('images/icons/globe.svg') }}" alt="" class="size-[18px]">
            </button>

            <x-dropdown align="right" width="48" contentClasses="overflow-hidden py-1 bg-neutral-50">
                <x-slot name="trigger">
                    <button type="button" class="flex h-10 w-[82px] shrink-0 items-center gap-[18px] rounded-[30px] border border-neutral-100 bg-neutral-50 py-[3px] pl-3 pr-[5px] hover:shadow-elevation-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink" aria-label="{{ __('layout.open_menu') }}">
                        <img src="{{ asset('images/icons/menu.svg') }}" alt="" class="h-2.5 w-3.5">
                        <span class="relative size-[30px] shrink-0">
                            <img src="{{ asset('images/placeholders/avatar-nav-bg.svg') }}" alt="" class="absolute inset-0 size-full">
                            <span class="absolute left-[3.75px] top-[6.56px] h-[33.75px] w-[22.5px]" style="mask-image: url('{{ asset('images/placeholders/avatar-nav-mask.svg') }}'); -webkit-mask-image: url('{{ asset('images/placeholders/avatar-nav-mask.svg') }}'); mask-size: 24.375px 24.375px; -webkit-mask-size: 24.375px 24.375px; mask-position: -0.938px -3.75px; -webkit-mask-position: -0.938px -3.75px; mask-repeat: no-repeat; -webkit-mask-repeat: no-repeat;">
                                <img src="{{ asset('images/placeholders/avatar-nav-person.svg') }}" alt="" class="absolute inset-0 size-full">
                            </span>
                        </span>
                    </button>
                </x-slot>

                <x-slot name="content">
                    <a href="{{ route('listings.search') }}" class="block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.search') }}</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.dashboard') }}</a>
                        <a href="{{ route('bookings.index') }}" class="block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.bookings') }}</a>
                        <a href="{{ route('pets.index') }}" class="block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.my_pets') }}</a>
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.profile') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-start font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.log_out') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="block px-4 py-2 font-body text-sm font-semibold text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.log_in') }}</a>
                        <a href="{{ route('register') }}" class="block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.register') }}</a>
                    @endauth
                </x-slot>
            </x-dropdown>
        </div>
    </nav>
</header>
