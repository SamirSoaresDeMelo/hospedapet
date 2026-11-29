<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Who may act on a booking (RNF-04). Roles come from the booking itself (RN-01); whether the
 * current state allows the action is decided by BookingCancellationService.
 */
class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->isPetOwner($user) || $booking->isHost($user);
    }

    /**
     * RF-15: only the host of the listing answers a request.
     */
    public function respond(User $user, Booking $booking): bool
    {
        return $booking->isHost($user);
    }

    /**
     * RF-17: only the pet owner pays.
     */
    public function pay(User $user, Booking $booking): bool
    {
        return $booking->isPetOwner($user);
    }

    /**
     * RF-21: only the pet owner confirms the return of the pet.
     */
    public function confirmReturn(User $user, Booking $booking): bool
    {
        return $booking->isPetOwner($user);
    }

    /**
     * RN-21: only the pet owner reviews.
     */
    public function review(User $user, Booking $booking): bool
    {
        return $booking->isPetOwner($user);
    }

    public function withdraw(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    /**
     * RF-19, and the answer to a request of the host (RF-20).
     */
    public function interrupt(User $user, Booking $booking): bool
    {
        return $booking->isPetOwner($user);
    }

    public function requestInterruption(User $user, Booking $booking): bool
    {
        return $booking->isHost($user);
    }
}
