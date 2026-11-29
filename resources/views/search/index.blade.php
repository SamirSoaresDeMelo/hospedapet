@php
    use App\Support\Money;

    $speciesOptions = collect(\App\Enums\PetSpecies::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
    $sizeOptions = collect(\App\Enums\PetSize::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
@endphp

<x-page :title="__('search.title')" width="max-w-6xl">
    @if ($errors->any())
        <p role="alert" class="rounded-lg border border-red-700 bg-neutral-0 px-4 py-3 text-red-700">{{ __('search.fix_filters') }}</p>
    @endif

    <x-card>
        <form method="GET" action="{{ route('listings.search') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-field name="city" :label="__('search.city')" :value="request('city')" maxlength="60" />
            <x-field name="neighborhood" :label="__('search.neighborhood')" :value="request('neighborhood')" maxlength="60" />
            <x-date-time-field name="starts_at" :label="__('search.starts_at')" :value="request('starts_at')" />
            <x-date-time-field name="ends_at" :label="__('search.ends_at')" :value="request('ends_at')" />
            <x-field name="species" :label="__('search.species')" :value="request('species')" :options="$speciesOptions" :placeholder="__('search.any')" />
            <x-field name="size" :label="__('search.size')" :value="request('size')" :options="$sizeOptions" :placeholder="__('search.any')" />
            <x-field name="pets" type="number" :label="__('search.pets')" :value="request('pets', 1)" min="1" :max="config('hospedapet.max_capacity')" />
            <div class="grid grid-cols-2 gap-2">
                <x-field name="min_price" :label="__('search.min_price')" :value="request('min_price')" inputmode="decimal" />
                <x-field name="max_price" :label="__('search.max_price')" :value="request('max_price')" inputmode="decimal" />
            </div>
            {{-- The amounts are validated in cents, so their messages come under these keys. --}}
            @foreach (['min_price_cents', 'max_price_cents'] as $key)
                @error($key)
                    <p class="text-sm text-red-700 sm:col-span-2 lg:col-span-4">{{ $message }}</p>
                @enderror
            @endforeach
            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input type="checkbox" name="host_food" value="1" @checked(old('host_food', request('host_food'))) class="rounded border-neutral-300 text-primary focus:ring-primary">
                {{ __('search.host_food') }}
            </label>
            <div class="flex items-center justify-end gap-4 sm:col-span-2">
                <a href="{{ route('listings.search') }}" class="text-sm underline">{{ __('search.clear') }}</a>
                <x-button type="submit" class="px-8">{{ __('search.submit') }}</x-button>
            </div>
        </form>
    </x-card>

    <p class="text-neutral-600">{{ trans_choice('search.results', $results->total()) }} {{ __('search.price_note') }}</p>

    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($results as $listing)
            {{-- Only city and neighborhood are public (RN-22). --}}
            <li class="flex flex-col gap-1 rounded-xl bg-neutral-50 p-4 shadow-elevation-3">
                <h2 class="break-words text-lg font-semibold text-ink-surface">
                    <a href="{{ route('listings.show', ['listing' => $listing, ...request()->only(['starts_at', 'ends_at'])]) }}" class="hover:underline">{{ $listing->title }}</a>
                </h2>
                <p class="text-sm text-neutral-600">{{ $listing->neighborhood }}, {{ $listing->city }}, {{ $listing->state }}</p>
                <p class="text-sm text-neutral-600">{{ trans_choice('search.capacity', $listing->capacity) }}</p>
                {{-- RF-28: one decimal place, or "Novo" without reviews. --}}
                <p class="text-sm font-medium text-ink-surface">
                    ★ {{ $listing->reviews_count > 0 ? number_format(round($listing->reviews_avg_rating, 1), 1, ',', '') : __('listings.new') }}
                    @if ($listing->reviews_count > 0)
                        <span class="font-normal text-neutral-600">({{ $listing->reviews_count }})</span>
                    @endif
                </p>
                @if ($listing->food)
                    <p class="text-sm text-secondary">{{ __('search.offers_food') }}</p>
                @endif
                <p class="mt-auto pt-2 text-sm">
                    {{ __('listings.from_price') }}
                    <x-money :cents="Money::withServiceFee($listing->rates->min('daily_rate_cents'))" class="text-lg font-semibold" />
                    {{ __('search.per_day') }}
                </p>
            </li>
        @endforeach
    </ul>

    {{ $results->links() }}
</x-page>
