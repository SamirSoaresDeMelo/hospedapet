<?php

namespace App\Support;

/**
 * How the amount paid for a booking is divided (RN-19), in cents.
 */
final readonly class Shares
{
    public function __construct(
        public int $refund,
        public int $payout,
        public int $fee,
    ) {}
}
