@php
    use App\Enums\PetSize;
    use App\Enums\PetSpecies;
    use App\Support\Money;

    $saved = $listing->rates->keyBy(fn ($rate) => "{$rate->species->value}.{$rate->size->value}");
    $feePercent = config('hospedapet.service_fee_percent');
@endphp

<x-card>
    <section class="flex flex-col gap-4" aria-labelledby="rates-title">
        <div>
            <h2 id="rates-title" class="text-lg font-semibold text-ink-surface">{{ __('listings.rate_manager.title') }}</h2>
            <p class="text-sm text-neutral-600">{{ __('listings.rate_manager.hint', ['fee' => $feePercent]) }}</p>
        </div>

        @error('rates')
            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('listings.rates.update', $listing) }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')

            @foreach (PetSpecies::cases() as $species)
                <fieldset class="flex flex-col gap-3">
                    <legend class="font-semibold text-ink-surface">{{ $species->label() }}</legend>

                    <div class="grid gap-4 sm:grid-cols-3">
                        @foreach (PetSize::cases() as $size)
                            @php
                                $key = "{$species->value}.{$size->value}";
                                $id = "rate_{$species->value}_{$size->value}";
                                $savedCents = $saved->get($key)?->daily_rate_cents;
                                $typed = old("rates.{$key}", $savedCents === null ? '' : number_format($savedCents / 100, 2, ',', '.'));
                            @endphp

                            <div class="flex min-w-0 flex-col gap-1" x-data="moneyField(@js($typed), {{ $feePercent }})">
                                <label for="{{ $id }}" class="text-sm font-medium text-ink-surface">{{ $size->label() }}</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-600">R$</span>
                                    <input
                                        id="{{ $id }}"
                                        type="text"
                                        name="rates[{{ $species->value }}][{{ $size->value }}]"
                                        value="{{ $typed }}"
                                        x-model="value"
                                        inputmode="decimal"
                                        maxlength="12"
                                        placeholder="{{ __('listings.rate_manager.not_accepted') }}"
                                        aria-describedby="{{ $id }}_preview"
                                        class="w-full rounded-lg border-neutral-300 bg-neutral-0 pl-10 text-ink focus:border-primary focus:ring-primary"
                                    >
                                </div>
                                <p id="{{ $id }}_preview" class="text-xs text-neutral-600" aria-live="polite" x-show="priceWithFee" x-transition.opacity @if ($savedCents === null) style="display: none" @endif>
                                    {{ __('listings.rate_manager.owner_sees') }}
                                    <strong x-text="priceWithFee">@if ($savedCents !== null)<x-money :cents="Money::withServiceFee($savedCents)" />@endif</strong>
                                </p>

                                @error("rate_cents.{$key}")
                                    <p class="text-sm text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="flex justify-end">
                <x-button type="submit" class="px-8">{{ __('listings.rate_manager.save') }}</x-button>
            </div>
        </form>
    </section>
</x-card>
