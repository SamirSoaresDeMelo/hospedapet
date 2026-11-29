<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\User;

/**
 * Writes bookings.status together with its history (RNF-12). Callers lock the booking row.
 */
class BookingLifecycleService
{
    public function transition(Booking $booking, BookingStatus $target, ?User $actor, ?string $reason = null): void
    {
        $current = $booking->status;

        if (! $current->canTransitionTo($target)) {
            throw new BusinessRuleException('bookings.invalid_action');
        }

        $booking->status = $target;
        $booking->save();

        $this->record($booking, $current, $actor, $reason);
    }

    /**
     * RF-22: the first event of the history, when the pet owner sends the request.
     */
    public function open(Booking $booking, User $petOwner): void
    {
        $this->record($booking, null, $petOwner, null);
    }

    /**
     * Records something that happened without changing the status, such as an interruption request.
     */
    public function note(Booking $booking, ?User $actor, string $reason): void
    {
        $this->record($booking, $booking->status, $actor, $reason);
    }

    private function record(Booking $booking, ?BookingStatus $from, ?User $actor, ?string $reason): void
    {
        $booking->events()->create([
            'from_status' => $from,
            'to_status' => $booking->status,
            'actor_id' => $actor?->id,
            'reason' => $reason,
            'occurred_at' => now(),
        ]);
    }
}
