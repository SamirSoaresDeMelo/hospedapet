<?php

namespace App\Enums;

/**
 * States of ERS section 3.1 and the transitions of section 3.2.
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
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Requested => [self::Accepted, self::Declined, self::Cancelled, self::Expired],
            self::Accepted => [self::Confirmed, self::Cancelled, self::Expired],
            self::Confirmed => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Completed, self::Interrupted],
            default => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Statuses of a booking that still has something to happen.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Requested, self::Accepted, self::Confirmed, self::InProgress];
    }

    public function label(): string
    {
        return __("bookings.statuses.{$this->value}");
    }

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
