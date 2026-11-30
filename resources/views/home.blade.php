@php
    $tabs = ['all' => __('home.tabs.all'), 'dog' => __('home.tabs.dog'), 'cat' => __('home.tabs.cat')];
@endphp

<x-site-layout :title="__('home.title')">
    <div class="mx-auto flex w-full max-w-[1440px] flex-col gap-14 px-4 pb-16 pt-8 sm:px-10 xl:px-[100px]">
        {{-- Figma "Search Bar": where, when and how many pets, sent to the search (RF-12). --}}
        <form method="GET" action="{{ route('listings.search') }}" class="mx-auto flex w-full max-w-3xl flex-col gap-3 rounded-[30px] border border-neutral-200 bg-neutral-50 p-3 shadow-elevation-3 sm:flex-row sm:items-center sm:gap-0 sm:rounded-full sm:py-2 sm:pl-6 sm:pr-2" role="search" aria-label="{{ __('home.search_label') }}">
            <label class="flex min-w-0 flex-1 flex-col px-2">
                <span class="text-xs font-semibold text-ink-surface">{{ __('home.where') }}</span>
                <input type="text" name="city" placeholder="{{ __('home.where_placeholder') }}" class="border-0 bg-transparent p-0 text-sm text-ink placeholder:text-neutral-500 focus:ring-0">
            </label>
            @foreach (['starts_at' => 'check_in', 'ends_at' => 'check_out'] as $field => $label)
                <span class="hidden h-8 w-px bg-neutral-200 sm:block" aria-hidden="true"></span>
                <label class="flex min-w-0 flex-1 flex-col px-2 sm:px-4" x-data="dateTimeField('')">
                    <span class="text-xs font-semibold text-ink-surface">{{ __("home.{$label}") }}</span>
                    <input type="text" name="{{ $field }}" x-model="value" @input="value = mask($event.target.value)" inputmode="numeric" maxlength="16" placeholder="{{ __('search.date_placeholder') }}" class="border-0 bg-transparent p-0 text-sm text-ink placeholder:text-neutral-500 focus:ring-0">
                </label>
            @endforeach
            <span class="hidden h-8 w-px bg-neutral-200 sm:block" aria-hidden="true"></span>
            <label class="flex w-full flex-col px-2 sm:w-28 sm:px-4">
                <span class="text-xs font-semibold text-ink-surface">{{ __('home.pets') }}</span>
                <input type="number" name="pets" min="1" max="{{ config('hospedapet.max_capacity') }}" placeholder="1" class="border-0 bg-transparent p-0 text-sm text-ink placeholder:text-neutral-500 focus:ring-0">
            </label>
            <button type="submit" class="flex h-12 items-center justify-center gap-2 rounded-full bg-primary px-5 font-semibold text-neutral-0 hover:bg-primary/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
                <span class="sm:sr-only">{{ __('home.search') }}</span>
            </button>
        </form>

        @foreach ([['popular', $popular], ['large_dogs', $largeDogs]] as [$key, $listings])
            @if ($listings->isNotEmpty())
                <section class="flex flex-col gap-6" aria-labelledby="{{ $key }}-title">
                    <div class="flex items-center justify-between gap-4">
                        <h2 id="{{ $key }}-title" class="font-display text-2xl font-bold text-ink-surface sm:text-[28px]">{{ __("home.{$key}") }}</h2>
                        <a href="{{ route('listings.search', $key === 'large_dogs' ? ['species' => 'dog', 'size' => 'large'] : []) }}" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-neutral-200 hover:bg-neutral-300" aria-label="{{ __('home.see_all') }}">
                            <img src="{{ asset('images/icons/chevron-right.svg') }}" alt="" class="size-4">
                        </a>
                    </div>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($listings as $listing)
                            <x-listing-card :listing="$listing" />
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        @if ($popular->isEmpty())
            <p class="text-center text-lg text-neutral-600">{{ __('home.empty') }}</p>
        @endif

        <section class="flex flex-col gap-6" aria-labelledby="places-title" x-data="{ tab: 'all' }">
            <h2 id="places-title" class="font-display text-2xl font-bold text-ink-surface sm:text-[28px]">{{ __('home.places') }}</h2>

            <div class="flex flex-wrap gap-6 border-b border-neutral-200" role="tablist">
                @foreach ($tabs as $value => $label)
                    <button type="button" role="tab" class="-mb-px border-b-2 pb-2 text-base" :class="tab === @js($value) ? 'border-ink font-semibold text-ink-surface' : 'border-transparent text-neutral-600 hover:text-ink'" :aria-selected="tab === @js($value)" @click="tab = @js($value)">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @foreach ($places as $value => $neighborhoods)
                <div role="tabpanel" x-show="tab === @js($value)" @if ($value !== 'all') style="display: none" @endif>
                    @if ($neighborhoods->isEmpty())
                        <p class="text-neutral-600">{{ __('home.no_places') }}</p>
                    @else
                        <ul class="grid grid-cols-2 gap-x-6 gap-y-5 sm:grid-cols-3 lg:grid-cols-5">
                            @foreach ($neighborhoods as $place)
                                <li>
                                    <a href="{{ route('listings.search', array_filter(['city' => $place->city, 'neighborhood' => $place->neighborhood, 'species' => $value === 'all' ? null : $value])) }}" class="group flex flex-col">
                                        <span class="font-semibold text-ink-surface group-hover:underline">{{ $place->neighborhood }}</span>
                                        <span class="text-sm text-neutral-600">{{ $place->city }} · {{ trans_choice('home.listings_count', $place->total) }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </section>
    </div>
</x-site-layout>
