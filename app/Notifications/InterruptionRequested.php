<?php

namespace App\Notifications;

/**
 * The host asked to interrupt the stay; the pet owner decides.
 */
class InterruptionRequested extends BookingNotification
{
    protected function event(): string
    {
        return 'interruption_requested';
    }
}
