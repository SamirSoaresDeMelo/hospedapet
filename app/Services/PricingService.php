<?php

namespace App\Services;

use App\Models\Listing;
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

        $lines = [];

        foreach ($choices as $index => $choice) {
            $pet = $choice['pet'];
            $field = 'pets.'.($pet->getKey() ?? $index);
            $rate = $listing->rateFor($pet->species, $pet->size);

            if ($rate === null) {
                throw ValidationException::withMessages([$field => __('bookings.request.pet_not_accepted', ['name' => $pet->name])]);
            }

            $usesHostFood = $choice['uses_host_food'];

            // RN-08: each kind of pet has its own food, when the host offers one.
            if ($usesHostFood && ! $rate->offersFood()) {
                throw ValidationException::withMessages([$field => __('bookings.request.food_not_compatible', ['name' => $pet->name])]);
            }

            $lines[] = new QuoteLine(
                $pet,
                $rate->daily_rate_cents,
                $usesHostFood,
                $usesHostFood ? $rate->food_daily_price_cents : 0,
                $nights,
                $usesHostFood ? $rate->food_description : null,
            );
        }

        return new Quote($nights, $lines, config('hospedapet.service_fee_percent'));
    }
}
