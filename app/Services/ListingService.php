<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\ListingRate;
use App\Models\UnavailablePeriod;
use App\Models\User;
use App\Support\ListingChecklist;
use Carbon\CarbonInterface;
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
     * RF-08: the listing starts to accept a species and size; its daily rate is set apart.
     *
     * @throws ValidationException when the listing already accepts it
     */
    public function addPetType(Listing $listing, PetSpecies $species, PetSize $size): ListingRate
    {
        return DB::transaction(function () use ($listing, $species, $size): ListingRate {
            $locked = $this->lock($listing);

            if ($locked->rates()->where(['species' => $species, 'size' => $size])->exists()) {
                throw ValidationException::withMessages(['species' => __('listings.pets.already_accepted')]);
            }

            return $locked->rates()->create(['species' => $species, 'size' => $size, 'daily_rate_cents' => null]);
        });
    }

    /**
     * The listing stops accepting a species and size, and its food stops being compatible with it.
     *
     * @throws ValidationException when a confirmed stay ahead has such a pet (RN-23)
     */
    public function removePetType(ListingRate $rate): void
    {
        DB::transaction(function () use ($rate): void {
            $locked = $this->lock($rate->listing);

            if ($this->hasStaysAheadFor($locked, $rate->species, $rate->size)) {
                throw ValidationException::withMessages(['pets' => __('listings.rate_manager.used_by_stays', [
                    'species' => $rate->species->label(),
                    'size' => $rate->size->label(),
                ])]);
            }

            $locked->food?->compatibilities()->where(['species' => $rate->species, 'size' => $rate->size])->delete();
            $rate->delete();
        });
    }

    /**
     * RF-08: the daily rates of the kinds of pet the listing accepts; a blank one stays unset.
     *
     * @param  array<int|string, int|null>  $prices  cents by rate id
     */
    public function priceRates(Listing $listing, array $prices): void
    {
        DB::transaction(function () use ($listing, $prices): void {
            foreach ($this->lock($listing)->rates()->get() as $rate) {
                if (array_key_exists($rate->id, $prices)) {
                    $rate->update(['daily_rate_cents' => $prices[$rate->id]]);
                }
            }
        });
    }

    /**
     * RF-09 and RN-08: the food is optional and only for combinations the listing accepts.
     * Bookings already requested keep the values copied at the request (RN-24). Compatibilities
     * come as "species.size", and null stops offering food.
     *
     * @param  array{description: string, daily_price_cents: int, compatibilities: list<string>}|null  $food
     *
     * @throws ValidationException when a compatible combination has no daily rate
     */
    public function updateFood(Listing $listing, ?array $food): void
    {
        DB::transaction(function () use ($listing, $food): void {
            $locked = $this->lock($listing);
            $current = $locked->food;

            if ($food === null) {
                $current?->compatibilities()->delete();
                $current?->delete();

                return;
            }

            $accepted = $locked->rates()->get()->map(fn (ListingRate $rate): string => "{$rate->species->value}.{$rate->size->value}");

            if (array_diff($food['compatibilities'], $accepted->all()) !== []) {
                throw ValidationException::withMessages(['food_compatibilities' => __('listings.food_manager.not_accepted')]);
            }

            $saved = $locked->food()->updateOrCreate([], [
                'description' => $food['description'],
                'daily_price_cents' => $food['daily_price_cents'],
            ]);

            $saved->compatibilities()->delete();
            $saved->compatibilities()->createMany(array_map(function (string $combination): array {
                [$species, $size] = explode('.', $combination);

                return ['species' => $species, 'size' => $size];
            }, $food['compatibilities']));
        });
    }

    /**
     * RF-10: the period leaves the search and accepts no booking. Periods are half open, like
     * stays: a block that ends at 10:00 does not collide with a stay that starts at 10:00.
     *
     * @throws ValidationException when it overlaps a confirmed stay (RN-23) or another block
     */
    public function blockPeriod(Listing $listing, CarbonInterface $startsAt, CarbonInterface $endsAt): UnavailablePeriod
    {
        return DB::transaction(function () use ($listing, $startsAt, $endsAt): UnavailablePeriod {
            // Same lock as CapacityService::reserve, so no stay is confirmed in the period meanwhile.
            $locked = $this->lock($listing);

            $hasStays = $locked->bookings()
                ->whereIn('status', BookingStatus::occupyingSlots())
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->exists();

            if ($hasStays) {
                throw ValidationException::withMessages(['starts_at' => __('listings.unavailability.overlaps_stays')]);
            }

            if ($this->capacity->isBlocked($locked, $startsAt, $endsAt)) {
                throw ValidationException::withMessages(['starts_at' => __('listings.unavailability.overlaps_block')]);
            }

            return $locked->unavailablePeriods()->create(['starts_at' => $startsAt, 'ends_at' => $endsAt]);
        });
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
     *                             or no daily rate (RF-08)
     */
    public function publish(Listing $listing): void
    {
        $this->changeStatus($listing, ListingStatus::Published, function (Listing $locked): void {
            // RF-07 and RF-08: data, photos, address, pets and prices, all of them.
            $missing = ListingChecklist::of($locked)->missing();

            if ($missing !== []) {
                throw ValidationException::withMessages(['status' => __("listings.checklist.required.{$missing[0]}")]);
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

    /**
     * RN-23: a confirmed or running stay with a pet of that species and size.
     */
    private function hasStaysAheadFor(Listing $listing, PetSpecies $species, PetSize $size): bool
    {
        return $listing->bookings()
            ->whereIn('status', BookingStatus::occupyingSlots())
            ->where('ends_at', '>', now())
            ->whereHas('pets', fn ($pets) => $pets->where('pets.species', $species)->where('pets.size', $size))
            ->exists();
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
