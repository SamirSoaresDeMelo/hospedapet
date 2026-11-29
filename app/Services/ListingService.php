<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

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

    /**
     * Adds the photo after the others. The first one is the cover.
     *
     * @throws ValidationException when the listing already has the maximum of photos (RF-07)
     */
    public function addPhoto(Listing $listing, UploadedFile $file): ListingPhoto
    {
        $path = $file->store('listing-photos', 'public');

        try {
            return DB::transaction(function () use ($listing, $path): ListingPhoto {
                $locked = $this->lock($listing);
                $maximum = config('hospedapet.listing_photos_max');
                $count = $locked->photos()->count();

                if ($count >= $maximum) {
                    throw ValidationException::withMessages([
                        'photo' => __('listings.photos_limit', ['max' => $maximum]),
                    ]);
                }

                return $locked->photos()->create(['path' => $path, 'position' => $count + 1]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }
    }

    /**
     * @throws ValidationException when it is the last photo of a listing that is no longer a draft (RF-07)
     */
    public function removePhoto(ListingPhoto $photo): void
    {
        DB::transaction(function () use ($photo): void {
            $locked = $this->lock($photo->listing);
            $photos = $locked->photos()->get();

            if ($photos->count() === 1 && $locked->status !== ListingStatus::Draft) {
                throw ValidationException::withMessages(['photo' => __('listings.last_photo_required')]);
            }

            $photo->delete();
            $this->renumber($photos->reject(fn (ListingPhoto $other): bool => $other->is($photo)));
        });

        Storage::disk('public')->delete($photo->path);
    }

    /**
     * @param  list<int|string>  $photoIds  every photo of the listing, cover first
     *
     * @throws ValidationException when the list does not match the photos of the listing
     */
    public function reorderPhotos(Listing $listing, array $photoIds): void
    {
        DB::transaction(function () use ($listing, $photoIds): void {
            $photos = $this->lock($listing)->photos()->get()->keyBy('id');
            $ids = array_map('intval', $photoIds);

            if (count(array_unique($ids)) !== $photos->count() || array_diff($photos->keys()->all(), $ids) !== []) {
                throw ValidationException::withMessages(['photos' => __('listings.photo_order_outdated')]);
            }

            $this->renumber(collect($ids)->map(fn (int $id): ListingPhoto => $photos[$id]));
        });
    }

    /**
     * RF-11. Resuming a paused listing is publishing it again. The first publication date is
     * kept, so resuming does not move the listing to the top of the search.
     *
     * @throws ValidationException when the change is not allowed or the listing has no photo (RF-07)
     */
    public function publish(Listing $listing): void
    {
        $this->changeStatus($listing, ListingStatus::Published, function (Listing $locked): void {
            if (! $locked->photos()->exists()) {
                throw ValidationException::withMessages(['status' => __('listings.photo_required_to_publish')]);
            }

            $locked->published_at ??= now();
        });
    }

    /**
     * RF-11: the listing leaves the search and keeps its bookings.
     *
     * @throws ValidationException when the listing is not published
     */
    public function pause(Listing $listing): void
    {
        $this->changeStatus($listing, ListingStatus::Paused);
    }

    /**
     * RN-23: archiving takes the place of deleting and cannot be undone. Like closing an account
     * (RF-05), it waits for the confirmed and running stays to end.
     *
     * @throws ValidationException when the change is not allowed or stays are still ahead
     */
    public function archive(Listing $listing): void
    {
        $this->changeStatus($listing, ListingStatus::Archived, function (Listing $locked): void {
            $hasStaysAhead = $locked->bookings()
                ->whereIn('status', BookingStatus::occupyingSlots())
                ->where('ends_at', '>', now())
                ->exists();

            if ($hasStaysAhead) {
                throw ValidationException::withMessages(['status' => __('listings.archive_blocked_by_stays')]);
            }

            $locked->archived_at = now();
        });
    }

    /**
     * @param  (Closure(Listing): void)|null  $prepare  checks and fills the locked listing before it is saved
     */
    private function changeStatus(Listing $listing, ListingStatus $target, ?Closure $prepare = null): void
    {
        DB::transaction(function () use ($listing, $target, $prepare): void {
            $locked = $this->lock($listing);

            if (! $locked->status->canTransitionTo($target)) {
                throw ValidationException::withMessages(['status' => __('listings.status_change_not_allowed')]);
            }

            if ($prepare !== null) {
                $prepare($locked);
            }

            $locked->status = $target;
            $locked->save();
        });

        $listing->refresh();
    }

    private function lock(Listing $listing): Listing
    {
        return Listing::query()->whereKey($listing->id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Gives the photos the positions 1, 2, 3... in the order received.
     *
     * @param  Collection<int, ListingPhoto>  $photos
     */
    private function renumber(Collection $photos): void
    {
        // Positions are unique per listing, so the photos leave the 1..max range before taking
        // their final positions; otherwise two photos could not swap places.
        $offset = config('hospedapet.listing_photos_max');

        foreach ($photos as $photo) {
            $photo->update(['position' => $photo->position + $offset]);
        }

        foreach ($photos->values() as $index => $photo) {
            $photo->update(['position' => $index + 1]);
        }
    }
}
