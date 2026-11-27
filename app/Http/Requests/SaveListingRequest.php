<?php

namespace App\Http\Requests;

use App\Enums\BrazilianState;
use App\Models\Listing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        return ! $listing instanceof Listing || $this->user()->can('manage', $listing);
    }

    /**
     * RF-07. Photos are sent one at a time and the status changes through its own actions.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
            'zip_code' => ['required', 'digits:8'],
            'street' => ['required', 'string', 'max:120'],
            'street_number' => ['required', 'string', 'max:10'],
            'neighborhood' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:60'],
            'state' => ['required', Rule::enum(BrazilianState::class)],
            'capacity' => ['required', 'integer', 'between:1,'.config('hospedapet.max_capacity')],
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
