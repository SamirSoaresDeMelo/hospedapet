<?php

namespace App\Support;

use App\Models\Listing;
use App\Models\ListingRate;

/**
 * What a listing needs before it is published (RF-07, RF-08), step by step of the editor.
 */
final readonly class ListingChecklist
{
    /**
     * @param  array<string, bool>  $items  done or not, by key, in the order of the editor
     */
    private function __construct(public array $items) {}

    public static function of(Listing $listing): self
    {
        $listing->loadMissing(['photos', 'rates']);
        $address = collect(['zip_code', 'street', 'street_number', 'neighborhood', 'city', 'state'])
            ->every(fn (string $field): bool => filled($listing->{$field}));

        return new self([
            'data' => filled($listing->title) && filled($listing->description),
            'photos' => $listing->photos->isNotEmpty(),
            'address' => $address,
            'pets' => $listing->capacity >= 1 && $listing->rates->isNotEmpty(),
            'prices' => $listing->rates->isNotEmpty() && $listing->rates->every(fn (ListingRate $rate): bool => $rate->daily_rate_cents !== null),
        ]);
    }

    public function isComplete(): bool
    {
        return ! in_array(false, $this->items, true);
    }

    public function percent(): int
    {
        return (int) round(count(array_filter($this->items)) / count($this->items) * 100);
    }

    /**
     * @return list<string>
     */
    public function missing(): array
    {
        return array_keys(array_filter($this->items, fn (bool $done): bool => ! $done));
    }
}
