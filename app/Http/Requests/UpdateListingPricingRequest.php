<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * RF-08, RF-09 and RN-08: for each kind of pet the listing accepts, its daily rate and the food
 * offered to it, if any. Amounts are typed in reais (80,00) and validated in cents, kept apart
 * from what was typed. Everything is keyed by the rate id.
 */
class UpdateListingPricingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('listing'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maximum = 'max:'.config('hospedapet.max_daily_rate_cents');

        return [
            'price_cents' => ['nullable', 'array'],
            'price_cents.*' => ['nullable', 'integer', 'min:1', $maximum],
            'food' => ['nullable', 'array'],
            'food.*.offers' => ['required', 'boolean'],
            'food.*.description' => ['exclude_unless:food.*.offers,1', 'required', 'string', 'max:150'],
            'food.*.price_cents' => ['exclude_unless:food.*.offers,1', 'required', 'integer', 'min:0', $maximum],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'price_cents.*' => __('listings.pricing.daily_rate'),
            'food.*.description' => __('listings.food_manager.description'),
            'food.*.price_cents' => __('listings.food_manager.daily_price'),
        ];
    }

    /**
     * What each rate becomes; a rate left out of the form keeps its values.
     *
     * @return array<int|string, array{daily_rate_cents: int|null, food_description: string|null, food_daily_price_cents: int|null}>
     */
    public function rates(): array
    {
        $validated = $this->validated();
        $prices = $validated['price_cents'] ?? [];
        $foods = $validated['food'] ?? [];
        $rates = [];

        foreach (array_unique([...array_keys($prices), ...array_keys($foods)]) as $rateId) {
            $food = $foods[$rateId] ?? null;
            $offers = (bool) ($food['offers'] ?? false);

            $rates[$rateId] = [
                'daily_rate_cents' => $prices[$rateId] ?? null,
                'food_description' => $offers ? $food['description'] : null,
                'food_daily_price_cents' => $offers ? $food['price_cents'] : null,
            ];
        }

        return $rates;
    }

    protected function prepareForValidation(): void
    {
        $prices = [];

        foreach ((array) $this->input('prices', []) as $rateId => $typed) {
            $prices[$rateId] = $this->cents($typed);
        }

        $foods = [];

        foreach ((array) $this->input('food', []) as $rateId => $food) {
            $food = (array) $food;
            $foods[$rateId] = [...$food, 'price_cents' => $this->cents($food['price'] ?? null)];
        }

        $this->merge(['price_cents' => $prices, 'food' => $foods]);
    }

    /**
     * An unreadable amount stays as text, so the integer rule reports it next to the field.
     */
    private function cents(mixed $typed): int|string|null
    {
        $typed = is_scalar($typed) ? trim((string) $typed) : '';

        return $typed === '' ? null : (Money::toCents($typed) ?? $typed);
    }
}
