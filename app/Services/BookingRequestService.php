<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\BookingRequested;
use App\Support\BookingRequestData;
use App\Support\Quote;
use App\Support\QuoteLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * RF-14: the pet owner asks for a stay. Nothing is paid and no slot is held until the payment
 * (RN-12); the request only checks that the stay could be accepted at this moment.
 */
class BookingRequestService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly CapacityService $capacity,
        private readonly BookingLifecycleService $lifecycle,
        private readonly BookingNotifier $notifier,
    ) {}

    /**
     * The summary shown before sending (RF-14), with every rule of the request checked.
     *
     * @throws ValidationException naming the field to fix
     */
    public function quote(Listing $listing, User $petOwner, BookingRequestData $data): Quote
    {
        if ((int) $listing->user_id === $petOwner->id) {
            throw ValidationException::withMessages(['listing' => __('bookings.request.own_listing')]);
        }

        if ($listing->status !== ListingStatus::Published) {
            throw ValidationException::withMessages(['listing' => __('bookings.request.listing_unavailable')]);
        }

        $pets = $petOwner->pets()->active()->whereKey($data->petIds)->get()->keyBy('id');

        if ($pets->count() !== count($data->petIds)) {
            throw ValidationException::withMessages(['pets' => __('bookings.request.invalid_pets')]);
        }

        if ($pets->count() > $listing->capacity) {
            throw ValidationException::withMessages(['pets' => trans_choice('bookings.request.too_many_pets', $listing->capacity)]);
        }

        $choices = [];

        foreach ($data->petIds as $petId) {
            $pet = $pets[$petId];
            $choice = $data->foodChoices[$petId] ?? null;

            // RN-08: a compatible pet needs an explicit choice; an incompatible one brings its own food.
            if ($choice === null && $listing->rateFor($pet->species, $pet->size)?->offersFood()) {
                throw ValidationException::withMessages(["food.{$petId}" => __('bookings.request.choose_food', ['name' => $pet->name])]);
            }

            $choices[] = ['pet' => $pet, 'uses_host_food' => $choice === 'host'];
        }

        $quote = $this->pricing->quote($listing, $data->startsAt, $data->endsAt, $choices);

        if ($this->capacity->isBlocked($listing, $data->startsAt, $data->endsAt)) {
            throw ValidationException::withMessages(['starts_at' => __('bookings.request.period_blocked')]);
        }

        if (! $this->capacity->isAvailable($listing, $data->startsAt, $data->endsAt, $pets->count())) {
            throw ValidationException::withMessages(['starts_at' => __('bookings.request.no_room')]);
        }

        $petShopAt = $data->petShop['scheduled_at'] ?? null;

        if ($petShopAt !== null && ($petShopAt < $data->startsAt || $petShopAt > $data->endsAt)) {
            throw ValidationException::withMessages(['pet_shop.scheduled_at' => __('bookings.request.pet_shop_outside_stay')]);
        }

        return $quote;
    }

    /**
     * Sends the request with the amounts of the quote copied into it (RN-24).
     *
     * @throws ValidationException naming the field to fix
     */
    public function request(Listing $listing, User $petOwner, BookingRequestData $data): Booking
    {
        $quote = $this->quote($listing, $petOwner, $data);

        return DB::transaction(function () use ($listing, $petOwner, $data, $quote): Booking {
            $responseDue = now()->toImmutable()->addHours(config('hospedapet.response_hours'));

            $booking = Booking::create([
                'listing_id' => $listing->id,
                'pet_owner_id' => $petOwner->id,
                'host_id' => $listing->user_id,
                'starts_at' => $data->startsAt,
                'ends_at' => $data->endsAt,
                'nights' => $quote->nights,
                'base_amount_cents' => $quote->baseCents(),
                'price_cents' => $quote->priceCents(),
                'service_fee_percent' => $quote->feePercent,
                // RN-11: 48 hours, or the check in if it comes first.
                'response_due_at' => $responseDue->min($data->startsAt),
            ]);

            foreach ($quote->lines as $line) {
                $booking->pets()->attach($line->pet->id, $this->petValues($line, $data));
            }

            if ($data->petShop !== null) {
                $booking->petShop()->create($data->petShop);
            }

            $this->lifecycle->open($booking, $petOwner);
            $this->notifier->notify($booking, new BookingRequested($booking), 'host');

            return $booking;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function petValues(QuoteLine $line, BookingRequestData $data): array
    {
        return [
            'species' => $line->pet->species,
            'size' => $line->pet->size,
            'daily_rate_cents' => $line->dailyRateCents,
            'uses_host_food' => $line->usesHostFood,
            'food_daily_price_cents' => $line->usesHostFood ? $line->foodDailyCents : null,
            'food_description' => $line->foodDescription,
            'medication_instructions' => $data->medication[$line->pet->id] ?? null,
        ];
    }
}
