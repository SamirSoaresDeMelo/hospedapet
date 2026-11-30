<?php

namespace App\Http\Requests;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Services\ListingSearchService;
use App\Support\LocalDateTime;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchListingsRequest extends FormRequest
{
    /**
     * A GET form: errors go back to the search page itself instead of the previous URL.
     */
    protected $redirectRoute = 'listings.search';

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'city' => ['nullable', 'string', 'max:60'],
            'neighborhood' => ['nullable', 'string', 'max:60'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:now', 'required_with:ends_at'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:starts_at', 'required_with:starts_at'],
            'species' => ['nullable', Rule::enum(PetSpecies::class)],
            'size' => ['nullable', Rule::enum(PetSize::class)],
            'pets' => ['nullable', 'integer', 'between:1,'.config('hospedapet.max_capacity')],
            'min_price_cents' => ['nullable', 'integer', 'min:0'],
            'max_price_cents' => ['nullable', 'integer', 'min:0', ...($this->filled('min_price_cents') ? ['gte:min_price_cents'] : [])],
            'host_food' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(ListingSearchService::SORTS)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => LocalDateTime::fromTyped($this->input($field))]);
            }
        }

        foreach (['min_price', 'max_price'] as $field) {
            if ($this->filled($field)) {
                // An unreadable amount stays as text, so the integer rule reports it.
                $this->merge(["{$field}_cents" => Money::toCents($this->input($field)) ?? $this->input($field)]);
            }
        }
    }
}
