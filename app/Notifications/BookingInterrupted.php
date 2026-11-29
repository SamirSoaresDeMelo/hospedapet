<?php

namespace App\Notifications;

use App\Models\User;

/**
 * The stay was interrupted.
 */
class BookingInterrupted extends BookingNotification
{
    protected function event(): string
    {
        return 'interrupted';
    }

    protected function mailsTo(User $user): bool
    {
        return false;
    }
}
