<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:100', 'unique:'.User::class],
            'phone' => ['required', 'digits_between:10,11'],
            'city' => ['required', 'string', 'max:60'],
            'neighborhood' => ['required', 'string', 'max:60'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Stored without mask: the screen formats it.
        $this->merge(['phone' => preg_replace('/\D/', '', (string) $this->input('phone'))]);
    }
}
