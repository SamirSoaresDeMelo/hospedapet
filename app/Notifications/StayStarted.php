<?php

namespace App\Notifications;

/**
 * The check in was reached.
 */
class StayStarted extends BookingNotification
{
    protected function event(): string
    {
        return 'started';
    }
}
