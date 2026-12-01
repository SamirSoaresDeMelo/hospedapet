{{-- Step "Valores": for each kind of pet, its daily rate (RF-08) and its own food (RF-09, RN-08). Expects $listing. --}}
@php
    use App\Enums\PetSize;
    use App\Enums\PetSpecies;

    $rates = $listing->rates->sortBy(fn ($rate) => array_search($rate->species, PetSpecies::cases(), true).array_search($rate->size, PetSize::cases(), true));
@endphp

@if ($rates->isEmpty())
    <x-card class="items-center text-center">
        <p class="text-ink">{{ __('listings.pricing.needs_pets') }}</p>
        <x-button class="px-6" x-on:click="$dispatch('open-section', 'pets')">{{ __('listings.pricing.go_to_pets') }}</x-button>
    </x-card>
@else
    <x-ajax-form :action="route('listings.pricing.update', $listing)" method="PUT" class="flex flex-col gap-6">
        <div>
            <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.pricing.title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.pricing.hint') }}</p>
            <p data-error-for="*" class="text-sm text-red-700 empty:hidden"></p>
        </div>

        @foreach ($rates as $rate)
            @php($type = $rate->species->label().' · '.mb_strtolower($rate->size->label()))
            <x-card x-data="{ offers: {{ $rate->offersFood() ? 'true' : 'false' }} }">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-full bg-primary-light text-primary" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="6" cy="10" r="2" /><circle cx="10" cy="6" r="2" /><circle cx="14" cy="6" r="2" /><circle cx="18" cy="10" r="2" /><path d="M12 11c-3 0-6 4.5-6 7a2 2 0 0 0 2 2c1.5 0 2.5-1 4-1s2.5 1 4 1a2 2 0 0 0 2-2c0-2.5-3-7-6-7z" /></svg>
                    </span>
                    <h3 class="text-lg font-semibold text-ink-surface">{{ $type }}</h3>
                </div>

                <div class="sm:max-w-[16rem]">
                    <x-money-field name="prices[{{ $rate->id }}]" :label="__('listings.pricing.daily_rate_label')" :cents="$rate->daily_rate_cents"
                                   :placeholder="__('listings.pricing.placeholder')" :error-key="'price_cents.'.$rate->id" />
                </div>

                {{-- RN-08: optional; the pet owner chooses between this food and the pet's own. --}}
                <div class="flex flex-col gap-4 border-t border-neutral-200 pt-4">
                    {{-- Sent when the switch is off; the checked switch comes after it and wins. --}}
                    <input type="hidden" name="food[{{ $rate->id }}][offers]" value="0">
                    <x-switch name="food[{{ $rate->id }}][offers]" :checked="$rate->offersFood()" :label="__('listings.pricing.offers_food')" x-model="offers" />

                    <div class="grid gap-4 sm:grid-cols-[1fr_16rem]" x-show="offers"
                         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                         @unless ($rate->offersFood()) style="display: none" @endunless>
                        <x-field name="food[{{ $rate->id }}][description]" :label="__('listings.food_manager.description')" :value="$rate->food_description"
                                 :placeholder="__('listings.food_manager.description_placeholder')" maxlength="150" fresh />
                        <x-money-field name="food[{{ $rate->id }}][price]" :label="__('listings.food_manager.daily_price')" :cents="$rate->food_daily_price_cents"
                                       :placeholder="__('listings.pricing.food_placeholder')" :error-key="'food.'.$rate->id.'.price_cents'" />
                    </div>
                </div>
            </x-card>
        @endforeach

        <div class="flex justify-end">
            <x-button type="submit" class="px-8" x-bind:disabled="sending">{{ __('listings.pricing.save') }}</x-button>
        </div>
    </x-ajax-form>
@endif
