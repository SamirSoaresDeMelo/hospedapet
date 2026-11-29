<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\NotEnoughSlotsException;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use LogicException;

/**
 * RF-17: the simulated payment. The slots are only guaranteed here (RN-12): the capacity is
 * checked with the listing locked, in the same transaction that confirms the booking (RNF-05).
 */
class BookingPaymentService
{
    public function __construct(
        private readonly CapacityService $capacity,
        private readonly BookingLifecycleService $lifecycle,
        private readonly WalletService $wallet,
        private readonly BookingNotifier $notifier,
    ) {}

    /**
     * Confirms the booking and holds P for the platform until the release (RN-18).
     *
     * @throws BusinessRuleException when the booking cannot be paid, or has no room left; in that
     *                               case it stays accepted until it expires or is withdrawn (RN-12)
     */
    public function pay(Booking $booking, User $petOwner): void
    {
        $this->ensurePayable($booking, $petOwner);

        try {
            $this->capacity->reserve($booking, function (Booking $locked) use ($petOwner): void {
                // Checked again with the row locked: the deadline may have passed meanwhile.
                $this->ensurePayable($locked, $petOwner);

                $this->lifecycle->transition($locked, BookingStatus::Confirmed, $petOwner);
                $this->wallet->hold($locked);
                $this->notifier->notify($locked, new BookingConfirmed($locked), 'both');
            });
        } catch (NotEnoughSlotsException) {
            throw new BusinessRuleException('bookings.payment.no_room');
        } catch (LogicException) {
            // A second click arrived after the first one confirmed the booking.
            throw new BusinessRuleException('bookings.invalid_action');
        }
    }

    private function ensurePayable(Booking $booking, User $petOwner): void
    {
        if (! $booking->canBePaidBy($petOwner) || $booking->price_cents === null) {
            throw new BusinessRuleException('bookings.invalid_action');
        }
    }
}
