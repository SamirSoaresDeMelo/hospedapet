<?php

namespace App\Notifications;

use App\Models\User;

/**
 * The stay ended. The pet owner is reminded to confirm the return.
 */
class StayCompleted extends BookingNotification
{
    protected function event(): string
    {
        return 'completed';
    }

    protected function mailsTo(User $user): bool
    {
        return $this->booking->isPetOwner($user);
    }
}
