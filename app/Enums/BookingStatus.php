<?php

namespace App\Enums;

/**
 * States of ERS section 3.1. The transitions between them belong to the booking lifecycle.
 */
enum BookingStatus: string
{
    case Requested = 'requested';
    case Accepted = 'accepted';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Interrupted = 'interrupted';
    case Declined = 'declined';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /**
     * RN-03: only these statuses hold slots. Cancelling or interrupting frees them at once.
     *
     * @return list<self>
     */
    public static function occupyingSlots(): array
    {
        return [self::Confirmed, self::InProgress];
    }

    public function occupiesSlots(): bool
    {
        return in_array($this, self::occupyingSlots(), true);
    }
}
