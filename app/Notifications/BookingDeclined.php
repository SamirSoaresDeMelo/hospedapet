<?php

namespace App\Notifications;

/**
 * The host declined the request.
 */
class BookingDeclined extends BookingNotification
{
    protected function event(): string
    {
        return 'declined';
    }
}
