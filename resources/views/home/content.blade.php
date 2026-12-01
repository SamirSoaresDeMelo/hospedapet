@php
    $tabs = ['all' => __('home.tabs.all'), ...collect(\App\Enums\PetSpecies::cases())->mapWithKeys(fn ($case) => [$case->value => __("search.species_plural.{$case->value}")])->all()];
@endphp

<div class="mx-auto flex w-full max-w-[1440px] flex-col gap-14 px-4 pb-16 pt-10 sm:px-10 xl:px-[100px]">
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
            <div role="tabpanel" x-show="tab === @js($value)" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" @if ($value !== 'all') style="display: none" @endif>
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
