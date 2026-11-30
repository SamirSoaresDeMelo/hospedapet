{{-- Step "Valores": the daily rate of each kind of pet (RF-08) and the food offered (RF-09). Expects $listing. --}}
@php
    use App\Enums\PetSize;
    use App\Support\Money;

    $rates = $listing->rates->sortBy(fn ($rate) => $rate->species->value.array_search($rate->size, PetSize::cases(), true));
    $food = $listing->food;
    $feePercent = config('hospedapet.service_fee_percent');
    $compatible = $food?->compatibilities->map(fn ($item) => "{$item->species->value}.{$item->size->value}")->all() ?? [];
    $typed = fn (?int $cents) => $cents === null ? '' : number_format($cents / 100, 2, ',', '.');
@endphp

@if ($rates->isEmpty())
    <x-card class="items-center text-center">
        <p class="text-ink">{{ __('listings.pricing.needs_pets') }}</p>
        <x-button class="px-6" x-on:click="$dispatch('open-section', 'pets')">{{ __('listings.pricing.go_to_pets') }}</x-button>
    </x-card>
@else
    <x-ajax-form :action="route('listings.pricing.update', $listing)" method="PUT" class="flex flex-col gap-6" x-data="{ offers: @js($food !== null) }">
        <x-card>
            <div>
                <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.rate_manager.title') }}</h2>
                <p class="text-sm text-neutral-600">{{ __('listings.rate_manager.hint', ['fee' => $feePercent]) }}</p>
            </div>
            <p data-error-for="*" class="text-sm text-red-700 empty:hidden"></p>

            <ul class="flex flex-col divide-y divide-neutral-200">
                @foreach ($rates as $rate)
                    @php($key = "{$rate->species->value}.{$rate->size->value}")
                    <li class="grid items-start gap-3 py-4 sm:grid-cols-[1fr_12rem]" x-data="moneyField(@js($typed($rate->daily_rate_cents)), {{ $feePercent }})">
                        <div>
                            <p class="font-semibold text-ink-surface">{{ $rate->species->label() }} · {{ $rate->size->label() }}</p>
                            <label class="mt-1 flex items-center gap-2 text-sm text-ink" x-show="offers" x-transition.opacity @if (! $food) style="display: none" @endif>
                                <input type="checkbox" name="food_compatibilities[]" value="{{ $key }}" @checked(in_array($key, $compatible, true)) class="size-4 rounded border-neutral-300 text-primary focus:ring-primary">
                                {{ __('listings.pricing.takes_host_food') }}
                            </label>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="price_{{ $rate->id }}" class="sr-only">{{ __('listings.pricing.daily_rate_of', ['type' => $rate->species->label().' '.mb_strtolower($rate->size->label())]) }}</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-600">R$</span>
                                <input id="price_{{ $rate->id }}" type="text" name="prices[{{ $rate->id }}]" x-model="value" value="{{ $typed($rate->daily_rate_cents) }}" inputmode="decimal" maxlength="12"
                                       placeholder="{{ __('listings.pricing.placeholder') }}" class="w-full rounded-lg border-neutral-300 bg-neutral-0 pl-10 text-ink focus:border-primary focus:ring-primary"
                                       x-on:input="$el.value = $el.value.replace(/[^\d.,]/g, '')">
                            </div>
                            <p class="text-xs text-neutral-600" x-show="priceWithFee" x-transition.opacity @if ($rate->daily_rate_cents === null) style="display: none" @endif>
                                {{ __('listings.rate_manager.owner_sees') }} <strong x-text="priceWithFee">@if ($rate->isPriced())<x-money :cents="Money::withServiceFee($rate->daily_rate_cents)" />@endif</strong>
                            </p>
                            <p data-error-for="price_cents.{{ $rate->id }}" class="text-sm text-red-700 empty:hidden"></p>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p data-error-for="food_compatibilities" class="text-sm text-red-700 empty:hidden"></p>
        </x-card>

        {{-- RF-09 and RN-08: optional; each compatible pet may take it, for the price per day. --}}
        <x-card>
            <div>
                <h2 class="text-xl font-semibold text-ink-surface">{{ __('listings.food_manager.title') }}</h2>
                <p class="text-sm text-neutral-600">{{ __('listings.food_manager.hint') }}</p>
            </div>

            <input type="hidden" name="offers_food" :value="offers ? 1 : 0" value="{{ $food ? 1 : 0 }}">
            <button type="button" role="switch" :aria-checked="offers" x-on:click="offers = ! offers" class="flex items-center gap-3 self-start">
                <span class="relative h-7 w-12 rounded-full transition-colors duration-200" :class="offers ? 'bg-secondary' : 'bg-neutral-300'">
                    <span class="absolute top-1 size-5 rounded-full bg-neutral-0 shadow transition-all duration-200" :class="offers ? 'left-6' : 'left-1'"></span>
                </span>
                <span class="font-medium text-ink">{{ __('listings.food_manager.offers_food') }}</span>
            </button>

            <div class="grid gap-4 sm:grid-cols-[1fr_12rem]" x-show="offers" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" @if (! $food) style="display: none" @endif>
                <x-field name="food_description" :label="__('listings.food_manager.description')" :value="$food?->description" :placeholder="__('listings.food_manager.description_placeholder')" maxlength="150" />
                <div class="flex flex-col gap-1" x-data="moneyField(@js($typed($food?->daily_price_cents)), {{ $feePercent }})">
                    <label for="food_price" class="text-sm font-medium text-ink-surface">{{ __('listings.food_manager.daily_price') }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-600">R$</span>
                        <input id="food_price" type="text" name="food_price" x-model="value" value="{{ $typed($food?->daily_price_cents) }}" inputmode="decimal" maxlength="12" placeholder="{{ __('listings.pricing.food_placeholder') }}"
                               class="w-full rounded-lg border-neutral-300 bg-neutral-0 pl-10 text-ink focus:border-primary focus:ring-primary" x-on:input="$el.value = $el.value.replace(/[^\d.,]/g, '')">
                    </div>
                    <p class="text-xs text-neutral-600" x-show="priceWithFee" style="display: none">{{ __('listings.rate_manager.owner_sees') }} <strong x-text="priceWithFee"></strong></p>
                    <p data-error-for="food_price_cents" class="text-sm text-red-700 empty:hidden"></p>
                </div>
                <p class="text-sm text-neutral-600 sm:col-span-2">{{ __('listings.pricing.food_compatible_hint') }}</p>
            </div>
        </x-card>

        <div class="flex justify-end">
            <x-button type="submit" class="px-8" x-bind:disabled="sending">{{ __('listings.pricing.save') }}</x-button>
        </div>
    </x-ajax-form>
@endif
