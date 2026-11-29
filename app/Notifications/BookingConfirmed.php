<?php

namespace App\Notifications;

/**
 * The payment confirmed the booking.
 */
class BookingConfirmed extends BookingNotification
{
    protected function event(): string
    {
        return 'confirmed';
    }
}
