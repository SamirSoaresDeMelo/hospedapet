<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingRate;
use App\Models\Pet;
use App\Support\Quote;
use App\Support\QuoteLine;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * RN-04 to RN-08: the amounts of a booking request, from the listing values of the moment.
 * The caller copies them into the booking, so later changes to the listing do not affect it (RN-24).
 */
class PricingService
{
    /**
     * RN-05: a night is up to 24 hours of stay, with a minimum of one.
     */
    public static function nights(CarbonInterface $startsAt, CarbonInterface $endsAt): int
    {
        return max(1, (int) ceil($startsAt->diffInMinutes($endsAt) / (24 * 60)));
    }

    /**
     * @param  list<array{pet: Pet, uses_host_food: bool}>  $choices  each pet and its food choice (RN-08)
     *
     * @throws ValidationException when the stay is too long, a pet has no rate or the food does not fit it
     */
    public function quote(Listing $listing, CarbonInterface $startsAt, CarbonInterface $endsAt, array $choices): Quote
    {
        $nights = self::nights($startsAt, $endsAt);
        $maximum = config('hospedapet.max_nights');

        if ($nights > $maximum) {
            throw ValidationException::withMessages(['ends_at' => __('bookings.request.too_long', ['max' => $maximum])]);
        }

        $food = $listing->food;
        $lines = [];

        foreach ($choices as $index => $choice) {
            $pet = $choice['pet'];
            $field = 'pets.'.($pet->getKey() ?? $index);
            $rate = $listing->rates->first(fn (ListingRate $rate): bool => $rate->isPriced() && $rate->species === $pet->species && $rate->size === $pet->size);

            if ($rate === null) {
                throw ValidationException::withMessages([$field => __('bookings.request.pet_not_accepted', ['name' => $pet->name])]);
            }

            $usesHostFood = $choice['uses_host_food'];

            if ($usesHostFood && ! $food?->isCompatibleWith($pet->species, $pet->size)) {
                throw ValidationException::withMessages([$field => __('bookings.request.food_not_compatible', ['name' => $pet->name])]);
            }

            $lines[] = new QuoteLine($pet, $rate->daily_rate_cents, $usesHostFood, $usesHostFood ? $food->daily_price_cents : 0, $nights);
        }

        return new Quote($nights, $lines, config('hospedapet.service_fee_percent'));
    }
}
