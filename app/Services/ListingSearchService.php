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
 * Room means the listing capacity, the slots held by confirmed stays (RN-03) and the calendar
 * of unavailable periods.
 */
class ListingSearchService
{
    /**
     * Orders of the results; the first one is the default.
     */
    public const SORTS = ['relevance', 'price_asc', 'price_desc', 'rating'];

    public function __construct(private readonly CapacityService $capacity) {}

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
            $query->whereNotNull('daily_rate_cents');
            $this->matchPet($query, $species, $size);
            $this->matchPrice($query, $filters['min_price_cents'] ?? null, $filters['max_price_cents'] ?? null);
        };

        $petCount = (int) ($filters['pets'] ?? 1);
        $period = isset($filters['starts_at'], $filters['ends_at'])
            ? [CarbonImmutable::parse($filters['starts_at']), CarbonImmutable::parse($filters['ends_at'])]
            : null;

        return Listing::query()
            ->where('status', ListingStatus::Published)
            ->when($viewer, fn (Builder $query) => $query->where('user_id', '!=', $viewer->id))
            ->where('capacity', '>=', $petCount)
            ->when($filters['city'] ?? null, fn (Builder $query, string $city) => $query->whereLike('city', "%{$city}%"))
            ->when($filters['neighborhood'] ?? null, fn (Builder $query, string $name) => $query->whereLike('neighborhood', "%{$name}%"))
            ->whereHas('rates', $matchingRate)
            // RN-08: the food is offered to each kind of pet on its own.
            ->when($filters['host_food'] ?? false, fn (Builder $query) => $query->whereHas(
                'rates',
                fn (Builder $inner) => $this->matchPet($inner->priced()->offeringFood(), $species, $size),
            ))
            ->when($period, function (Builder $query, array $period) use ($petCount): void {
                [$startsAt, $endsAt] = $period;

                // Half open periods: a block that ends at the check in time does not collide.
                $query
                    ->whereDoesntHave('unavailablePeriods', fn (Builder $block) => $block
                        ->where('starts_at', '<', $endsAt)
                        ->where('ends_at', '>', $startsAt))
                    ->whereNotIn('id', $this->capacity->listingsWithoutRoom($startsAt, $endsAt, $petCount));
            })
            ->with(['rates' => $matchingRate, 'photos'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->withMin(['rates as cheapest_rate_cents' => $matchingRate], 'daily_rate_cents')
            ->tap(fn (Builder $query) => $this->sort($query, $filters['sort'] ?? 'relevance'))
            ->paginate(config('hospedapet.search_page_size'))
            ->withQueryString();
    }

    /**
     * Relevance shows the newest listings first; ties always fall back to them.
     */
    private function sort(Builder $query, string $order): void
    {
        match ($order) {
            'price_asc' => $query->orderBy('cheapest_rate_cents'),
            'price_desc' => $query->orderByDesc('cheapest_rate_cents'),
            'rating' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count'),
            default => null,
        };

        $query->latest('published_at')->latest('id');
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
