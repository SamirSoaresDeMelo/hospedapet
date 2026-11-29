<?php

namespace App\Http\Requests;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateListingRatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('listing'));
    }

    /**
     * RF-08: one optional daily rate, in cents, for each species and size.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return collect(self::combinations())
            ->mapWithKeys(fn (string $key): array => ["rate_cents.{$key}" => ['nullable', 'integer', 'min:1', 'max:'.config('hospedapet.max_daily_rate_cents')]])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(PetSpecies::cases())
            ->crossJoin(PetSize::cases())
            ->mapWithKeys(fn (array $pair): array => [
                "rate_cents.{$pair[0]->value}.{$pair[1]->value}" => __('listings.rate_manager.attribute', [
                    'species' => mb_strtolower($pair[0]->label()),
                    'size' => mb_strtolower($pair[1]->label()),
                ]),
            ])
            ->all();
    }

    /**
     * Cents by species and size, null for the combinations left blank.
     *
     * @return array<string, array<string, int|null>>
     */
    public function rates(): array
    {
        $validated = $this->validated('rate_cents', []);

        return collect(PetSpecies::cases())
            ->mapWithKeys(fn (PetSpecies $species): array => [$species->value => collect(PetSize::cases())
                ->mapWithKeys(fn (PetSize $size): array => [$size->value => $validated[$species->value][$size->value] ?? null])
                ->all()])
            ->all();
    }

    protected function prepareForValidation(): void
    {
        $typed = $this->input('rates');
        $rates = [];

        foreach (self::combinations() as $key) {
            $value = data_get(is_array($typed) ? $typed : [], $key);
            $value = is_scalar($value) ? trim((string) $value) : '';

            // An unreadable amount stays as text, so the integer rule reports it next to the field.
            data_set($rates, $key, $value === '' ? null : (Money::toCents($value) ?? $value));
        }

        // Kept apart from "rates", so the form shows the amounts again exactly as typed.
        $this->merge(['rate_cents' => $rates]);
    }

    /**
     * @return list<string>
     */
    private static function combinations(): array
    {
        return collect(PetSpecies::cases())
            ->crossJoin(PetSize::cases())
            ->map(fn (array $pair): string => "{$pair[0]->value}.{$pair[1]->value}")
            ->all();
    }
}
