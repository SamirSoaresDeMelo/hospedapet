<?php

namespace App\Http\Requests;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Pet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pet = $this->route('pet');

        return ! $pet instanceof Pet || $this->user()->can('manage', $pet);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'species' => ['required', Rule::enum(PetSpecies::class)],
            'size' => ['required', Rule::enum(PetSize::class)],
            'breed' => ['nullable', 'string', 'max:60'],
            'age_years' => ['nullable', 'integer', 'between:0,60'],
            'special_needs' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('hospedapet.photo_max_kilobytes')],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }
}
