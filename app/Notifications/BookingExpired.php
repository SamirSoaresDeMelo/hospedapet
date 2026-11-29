<?php

namespace App\Notifications;

use App\Models\User;

/**
 * A request or an accepted booking expired. Only the pet owner gets the e-mail.
 */
class BookingExpired extends BookingNotification
{
    protected function event(): string
    {
        return 'expired';
    }

    protected function mailsTo(User $user): bool
    {
        return $this->booking->isPetOwner($user);
    }
}
