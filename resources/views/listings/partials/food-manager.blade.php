@php
    $food = $listing->food;
    $feePercent = config('hospedapet.service_fee_percent');
    $accepted = $listing->rates->map(fn ($rate) => [
        'key' => "{$rate->species->value}.{$rate->size->value}",
        'label' => $rate->species->label().' '.mb_strtolower($rate->size->label()),
    ]);
    $checked = old('food_compatibilities', $food?->compatibilities->map(fn ($item) => "{$item->species->value}.{$item->size->value}")->all() ?? []);
    $offers = (bool) old('offers_food', $food !== null);
    $typedPrice = old('food_price', $food === null ? '' : number_format($food->daily_price_cents / 100, 2, ',', '.'));
@endphp

<x-card>
    <section class="flex flex-col gap-4" aria-labelledby="food-title">
        <div>
            <h2 id="food-title" class="text-lg font-semibold text-ink-surface">{{ __('listings.food_manager.title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.food_manager.hint') }}</p>
        </div>

        @if ($accepted->isEmpty())
            <p class="text-sm text-neutral-600">{{ __('listings.food_manager.needs_rates') }}</p>
        @else
            <form method="POST" action="{{ route('listings.food.update', $listing) }}" class="flex flex-col gap-4" x-data="{ offers: @js($offers) }">
                @csrf
                @method('PUT')

                <input type="hidden" name="offers_food" value="0">
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="offers_food" value="1" x-model="offers" @checked($offers) class="size-5 rounded border-neutral-300 text-primary focus:ring-primary">
                    <span class="font-medium text-ink">{{ __('listings.food_manager.offers_food') }}</span>
                </label>

                <div class="flex flex-col gap-4" x-show="offers" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @if (! $offers) style="display: none" @endif>
                    <x-field name="food_description" :label="__('listings.food_manager.description')" :value="$food?->description" :placeholder="__('listings.food_manager.description_placeholder')" maxlength="150" />

                    <div class="flex min-w-0 flex-col gap-1 sm:max-w-xs" x-data="moneyField(@js($typedPrice), {{ $feePercent }})">
                        <label for="food_price" class="text-sm font-medium text-ink-surface">{{ __('listings.food_manager.daily_price') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-600">R$</span>
                            <input id="food_price" type="text" name="food_price" value="{{ $typedPrice }}" x-model="value" inputmode="decimal" maxlength="12" class="w-full rounded-lg border-neutral-300 bg-neutral-0 pl-10 text-ink focus:border-primary focus:ring-primary">
                        </div>
                        <p class="text-xs text-neutral-600" aria-live="polite" x-show="priceWithFee" x-transition.opacity style="display: none">
                            {{ __('listings.rate_manager.owner_sees') }} <strong x-text="priceWithFee"></strong>
                        </p>
                        @error('food_price_cents')
                            <p class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <fieldset class="flex flex-col gap-2">
                        <legend class="text-sm font-medium text-ink-surface">{{ __('listings.food_manager.compatibilities') }}</legend>
                        <div class="flex flex-wrap gap-x-6 gap-y-2">
                            @foreach ($accepted as $combination)
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="food_compatibilities[]" value="{{ $combination['key'] }}" @checked(in_array($combination['key'], $checked, true)) class="size-5 rounded border-neutral-300 text-primary focus:ring-primary">
                                    <span class="text-ink">{{ $combination['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('food_compatibilities')
                            <p class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </fieldset>
                </div>

                <div class="flex justify-end">
                    <x-button type="submit" class="px-8">{{ __('listings.food_manager.save') }}</x-button>
                </div>
            </form>
        @endif
    </section>
</x-card>
