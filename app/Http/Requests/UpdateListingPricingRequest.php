<?php

namespace App\Http\Requests;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * RF-08 and RF-09: the daily rate of each kind of pet the listing accepts and the food offered.
 * Amounts are typed in reais (80,00) and validated in cents, kept apart from what was typed.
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
        $combinations = collect(PetSpecies::cases())
            ->crossJoin(PetSize::cases())
            ->map(fn (array $pair): string => "{$pair[0]->value}.{$pair[1]->value}");

        return [
            'price_cents' => ['nullable', 'array'],
            'price_cents.*' => ['nullable', 'integer', 'min:1', 'max:'.config('hospedapet.max_daily_rate_cents')],
            'offers_food' => ['required', 'boolean'],
            'food_description' => ['exclude_unless:offers_food,1', 'required', 'string', 'max:150'],
            'food_price_cents' => ['exclude_unless:offers_food,1', 'required', 'integer', 'min:0', 'max:'.config('hospedapet.max_daily_rate_cents')],
            'food_compatibilities' => ['exclude_unless:offers_food,1', 'required', 'array', 'min:1'],
            'food_compatibilities.*' => ['distinct', Rule::in($combinations)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['price_cents.*' => __('listings.pricing.daily_rate')];
    }

    /**
     * @return array<int|string, int|null> cents by rate id
     */
    public function prices(): array
    {
        return $this->validated('price_cents', []);
    }

    /**
     * @return array{description: string, daily_price_cents: int, compatibilities: list<string>}|null
     */
    public function food(): ?array
    {
        if (! $this->boolean('offers_food')) {
            return null;
        }

        $validated = $this->validated();

        return [
            'description' => $validated['food_description'],
            'daily_price_cents' => $validated['food_price_cents'],
            'compatibilities' => array_values($validated['food_compatibilities']),
        ];
    }

    protected function prepareForValidation(): void
    {
        $prices = [];

        foreach ((array) $this->input('prices', []) as $rateId => $typed) {
            $typed = is_scalar($typed) ? trim((string) $typed) : '';
            // An unreadable amount stays as text, so the integer rule reports it next to the field.
            $prices[$rateId] = $typed === '' ? null : (Money::toCents($typed) ?? $typed);
        }

        $this->merge(['price_cents' => $prices]);

        $food = $this->input('food_price');

        if (is_scalar($food) && trim((string) $food) !== '') {
            $this->merge(['food_price_cents' => Money::toCents((string) $food) ?? $food]);
        }
    }
}
