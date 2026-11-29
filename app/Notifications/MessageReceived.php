<?php

namespace App\Notifications;

use App\Models\User;

/**
 * A new message on the booking. Messages notify only inside the system (RF-30).
 */
class MessageReceived extends BookingNotification
{
    protected function event(): string
    {
        return 'message';
    }

    protected function mailsTo(User $user): bool
    {
        return false;
    }
}
