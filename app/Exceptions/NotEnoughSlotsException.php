<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * RN-03: the listing has no room for the pets of a booking in its period.
 */
class NotEnoughSlotsException extends RuntimeException
{
    public function __construct(public readonly int $bookingId)
    {
        parent::__construct("Not enough slots for booking {$bookingId}");
    }
}
