<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\NotEnoughSlotsException;
use App\Models\Booking;
use App\Models\Listing;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * RN-03 and RNF-05. Periods are half open: a stay that ends at 10:00 does not collide with one
 * that starts at 10:00.
 */
class CapacityService
{
    private const ATTEMPTS = 3;

    /**
     * Highest number of pets hosted at the same instant during the period.
     */
    public function peakOccupancy(Listing $listing, CarbonInterface $startsAt, CarbonInterface $endsAt): int
    {
        return $this->peak(
            $this->occupying($startsAt, $endsAt)->where('listing_id', $listing->id)->get(),
            $startsAt,
        );
    }

    /**
     * Highest number of pets hosted at the same instant from $from on. RN-23 forbids lowering
     * the capacity below it.
     */
    public function highestOccupancyFrom(Listing $listing, CarbonInterface $from): int
    {
        $lastEnd = Booking::query()
            ->where('listing_id', $listing->id)
            ->whereIn('status', BookingStatus::occupyingSlots())
            ->where('ends_at', '>', $from)
            ->max('ends_at');

        return $lastEnd === null ? 0 : $this->peakOccupancy($listing, $from, CarbonImmutable::parse($lastEnd));
    }

    public function isBlocked(Listing $listing, CarbonInterface $startsAt, CarbonInterface $endsAt): bool
    {
        return $listing->unavailablePeriods()
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();
    }

    public function isAvailable(Listing $listing, CarbonInterface $startsAt, CarbonInterface $endsAt, int $petCount): bool
    {
        return ! $this->isBlocked($listing, $startsAt, $endsAt)
            && $this->peakOccupancy($listing, $startsAt, $endsAt) + $petCount <= $listing->capacity;
    }

    /**
     * Listings whose confirmed stays leave no room for that many pets in the period.
     * Blocked periods are not considered: the caller filters them with its own query.
     *
     * @return Collection<int, int> listing ids
     */
    public function listingsWithoutRoom(CarbonInterface $startsAt, CarbonInterface $endsAt, int $petCount): Collection
    {
        return $this->occupying($startsAt, $endsAt)
            ->with('listing:id,capacity')
            ->get()
            ->groupBy('listing_id')
            ->filter(fn (Collection $bookings): bool => $this->peak($bookings, $startsAt) + $petCount > $bookings->first()->listing->capacity)
            ->keys();
    }

    /**
     * Gives a booking its slots. The listing row stays locked (SELECT ... FOR UPDATE) while the
     * capacity is checked and $confirm runs, so simultaneous confirmations are serialized.
     *
     * @param  Closure(Booking): void  $confirm  moves the booking to a status that occupies slots
     *
     * @throws NotEnoughSlotsException when there is no room; nothing is changed
     */
    public function reserve(Booking $booking, Closure $confirm): void
    {
        DB::transaction(function () use ($booking, $confirm): void {
            // The lock must be the first read: later queries then see what the others committed.
            $listing = Listing::query()->whereKey($booking->listing_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status->occupiesSlots()) {
                throw new LogicException("Booking {$locked->id} already holds its slots");
            }

            if (! $this->isAvailable($listing, $locked->starts_at, $locked->ends_at, $locked->pets()->count())) {
                throw new NotEnoughSlotsException($locked->id);
            }

            $confirm($locked);
        }, self::ATTEMPTS);

        $booking->refresh();
    }

    /**
     * The nights that cannot take even one more pet: blocked by the host (RF-10) or with every slot
     * taken (RN-03). A night goes from noon to noon, the hours the request form starts with; the
     * calendars disable these nights and the request still checks the exact hours.
     *
     * @return list<string> the day each night starts, as "Y-m-d"
     */
    public function unavailableNights(Listing $listing, int $days = 365): array
    {
        $first = CarbonImmutable::today()->setTime(12, 0);
        $last = $first->addDays($days);

        $blocks = $listing->unavailablePeriods()->where('starts_at', '<', $last)->where('ends_at', '>', $first)->get();
        $stays = $this->occupying($first, $last)->where('listing_id', $listing->id)->get();

        if ($blocks->isEmpty() && $stays->isEmpty()) {
            return [];
        }

        $nights = [];

        for ($night = $first; $night < $last; $night = $night->addDay()) {
            $morning = $night->addDay();
            $overlaps = fn (Model $item): bool => $item->starts_at < $morning && $item->ends_at > $night;

            if ($blocks->contains($overlaps) || $this->peak($stays->filter($overlaps), $night) >= $listing->capacity) {
                $nights[] = $night->toDateString();
            }
        }

        return $nights;
    }

    /**
     * @return Builder<Booking>
     */
    private function occupying(CarbonInterface $startsAt, CarbonInterface $endsAt): Builder
    {
        return Booking::query()
            ->whereIn('status', BookingStatus::occupyingSlots())
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->withCount('pets');
    }

    /**
     * Occupancy only rises when a stay begins, so those instants are enough to find the peak.
     *
     * @param  Collection<int, Booking>  $bookings  of one listing, overlapping the period
     */
    private function peak(Collection $bookings, CarbonInterface $startsAt): int
    {
        return (int) $bookings
            ->map(fn (Booking $booking) => $booking->starts_at->max($startsAt))
            ->map(fn (CarbonInterface $instant) => $bookings
                ->filter(fn (Booking $other): bool => $other->starts_at <= $instant && $other->ends_at > $instant)
                ->sum('pets_count'))
            ->max();
    }
}
