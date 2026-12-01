@php
    use App\Enums\PetShopPaymentMethod;
    use App\Support\Money;

    $rates = $listing->rates->filter->isPriced()->keyBy(fn ($rate) => "{$rate->species->value}.{$rate->size->value}");
    $chosen = array_map('intval', (array) old('pets', []));
    $hasPetShop = (bool) old('has_pet_shop', false);
    $summaryHtml = $summary === null ? '' : view('bookings.partials.request-summary', ['summary' => $summary])->render();
@endphp

<x-page :title="__('bookings.request.title')" width="max-w-5xl">
    <p class="-mt-4 text-neutral-600">
        <a href="{{ route('listings.show', $listing) }}" class="font-semibold text-ink-surface underline">{{ $listing->title }}</a>
        · {{ $listing->neighborhood }}, {{ $listing->city }}
    </p>

    <x-flash />

    {{-- The summary follows every change of the form; the request is sent only with a current one. --}}
    <div class="grid gap-6 lg:grid-cols-[1fr_340px] lg:items-start"
         x-data="bookingQuote(@js(['url' => route('bookings.request.review', $listing), 'failed' => __('bookings.request.quote_failed'), 'html' => $summaryHtml]))">
        <form id="booking-request" x-ref="form" method="POST" action="{{ route('bookings.request.store', $listing) }}" class="flex flex-col gap-6" @input="schedule()" @change="schedule()">
            @csrf

            <x-card>
                <h2 class="text-lg font-semibold text-ink-surface">{{ __('bookings.request.period') }}</h2>
                <p class="text-sm text-neutral-600">{{ __('bookings.request.period_hint', ['max' => config('hospedapet.max_nights')]) }}</p>
                <x-date-range-field start="starts_at" end="ends_at" :label="__('bookings.request.dates')" :start-value="$startsAt" :end-value="$endsAt" :blocked="$blockedNights" />
            </x-card>

            <x-card>
                <h2 class="text-lg font-semibold text-ink-surface">{{ __('bookings.request.pets') }}</h2>

                @error('pets')
                    <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                @enderror

                @if ($pets->isEmpty())
                    <p class="text-ink">{{ __('bookings.request.no_pets') }}</p>
                    <a href="{{ route('pets.create') }}" class="self-start font-semibold text-ink-surface underline">{{ __('bookings.request.add_pet') }}</a>
                @else
                    <ul class="flex flex-col gap-4">
                        @foreach ($pets as $pet)
                            @php
                                $rate = $rates->get("{$pet->species->value}.{$pet->size->value}");
                                $foodFits = $rate?->offersFood() ?? false;
                                $isChosen = in_array($pet->id, $chosen, true);
                            @endphp

                            <li class="flex flex-col gap-3 rounded-lg border border-neutral-200 bg-neutral-0 p-4" x-data="{ chosen: @js($isChosen) }">
                                <label @class(['flex items-start gap-3', 'opacity-60' => $rate === null])>
                                    <input type="checkbox" name="pets[]" value="{{ $pet->id }}" x-model="chosen" @checked($isChosen) @disabled($rate === null) class="mt-1 size-5 rounded border-neutral-300 text-primary focus:ring-primary">
                                    <span class="flex flex-col">
                                        <span class="font-semibold text-ink-surface">{{ $pet->name }}</span>
                                        <span class="text-sm text-neutral-600">
                                            {{ $pet->species->label() }} · {{ $pet->size->label() }}
                                            @if ($rate)
                                                · <x-money :cents="Money::withServiceFee($rate->daily_rate_cents)" /> {{ __('bookings.request.per_night') }}
                                            @else
                                                · {{ __('bookings.request.not_accepted') }}
                                            @endif
                                        </span>
                                    </span>
                                </label>

                                @error("pets.{$pet->id}")
                                    <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                                @enderror

                                @if ($rate)
                                    <div class="flex flex-col gap-3 pl-8" x-show="chosen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @if (! $isChosen) style="display: none" @endif>
                                        @if ($foodFits)
                                            <fieldset class="flex flex-col gap-1">
                                                <legend class="text-sm font-medium text-ink-surface">{{ __('bookings.request.food') }}</legend>
                                                <label class="flex items-center gap-2">
                                                    <input type="radio" name="food[{{ $pet->id }}]" value="host" @checked(old("food.{$pet->id}") === 'host') class="text-primary focus:ring-primary">
                                                    <span>{{ __('bookings.request.host_food', ['description' => $rate->food_description]) }} (+<x-money :cents="Money::withServiceFee($rate->food_daily_price_cents)" /> {{ __('bookings.request.per_day') }})</span>
                                                </label>
                                                <label class="flex items-center gap-2">
                                                    <input type="radio" name="food[{{ $pet->id }}]" value="own" @checked(old("food.{$pet->id}") === 'own') class="text-primary focus:ring-primary">
                                                    <span>{{ __('bookings.request.own_food') }}</span>
                                                </label>
                                                @error("food.{$pet->id}")
                                                    <p class="text-sm text-red-700">{{ $message }}</p>
                                                @enderror
                                            </fieldset>
                                        @else
                                            <p class="text-sm text-neutral-600">{{ __('bookings.request.brings_own_food') }}</p>
                                        @endif

                                        <x-field type="textarea" name="medication[{{ $pet->id }}]" :label="__('bookings.request.medication')" :placeholder="__('bookings.request.medication_placeholder')" maxlength="1000" rows="2" />
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card>
                <div x-data="{ open: @js($hasPetShop) }" class="flex flex-col gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-ink-surface">{{ __('bookings.pet_shop.title') }}</h2>
                        <p class="text-sm text-neutral-600">{{ __('bookings.pet_shop.hint') }}</p>
                    </div>

                    <input type="hidden" name="has_pet_shop" value="0">
                    <label class="flex items-center gap-3">
                        <input type="checkbox" name="has_pet_shop" value="1" x-model="open" @checked($hasPetShop) class="size-5 rounded border-neutral-300 text-primary focus:ring-primary">
                        <span class="font-medium text-ink">{{ __('bookings.pet_shop.wanted') }}</span>
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2" x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @if (! $hasPetShop) style="display: none" @endif>
                        <x-field name="pet_shop[name]" :label="__('bookings.pet_shop.name')" maxlength="100" />
                        <x-field name="pet_shop[service]" :label="__('bookings.pet_shop.service')" :placeholder="__('bookings.pet_shop.service_placeholder')" maxlength="150" />
                        <div class="sm:col-span-2">
                            <x-field name="pet_shop[address]" :label="__('bookings.pet_shop.address')" maxlength="200" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-date-picker-field name="pet_shop[scheduled_at]" :label="__('bookings.pet_shop.scheduled_day')" :time-label="__('bookings.pet_shop.scheduled_time')" />
                        </div>
                        <x-select-field
                            name="pet_shop[payment_method]"
                            :label="__('bookings.pet_shop.payment_method')"
                            :options="collect(PetShopPaymentMethod::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()"
                            :placeholder="__('listings.manage.choose')"
                        />
                    </div>
                </div>
            </x-card>

        </form>

        <aside class="lg:sticky lg:top-6">
            <x-card>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-ink-surface">{{ __('bookings.request.summary') }}</h2>
                    <svg x-show="state === 'loading'" x-transition.opacity style="display: none" class="size-5 animate-spin text-primary" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                </div>

                <p x-show="state === 'idle'" x-transition.opacity class="text-sm text-neutral-600" @if ($summary !== null) style="display: none" @endif>{{ __('bookings.request.summary_hint') }}</p>
                <p x-show="state === 'error'" x-transition.opacity role="alert" class="text-sm font-medium text-red-700" x-text="message" style="display: none"></p>

                {{-- The amounts stay on screen while the next ones load, faded. --}}
                <div x-show="html !== '' && state !== 'idle' && state !== 'error'" class="flex flex-col gap-4 transition-opacity duration-200" :class="state === 'loading' && 'opacity-50'" @if ($summary === null) style="display: none" @endif>
                    <div x-html="html">{!! $summaryHtml !!}</div>
                    <p class="text-sm text-neutral-600">{{ __('bookings.request.not_charged') }}</p>
                </div>

                <x-button type="submit" form="booking-request" class="w-full" x-bind:disabled="state !== 'ready'" :disabled="$summary === null">{{ __('bookings.request.send') }}</x-button>
            </x-card>
        </aside>
    </div>
</x-page>
