<?php

namespace App\Support;

use App\Models\Pet;

/**
 * One pet of a booking quote, with the values copied from the listing (RN-24), in cents.
 */
final readonly class QuoteLine
{
    public function __construct(
        public Pet $pet,
        public int $dailyRateCents,
        public bool $usesHostFood,
        public int $foodDailyCents,
        public int $nights,
        public ?string $foodDescription = null,
    ) {}

    public function ratesCents(): int
    {
        return $this->dailyRateCents * $this->nights;
    }

    public function foodCents(): int
    {
        return $this->usesHostFood ? $this->foodDailyCents * $this->nights : 0;
    }
}
