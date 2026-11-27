<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RF-12: published listings of other users that accept the pets and have room for the period.
 *
 * Room means the listing capacity and the calendar of unavailable periods. Slots taken by
 * confirmed bookings (RN-03) enter with the booking module, which does not exist yet.
 */
class ListingSearchService
{
    /**
     * @param  array<string, mixed>  $filters  validated by SearchListingsRequest
     * @return LengthAwarePaginator<int, Listing>
     */
    public function search(array $filters, ?User $viewer = null): LengthAwarePaginator
    {
        $species = $filters['species'] ?? null;
        $size = $filters['size'] ?? null;

        // A rate that fits both the pet and the price range, used to filter and to show the price.
        $matchingRate = function (Builder|HasMany $query) use ($filters, $species, $size): void {
            $this->matchPet($query, $species, $size);
            $this->matchPrice($query, $filters['min_price_cents'] ?? null, $filters['max_price_cents'] ?? null);
        };

        return Listing::query()
            ->where('status', ListingStatus::Published)
            ->when($viewer, fn (Builder $query) => $query->where('user_id', '!=', $viewer->id))
            ->where('capacity', '>=', (int) ($filters['pets'] ?? 1))
            ->when($filters['city'] ?? null, fn (Builder $query, string $city) => $query->whereLike('city', "%{$city}%"))
            ->when($filters['neighborhood'] ?? null, fn (Builder $query, string $name) => $query->whereLike('neighborhood', "%{$name}%"))
            ->whereHas('rates', $matchingRate)
            ->when($filters['host_food'] ?? false, fn (Builder $query) => $query->whereHas(
                'food.compatibilities',
                fn (Builder $inner) => $this->matchPet($inner, $species, $size),
            ))
            ->when(isset($filters['starts_at'], $filters['ends_at']), function (Builder $query) use ($filters): void {
                // Half open periods: a block that ends at the check in time does not collide.
                $query->whereDoesntHave('unavailablePeriods', fn (Builder $period) => $period
                    ->where('starts_at', '<', CarbonImmutable::parse($filters['ends_at']))
                    ->where('ends_at', '>', CarbonImmutable::parse($filters['starts_at'])));
            })
            ->with(['rates' => $matchingRate, 'food'])
            ->latest('published_at')
            ->latest('id')
            ->paginate(config('hospedapet.search_page_size'))
            ->withQueryString();
    }

    private function matchPet(Builder|HasMany $query, ?string $species, ?string $size): void
    {
        $query
            ->when($species, fn ($inner) => $inner->where('species', $species))
            ->when($size, fn ($inner) => $inner->where('size', $size));
    }

    /**
     * Compares the price the pet owner sees, fee included and rounded half up (RN-07, RN-20),
     * written with integers only: price = (rate * (100 + fee) + 50) div 100.
     */
    private function matchPrice(Builder|HasMany $query, ?int $minimumCents, ?int $maximumCents): void
    {
        $factor = 100 + config('hospedapet.service_fee_percent');

        if ($minimumCents !== null) {
            $query->whereRaw('daily_rate_cents * ? + 50 >= ?', [$factor, $minimumCents * 100]);
        }

        if ($maximumCents !== null) {
            $query->whereRaw('daily_rate_cents * ? + 50 < ?', [$factor, ($maximumCents + 1) * 100]);
        }
    }
}
