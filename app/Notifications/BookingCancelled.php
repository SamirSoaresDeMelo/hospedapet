<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\Money;

/**
 * A booking was cancelled or withdrawn. The e-mail, with the amounts, goes only when money was involved.
 */
class BookingCancelled extends BookingNotification
{
    protected function event(): string
    {
        return 'cancelled';
    }

    protected function mailsTo(User $user): bool
    {
        return $this->booking->refund_cents !== null;
    }

    /**
     * @return array<string, string>
     */
    protected function parameters(User $user): array
    {
        $share = $this->booking->isHost($user) ? $this->booking->payout_cents : $this->booking->refund_cents;

        return [...parent::parameters($user), 'amount' => Money::format($share ?? 0)];
    }
}
