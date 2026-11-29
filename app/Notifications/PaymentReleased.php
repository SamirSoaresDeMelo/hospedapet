<?php

namespace App\Notifications;

use App\Models\User;

/**
 * The held payment was released. Only the host gets the e-mail.
 */
class PaymentReleased extends BookingNotification
{
    protected function event(): string
    {
        return 'released';
    }

    protected function mailsTo(User $user): bool
    {
        return $this->booking->isHost($user);
    }
}
