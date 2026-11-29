<?php

namespace App\Http\Requests;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateListingFoodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('listing'));
    }

    /**
     * RF-09: optional; when offered, a description, a price of zero or more and the combinations.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $combinations = collect(PetSpecies::cases())
            ->crossJoin(PetSize::cases())
            ->map(fn (array $pair): string => "{$pair[0]->value}.{$pair[1]->value}");

        return [
            'offers_food' => ['required', 'boolean'],
            'food_description' => ['exclude_unless:offers_food,1', 'required', 'string', 'max:150'],
            'food_price_cents' => ['exclude_unless:offers_food,1', 'required', 'integer', 'min:0', 'max:'.config('hospedapet.max_daily_rate_cents')],
            'food_compatibilities' => ['exclude_unless:offers_food,1', 'required', 'array', 'min:1'],
            'food_compatibilities.*' => ['distinct', Rule::in($combinations)],
        ];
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
        $typed = $this->input('food_price');

        if (is_scalar($typed) && trim((string) $typed) !== '') {
            // Kept apart from "food_price", so the form shows the amount again exactly as typed.
            $this->merge(['food_price_cents' => Money::toCents((string) $typed) ?? $typed]);
        }
    }
}
