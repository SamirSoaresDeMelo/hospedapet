<?php

namespace App\Http\Requests;

use App\Enums\PetShopPaymentMethod;
use App\Support\BookingRequestData;
use App\Support\LocalDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * RF-14. Used both to show the summary and to send the request, so the two see the same data.
 */
class StoreBookingRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'pets' => ['required', 'array', 'min:1'],
            'pets.*' => ['integer', 'distinct', Rule::exists('pets', 'id')->where('user_id', $this->user()->id)->whereNull('archived_at')],
            'food' => ['nullable', 'array'],
            'food.*' => ['nullable', Rule::in(['host', 'own'])],
            'medication' => ['nullable', 'array'],
            'medication.*' => ['nullable', 'string', 'max:1000'],
            'has_pet_shop' => ['nullable', 'boolean'],
            'pet_shop.name' => ['exclude_unless:has_pet_shop,1', 'required', 'string', 'max:100'],
            'pet_shop.address' => ['exclude_unless:has_pet_shop,1', 'required', 'string', 'max:200'],
            'pet_shop.scheduled_at' => ['exclude_unless:has_pet_shop,1', 'required', 'date_format:Y-m-d\TH:i'],
            'pet_shop.service' => ['exclude_unless:has_pet_shop,1', 'required', 'string', 'max:150'],
            'pet_shop.payment_method' => ['exclude_unless:has_pet_shop,1', 'required', Rule::enum(PetShopPaymentMethod::class)],
        ];
    }

    public function toData(): BookingRequestData
    {
        $validated = $this->validated();
        $petIds = array_map('intval', $validated['pets']);
        $forChosenPets = fn (array $values): array => array_filter(
            array_intersect_key($values, array_flip($petIds)),
            fn (?string $value): bool => filled($value),
        );

        $petShop = null;

        if ($this->boolean('has_pet_shop')) {
            $petShop = [
                ...$validated['pet_shop'],
                'scheduled_at' => CarbonImmutable::parse($validated['pet_shop']['scheduled_at']),
            ];
        }

        return new BookingRequestData(
            CarbonImmutable::parse($validated['starts_at']),
            CarbonImmutable::parse($validated['ends_at']),
            $petIds,
            $forChosenPets($validated['food'] ?? []),
            array_map('trim', $forChosenPets($validated['medication'] ?? [])),
            $petShop,
        );
    }

    protected function prepareForValidation(): void
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => LocalDateTime::fromTyped($this->input($field))]);
            }
        }

        $petShop = $this->input('pet_shop');

        if (is_array($petShop) && is_string($petShop['scheduled_at'] ?? null)) {
            $this->merge(['pet_shop' => [...$petShop, 'scheduled_at' => LocalDateTime::fromTyped($petShop['scheduled_at'])]]);
        }
    }
}
