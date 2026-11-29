<?php

namespace App\Support;

/**
 * The amounts of a booking request (RN-05 to RN-07), in cents. V is the base amount and P the
 * price paid by the pet owner.
 */
final readonly class Quote
{
    /**
     * @param  list<QuoteLine>  $lines
     */
    public function __construct(
        public int $nights,
        public array $lines,
        public int $feePercent,
    ) {}

    public function ratesCents(): int
    {
        return array_sum(array_map(fn (QuoteLine $line): int => $line->ratesCents(), $this->lines));
    }

    public function foodCents(): int
    {
        return array_sum(array_map(fn (QuoteLine $line): int => $line->foodCents(), $this->lines));
    }

    /**
     * V (RN-06).
     */
    public function baseCents(): int
    {
        return $this->ratesCents() + $this->foodCents();
    }

    /**
     * P = V × 1,05, rounded half up (RN-07, RN-20).
     */
    public function priceCents(): int
    {
        return Money::withServiceFee($this->baseCents(), $this->feePercent);
    }

    public function feeCents(): int
    {
        return $this->priceCents() - $this->baseCents();
    }
}
