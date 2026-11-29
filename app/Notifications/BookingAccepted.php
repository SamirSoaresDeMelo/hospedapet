<?php

namespace App\Notifications;

/**
 * The host accepted: the pet owner has 24 hours to pay.
 */
class BookingAccepted extends BookingNotification
{
    protected function event(): string
    {
        return 'accepted';
    }
}
