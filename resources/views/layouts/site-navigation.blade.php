{{-- The calendar of the search bar is the outer scope; the bar state, the inner one. --}}
<header class="relative z-40 border-b border-neutral-200 bg-neutral-50"
        x-data="dateRangePicker(@js([
            'month' => ($searchCheckIn ? substr($searchCheckIn, 0, 7) : now()->format('Y-m')),
            'checkIn' => $searchCheckIn,
            'checkOut' => $searchCheckOut,
            'minDate' => now()->toDateString(),
            'labels' => ['nightsOne' => '', 'nightsMany' => '', 'selectCheckIn' => '', 'selectCheckOut' => '', 'addDatesHint' => ''],
        ]))">
    <div class="relative"
         x-data="searchBar(@js(['city' => $searchCity, 'species' => $searchSpeciesValue, 'speciesOptions' => $searchSpecies]))"
         x-on:click.outside="close()" x-on:focusout="leave($event)" x-on:keydown.escape.window="close()">
    <nav class="relative flex items-center gap-6 px-4 pb-4 pt-6 sm:px-12">
        <a href="{{ url('/') }}" class="flex shrink-0 items-start gap-2.5" aria-label="{{ __('layout.home') }}">
            <img src="{{ asset('images/brand/logo.png') }}" alt="" class="size-[52px] rounded-lg object-cover">
            <span class="flex w-20 flex-col font-display text-xl font-bold leading-[19px] text-ink">
                <span>{{ __('layout.brand_first_line') }}</span>
                <span>{{ __('layout.brand_second_line') }}</span>
            </span>
        </a>

        @include('layouts.search-bar')

        <div class="flex min-w-0 flex-1 items-center justify-end gap-4">
            <a href="{{ route('listings.create') }}" class="hidden whitespace-nowrap font-sf text-sm font-semibold text-ink hover:underline sm:block leading-[normal]">
                {{ __('layout.become_host') }}
            </a>

            <button type="button" class="shrink-0 rounded-full" aria-label="{{ __('layout.language') }}">
                <img src="{{ asset('images/icons/globe.svg') }}" alt="" class="size-[18px]">
            </button>

            @auth
                {{-- RF-26: the counter of unread notifications. --}}
                @php
                    $unread = auth()->user()->unreadNotifications()->count();
                @endphp
                <a href="{{ route('notifications.index') }}" class="relative shrink-0 rounded-full p-1 text-ink hover:bg-neutral-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink" aria-label="{{ $unread > 0 ? trans_choice('notifications.unread', $unread) : __('notifications.title') }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M6 16V11a6 6 0 1 1 12 0v5l1.5 2h-15L6 16zM10 20a2 2 0 0 0 4 0" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    @if ($unread > 0)
                        <span class="absolute -right-1 -top-1 flex min-w-[18px] items-center justify-center rounded-full bg-primary px-1 text-[11px] font-semibold leading-[18px] text-neutral-0">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>
            @endauth

            <x-dropdown align="right" width="w-64" contentClasses="overflow-hidden py-1 bg-neutral-50">
                <x-slot name="trigger">
                    <button type="button" class="flex h-10 shrink-0 items-center gap-3 rounded-[30px] border border-neutral-100 bg-neutral-50 py-[3px] pl-3 pr-[5px] hover:shadow-elevation-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink" aria-label="{{ __('layout.open_menu') }}">
                        <img src="{{ asset('images/icons/menu.svg') }}" alt="" class="h-2.5 w-3.5">
                        @auth
                            <span class="hidden max-w-[9rem] truncate font-body text-sm font-semibold text-ink sm:block">{{ Str::before(auth()->user()->name, ' ') }}</span>
                        @endauth
                        <span class="relative size-[30px] shrink-0">
                            <img src="{{ asset('images/placeholders/avatar-nav-bg.svg') }}" alt="" class="absolute inset-0 size-full">
                            <span class="absolute left-[3.75px] top-[6.56px] h-[33.75px] w-[22.5px]" style="mask-image: url('{{ asset('images/placeholders/avatar-nav-mask.svg') }}'); -webkit-mask-image: url('{{ asset('images/placeholders/avatar-nav-mask.svg') }}'); mask-size: 24.375px 24.375px; -webkit-mask-size: 24.375px 24.375px; mask-position: -0.938px -3.75px; -webkit-mask-position: -0.938px -3.75px; mask-repeat: no-repeat; -webkit-mask-repeat: no-repeat;">
                                <img src="{{ asset('images/placeholders/avatar-nav-person.svg') }}" alt="" class="absolute inset-0 size-full">
                            </span>
                        </span>
                    </button>
                </x-slot>

                <x-slot name="content">
                    @auth
                        @php
                            $item = 'block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]';
                            $group = 'border-t border-neutral-200 px-4 pb-1 pt-3 font-body text-xs font-semibold uppercase tracking-wide text-neutral-600';
                        @endphp
                        <div class="px-4 pb-3 pt-2">
                            <p class="font-body text-xs text-neutral-600">{{ __('layout.signed_in_as') }}</p>
                            <p class="break-words font-body text-sm font-semibold text-ink-surface">{{ auth()->user()->name }}</p>
                            <p class="break-all font-body text-xs text-neutral-600">{{ auth()->user()->email }}</p>
                        </div>
                        <a href="{{ route('dashboard') }}" class="{{ $item }}">{{ __('layout.dashboard') }}</a>

                        <p class="{{ $group }}">{{ __('layout.as_pet_owner') }}</p>
                        <a href="{{ route('listings.search') }}" class="{{ $item }}">{{ __('layout.search') }}</a>
                        <a href="{{ route('bookings.index') }}" class="{{ $item }}">{{ __('layout.my_requests') }}</a>
                        <a href="{{ route('pets.index') }}" class="{{ $item }}">{{ __('layout.my_pets') }}</a>

                        <p class="{{ $group }}">{{ __('layout.as_host') }}</p>
                        <a href="{{ route('listings.index') }}" class="{{ $item }}">{{ __('layout.my_listings') }}</a>
                        <a href="{{ route('bookings.received') }}" class="{{ $item }}">{{ __('layout.received_bookings') }}</a>

                        <p class="{{ $group }}">{{ __('layout.account') }}</p>
                        <a href="{{ route('notifications.index') }}" class="{{ $item }}">{{ __('notifications.title') }}</a>
                        <a href="{{ route('wallet') }}" class="{{ $item }}">{{ __('layout.wallet') }}</a>
                        <a href="{{ route('profile.edit') }}" class="{{ $item }}">{{ __('layout.profile') }}</a>
                        <form method="POST" action="{{ route('logout') }}" x-data x-on:submit.prevent="$dispatch('confirm-action', { message: @js(__('layout.confirm.log_out')), form: $el, title: @js(__('layout.confirm.log_out_title')), confirm: @js(__('layout.log_out')) })">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-start font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.log_out') }}</button>
                        </form>
                    @else
                        <a href="{{ route('listings.search') }}" class="block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.search') }}</a>
                        {{-- The modal opens over the current page; the links are the fallback without JavaScript. --}}
                        <a href="{{ route('login') }}" x-on:click.prevent="$dispatch('open-auth', 'email')" class="block px-4 py-2 font-body text-sm font-semibold text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.log_in') }}</a>
                        <a href="{{ route('register') }}" x-on:click.prevent="$dispatch('open-auth', 'register')" class="block px-4 py-2 font-body text-sm text-ink hover:bg-neutral-100 leading-[normal]">{{ __('layout.register') }}</a>
                    @endauth
                </x-slot>
            </x-dropdown>
        </div>
    </nav>

        @include('layouts.search-bar-expanded')
    </div>
</header>
