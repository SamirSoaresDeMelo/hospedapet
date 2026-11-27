<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * RF-07 and RF-11: the host's side of a listing.
 */
class ListingService
{
    public function __construct(private readonly CapacityService $capacity) {}

    /**
     * New listings start as drafts and only reach the search when published.
     *
     * @param  array<string, mixed>  $data  validated listing fields
     */
    public function create(User $host, array $data): Listing
    {
        $listing = new Listing($data);
        $listing->user_id = $host->id;
        $listing->save();

        return $listing;
    }

    /**
     * @param  array<string, mixed>  $data  validated listing fields
     *
     * @throws ValidationException when the capacity drops below the confirmed stays (RN-23)
     */
    public function update(Listing $listing, array $data): void
    {
        DB::transaction(function () use ($listing, $data): void {
            // Same lock as CapacityService::reserve, so no stay is confirmed while the capacity changes.
            $locked = $this->lock($listing);
            $locked->fill($data);

            if ($locked->isDirty('capacity')) {
                $occupied = $this->capacity->highestOccupancyFrom($locked, now());

                if ($locked->capacity < $occupied) {
                    throw ValidationException::withMessages([
                        'capacity' => trans_choice('listings.capacity_below_bookings', $occupied),
                    ]);
                }
            }

            $locked->save();
        });

        $listing->refresh();
    }

    private function lock(Listing $listing): Listing
    {
        return Listing::query()->whereKey($listing->id)->lockForUpdate()->firstOrFail();
    }
}
