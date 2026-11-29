<?php

namespace App\Notifications;

/**
 * A new request reaches the host.
 */
class BookingRequested extends BookingNotification
{
    protected function event(): string
    {
        return 'requested';
    }
}
