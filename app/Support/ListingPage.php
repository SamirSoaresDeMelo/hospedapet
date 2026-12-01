<?php

namespace App\Support;

use App\Enums\PetSpecies;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\ListingRate;
use App\Models\Review;
use App\Services\CapacityService;

/**
 * The data of the public listing page (RF-13), in the shape its Blade partials read.
 *
 * Only the neighborhood, the city and the state are public (RN-22). Every price includes the
 * service fee (RN-07).
 */
class ListingPage
{
    /**
     * @return array<string, mixed>
     */
    public static function from(Listing $listing): array
    {
        $listing->loadMissing(['host', 'photos', 'rates']);
        $reputation = Reputation::ofListing($listing->id);
        $hostReputation = Reputation::ofHost($listing->user_id);

        $rates = $listing->rates
            ->filter(fn (ListingRate $rate): bool => $rate->isPriced())
            ->sortBy(fn (ListingRate $rate): string => array_search($rate->species, PetSpecies::cases(), true).$rate->size->value)
            ->values();

        return [
            'id' => $listing->id,
            'title' => $listing->title,
            'description' => $listing->description,
            'neighborhood' => $listing->neighborhood,
            'city' => $listing->city,
            'state' => $listing->state,
            'photos' => $listing->photos->map(fn (ListingPhoto $photo): string => $photo->url())->all(),
            'accepted_pets' => [
                trans_choice('listings.manage.capacity', $listing->capacity),
                ...$rates->map(fn (ListingRate $rate): string => $rate->species->label())->unique()->values()->all(),
            ],
            'daily_rates' => $rates->map(fn (ListingRate $rate): array => [
                'species' => $rate->species->value,
                'size' => $rate->size->value,
                'price_cents' => Money::withServiceFee($rate->daily_rate_cents),
            ])->all(),
            // RN-08: each kind of pet has its own food, when the host offers one.
            'foods' => $rates->filter(fn (ListingRate $rate): bool => $rate->offersFood())->map(fn (ListingRate $rate): array => [
                'species' => $rate->species->value,
                'size' => $rate->size->value,
                'description' => $rate->food_description,
                'price_cents' => Money::withServiceFee($rate->food_daily_price_cents),
            ])->values()->all(),
            'calendar' => [
                'month' => now()->format('Y-m'),
                'check_in' => null,
                'check_out' => null,
                'min_date' => now()->toDateString(),
                'blocked' => app(CapacityService::class)->unavailableNights($listing),
            ],
            'rating' => $reputation->average,
            'reviews_count' => $reputation->count,
            // RF-13: newest first.
            'reviews' => $listing->reviews()->with('petOwner')->latest()->latest('id')->get()->map(fn (Review $review): array => [
                'author' => $review->petOwner->name,
                'date' => $review->created_at->toDateString(),
                'rating' => $review->rating,
                'body' => $review->comment,
            ])->all(),
            'host' => [
                'id' => $listing->host->id,
                'name' => $listing->host->name,
                'photo' => $listing->host->photoUrl(),
                'rating' => $hostReputation->average,
                'reviews_count' => $hostReputation->count,
                'months_hosting' => (int) $listing->host->created_at->diffInMonths(now()),
            ],
        ];
    }
}
