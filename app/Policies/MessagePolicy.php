<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * RF-25 and RNF-04: only the two parties of a booking read and write its messages.
 */
class MessagePolicy
{
    public function create(User $user, Booking $booking): bool
    {
        return $booking->isPetOwner($user) || $booking->isHost($user);
    }
}
