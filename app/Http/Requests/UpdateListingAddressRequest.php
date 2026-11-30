<?php

namespace App\Http\Requests;

use App\Enums\BrazilianState;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * RF-07: the address. Only the neighborhood and the city are public (RN-22).
 */
class UpdateListingAddressRequest extends FormRequest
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
        return [
            'zip_code' => ['required', 'digits:8'],
            'street' => ['required', 'string', 'max:120'],
            'street_number' => ['required', 'string', 'max:10'],
            'neighborhood' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:60'],
            'state' => ['required', Rule::enum(BrazilianState::class)],
        ];
    }

    protected function prepareForValidation(): void
    {
        // The CEP may be typed with its mask (39400-000).
        if (is_string($this->input('zip_code'))) {
            $this->merge(['zip_code' => preg_replace('/\D/', '', $this->input('zip_code'))]);
        }
    }
}
