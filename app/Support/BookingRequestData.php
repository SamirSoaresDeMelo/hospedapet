<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * What the pet owner fills in to request a booking (RF-14), already validated.
 */
final readonly class BookingRequestData
{
    /**
     * @param  list<int>  $petIds
     * @param  array<int, string>  $foodChoices  "host" or "own" by pet id (RN-08)
     * @param  array<int, string>  $medication  instructions by pet id (RN-09)
     * @param  array{name: string, address: string, scheduled_at: CarbonImmutable, service: string, payment_method: string}|null  $petShop  RN-10
     */
    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public array $petIds,
        public array $foodChoices = [],
        public array $medication = [],
        public ?array $petShop = null,
    ) {}
}
