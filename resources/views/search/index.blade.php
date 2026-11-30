@php
    use App\Enums\PetSize;
    use App\Enums\PetSpecies;
    use App\Services\ListingSearchService;

    $species = PetSpecies::tryFrom((string) ($filters['species'] ?? ''));
    $size = PetSize::tryFrom((string) ($filters['size'] ?? ''));
    $neighborhood = $filters['neighborhood'] ?? null;
    $pets = (int) ($filters['pets'] ?? 1);
    $minCents = $filters['min_price_cents'] ?? null;
    $maxCents = $filters['max_price_cents'] ?? null;
    $hostFood = (bool) ($filters['host_food'] ?? false);
    $sort = $filters['sort'] ?? ListingSearchService::SORTS[0];

    // Active filters of the row, each with the fields that remove it.
    $active = collect([
        ['label' => __('search.filters.price_value', ['min' => \App\Support\Money::format($minCents ?? 0), 'max' => $maxCents === null ? __('search.filters.no_limit') : \App\Support\Money::format($maxCents)]), 'fields' => ['min_price', 'max_price'], 'on' => $minCents !== null || $maxCents !== null],
        ['label' => $species ? __("search.species_plural.{$species->value}") : '', 'fields' => ['species'], 'on' => $species !== null],
        ['label' => $size ? __('search.filters.size_value', ['size' => mb_strtolower($size->label())]) : '', 'fields' => ['size'], 'on' => $size !== null],
        ['label' => (string) $neighborhood, 'fields' => ['neighborhood'], 'on' => filled($neighborhood)],
        ['label' => trans_choice('search.filters.pets_value', $pets), 'fields' => ['pets'], 'on' => $pets > 1],
        ['label' => __('search.filters.food'), 'fields' => ['host_food'], 'on' => $hostFood],
    ])->where('on', true);
    $rowFields = ['min_price', 'max_price', 'species', 'size', 'neighborhood', 'pets', 'host_food'];
    $without = fn (array $fields) => route('listings.search', array_filter(request()->except([...$fields, 'page']), fn ($value) => $value !== null && $value !== ''));
@endphp

<x-site-layout :title="__('search.title')">
    {{-- The filters, in a row under the header (Figma "Search Results"). --}}
    <div class="border-b border-neutral-200 bg-neutral-50">
        <div class="mx-auto flex max-w-[1440px] flex-wrap items-center gap-2 px-4 py-3 sm:px-10 xl:px-[100px]">
            <x-filter-chip :active="$active->isNotEmpty()" width="w-80">
                <x-slot:label>
                    <span class="flex items-center gap-1.5">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8" stroke-linecap="round" /><circle cx="16" cy="7" r="2" /><circle cx="10" cy="17" r="2" /></svg>
                        {{ __('search.filters.all') }}
                        @if ($active->isNotEmpty())
                            <span class="flex size-5 items-center justify-center rounded-full bg-primary text-[11px] font-semibold text-neutral-0">{{ $active->count() }}</span>
                        @endif
                    </span>
                </x-slot:label>

                @if ($active->isEmpty())
                    <p class="text-sm text-neutral-600">{{ __('search.filters.none_active') }}</p>
                @else
                    <p class="mb-2 text-sm font-semibold text-ink-surface">{{ __('search.filters.active') }}</p>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($active as $filter)
                            <li>
                                <a href="{{ $without($filter['fields']) }}" class="flex items-center gap-1.5 rounded-full bg-neutral-200 px-3 py-1 text-sm text-ink transition-colors duration-150 hover:bg-neutral-300" aria-label="{{ __('search.filters.remove', ['filter' => $filter['label']]) }}">
                                    {{ $filter['label'] }}
                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ $without($rowFields) }}" class="mt-4 inline-block text-sm font-semibold text-ink-surface underline">{{ __('search.clear') }}</a>
                @endif
            </x-filter-chip>

            <span class="mx-1 hidden h-6 w-px bg-neutral-300 sm:block" aria-hidden="true"></span>

            {{-- Preço: the range of the daily rate with the fee, as the pet owner sees it (RN-07). --}}
            <x-filter-chip :label="__('search.filters.price')" :active="$minCents !== null || $maxCents !== null" width="w-80">
                <form method="GET" action="{{ route('listings.search') }}" class="flex flex-col gap-5"
                      x-data="priceRange(@js(['min' => $minCents, 'max' => $maxCents, 'ceiling' => $priceCeilingCents]))">
                    @include('search.partials.keep', ['except' => ['min_price', 'max_price']])
                    <p class="text-sm text-ink">{{ __('search.filters.price_hint') }}</p>

                    <div class="relative h-6">
                        <div class="absolute inset-x-0 top-1/2 h-1.5 -translate-y-1/2 rounded-full bg-neutral-200"></div>
                        <div class="absolute top-1/2 h-1.5 -translate-y-1/2 rounded-full bg-secondary transition-[left,right] duration-75" :style="`left: ${lowPercent}%; right: ${100 - highPercent}%`"></div>
                        <input type="range" min="0" :max="ceiling" :step="step" :value="low" x-on:input="slideLow($event.target.value)" class="price-thumb absolute inset-0 w-full" aria-label="{{ __('search.filters.minimum') }}">
                        <input type="range" min="0" :max="ceiling" :step="step" :value="high" x-on:input="slideHigh($event.target.value)" class="price-thumb absolute inset-0 w-full" aria-label="{{ __('search.filters.maximum') }}">
                    </div>

                    <div class="flex items-end justify-between gap-4">
                        @foreach (['low' => 'minimum', 'high' => 'maximum'] as $bound => $label)
                            <label class="flex w-32 flex-col gap-1 {{ $bound === 'high' ? 'items-end text-right' : '' }}">
                                <span class="text-xs text-neutral-600">{{ __("search.filters.{$label}") }}</span>
                                <span class="flex items-center gap-1 rounded-full border border-neutral-300 bg-neutral-0 px-3 py-1.5 focus-within:border-ink">
                                    <span class="text-sm text-neutral-600">R$</span>
                                    <input type="text" inputmode="numeric" class="w-full border-0 bg-transparent p-0 text-sm text-ink focus:ring-0"
                                           :value="{{ $bound }}Text" x-on:input="type{{ ucfirst($bound) }}($event)"
                                           :name="filters{{ ucfirst($bound) }} ? @js($bound === 'low' ? 'min_price' : 'max_price') : ''">
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-between">
                        <button type="button" x-on:click="reset()" class="text-sm font-semibold text-ink-surface underline">{{ __('search.filters.reset') }}</button>
                        <button type="submit" class="rounded-lg bg-secondary px-5 py-2 text-sm font-semibold text-neutral-0 transition-colors duration-200 hover:bg-secondary/90">{{ __('search.submit') }}</button>
                    </div>
                </form>
            </x-filter-chip>

            <x-filter-chip :label="$species ? __('search.species_plural.'.$species->value) : __('search.filters.species')" :active="$species !== null" width="w-56">
                @include('search.partials.option', ['field' => 'species', 'value' => null, 'label' => __('search.bar.any_pet'), 'current' => $species?->value])
                @foreach (PetSpecies::cases() as $option)
                    @include('search.partials.option', ['field' => 'species', 'value' => $option->value, 'label' => __("search.species_plural.{$option->value}"), 'current' => $species?->value])
                @endforeach
            </x-filter-chip>

            <x-filter-chip :label="$size ? $size->label() : __('search.filters.size')" :active="$size !== null" width="w-56">
                @include('search.partials.option', ['field' => 'size', 'value' => null, 'label' => __('search.any'), 'current' => $size?->value])
                @foreach (PetSize::cases() as $option)
                    @include('search.partials.option', ['field' => 'size', 'value' => $option->value, 'label' => $option->label(), 'current' => $size?->value])
                @endforeach
            </x-filter-chip>

            {{-- RN-03: slots for that many pets in the whole period. --}}
            <x-filter-chip :label="$pets > 1 ? trans_choice('search.filters.pets_value', $pets) : __('search.filters.pets')" :active="$pets > 1" width="w-72">
                <form method="GET" action="{{ route('listings.search') }}" class="flex flex-col gap-5" x-data="{ count: {{ $pets }} }">
                    @include('search.partials.keep', ['except' => ['pets']])
                    <div class="flex items-center justify-between">
                        <span class="text-base text-ink">{{ __('search.filters.pets_label') }}</span>
                        <div class="flex items-center gap-3">
                            <button type="button" x-on:click="count = Math.max(1, count - 1)" :disabled="count <= 1" class="flex size-8 items-center justify-center rounded-full bg-neutral-200 text-ink transition-colors duration-150 hover:bg-neutral-300 disabled:opacity-40" aria-label="{{ __('search.filters.less') }}">−</button>
                            <span class="w-6 text-center font-semibold" x-text="count">{{ $pets }}</span>
                            <button type="button" x-on:click="count = Math.min({{ config('hospedapet.max_capacity') }}, count + 1)" class="flex size-8 items-center justify-center rounded-full bg-neutral-200 text-ink transition-colors duration-150 hover:bg-neutral-300" aria-label="{{ __('search.filters.more') }}">+</button>
                        </div>
                    </div>
                    <input type="hidden" :name="count > 1 ? 'pets' : ''" :value="count">
                    <div class="flex items-center justify-between">
                        <button type="button" x-on:click="count = 1" class="text-sm font-semibold text-ink-surface underline">{{ __('search.filters.reset') }}</button>
                        <button type="submit" class="rounded-lg bg-secondary px-5 py-2 text-sm font-semibold text-neutral-0 transition-colors duration-200 hover:bg-secondary/90">{{ __('search.submit') }}</button>
                    </div>
                </form>
            </x-filter-chip>

            @if ($neighborhoods->isNotEmpty())
                <x-filter-chip :label="filled($neighborhood) ? $neighborhood : __('search.neighborhood')" :active="filled($neighborhood)" width="w-64">
                    <div class="flex max-h-72 flex-col overflow-y-auto">
                        @include('search.partials.option', ['field' => 'neighborhood', 'value' => null, 'label' => __('search.any'), 'current' => $neighborhood])
                        @foreach ($neighborhoods as $option)
                            @include('search.partials.option', ['field' => 'neighborhood', 'value' => $option, 'label' => $option, 'current' => $neighborhood])
                        @endforeach
                    </div>
                </x-filter-chip>
            @endif

            {{-- RN-08: a toggle, applied at once. --}}
            <a href="{{ $hostFood ? $without(['host_food']) : route('listings.search', [...request()->except(['host_food', 'page']), 'host_food' => 1]) }}"
               @class([
                   'whitespace-nowrap rounded-full border px-4 py-1.5 text-sm transition-all duration-200',
                   'border-ink bg-primary-light font-semibold text-ink-surface shadow-sm' => $hostFood,
                   'border-neutral-300 bg-neutral-50 text-ink hover:border-ink' => ! $hostFood,
               ])
               @if ($hostFood) aria-current="true" @endif>
                {{ __('search.filters.food') }}
            </a>
        </div>
    </div>

    <div class="mx-auto flex w-full max-w-[1440px] flex-col gap-6 px-4 pb-16 pt-8 sm:px-10 xl:px-[100px]">
        <x-flash />

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-ink-surface">{{ trans_choice('search.results', $results->total()) }}</h1>
                <p class="text-sm text-neutral-600">{{ __('search.price_note') }}</p>
            </div>

            <x-filter-chip align="right" width="w-60">
                <x-slot:label>
                    <span><span class="font-semibold">{{ __('search.sort.label') }}</span> {{ __('search.sort.'.$sort) }}</span>
                </x-slot:label>
                @foreach (ListingSearchService::SORTS as $option)
                    @include('search.partials.option', ['field' => 'sort', 'value' => $loop->first ? null : $option, 'label' => __("search.sort.{$option}"), 'current' => $sort === ListingSearchService::SORTS[0] ? null : $sort])
                @endforeach
            </x-filter-chip>
        </div>

        @if ($results->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-[30px] bg-neutral-50 px-6 py-16 text-center shadow-elevation-3">
                <p class="font-display text-xl font-bold text-ink-surface">{{ __('search.empty_title') }}</p>
                <p class="text-neutral-600">{{ __('search.empty_hint') }}</p>
                @if ($active->isNotEmpty())
                    <a href="{{ $without($rowFields) }}" class="mt-2 rounded-lg bg-primary px-5 py-2.5 font-semibold text-neutral-0 transition-colors duration-200 hover:bg-primary/90">{{ __('search.clear') }}</a>
                @endif
            </div>
        @else
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($results as $listing)
                    <li>
                        <x-listing-card :listing="$listing" :query="request()->only(['starts_at', 'ends_at'])">
                            <p class="text-neutral-600">{{ trans_choice('search.capacity', $listing->capacity) }}</p>
                            @if ($listing->rates->contains(fn ($rate) => $rate->offersFood()))
                                <p class="text-secondary">{{ __('search.offers_food') }}</p>
                            @endif
                        </x-listing-card>
                    </li>
                @endforeach
            </ul>
        @endif

        {{ $results->links() }}
    </div>
</x-site-layout>
